<?php

namespace App\Http\Controllers;

use App\Models\AiChatMessage;
use App\Models\Mahasiswa;
use App\Services\AiResponseFormatter;
use App\Services\GeminiAcademicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MahasiswaAiController extends Controller
{
    public function sessions(): JsonResponse
    {
        $student = $this->student();

        return response()->json([
            'sessions' => self::buildSessionList($student->id_mhs),
        ]);
    }

    public function showSession(string $sessionKey, AiResponseFormatter $formatter): JsonResponse
    {
        abort_unless(Str::isUuid($sessionKey), 404);

        $student = $this->student();
        $messages = AiChatMessage::query()
            ->where('id_mhs', $student->id_mhs)
            ->where('session_key', $sessionKey)
            ->orderBy('id')
            ->get();

        abort_if($messages->isEmpty(), 404);

        return response()->json([
            'session_key' => $sessionKey,
            'messages' => $messages
                ->map(fn(AiChatMessage $msg): array => self::formatMessage($msg, $formatter))
                ->values()
                ->all(),
        ]);
    }

    public function chat(
        Request $request,
        GeminiAcademicService $gemini,
        AiResponseFormatter $formatter
    ): JsonResponse {
        $data = $request->validate(
            [
                'message' => ['required', 'string', 'min:2', 'max:1000'],
                'session_key' => ['nullable', 'uuid'],
            ],
            [
                'message.required' => 'Pertanyaan tidak boleh kosong.',
                'message.string' => 'Format pertanyaan tidak valid.',
                'message.min' => 'Pertanyaan minimal terdiri dari :min karakter.',
                'message.max' => 'Pertanyaan maksimal terdiri dari :max karakter.',
                'session_key.uuid' => 'Identitas sesi percakapan tidak valid.',
            ]
        );

        $student = $this->student();
        $cleanMessage = trim($data['message']);
        $sessionKey = filled($data['session_key'] ?? null)
            ? (string) $data['session_key']
            : (string) Str::uuid();

        // Ambil maksimal 6 pesan terakhir (3 pasang tanya-jawab) sebagai konteks percakapan
        $history = AiChatMessage::query()
            ->where('id_mhs', $student->id_mhs)
            ->where('session_key', $sessionKey)
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        $aiResult = $gemini->generateReply($student, $history, $cleanMessage);

        // Jika layanan sedang fallback/gangguan, tampilkan pesan ramah tanpa mengotori riwayat DB
        if ($aiResult['is_fallback']) {
            $nowWib = now()->timezone('Asia/Jakarta')->format('H:i') . ' WIB';

            return response()->json([
                'session_key' => $sessionKey,
                'persisted' => false,
                'user_message' => [
                    'id' => null,
                    'role' => 'user',
                    'content' => $cleanMessage,
                    'html' => nl2br(e($cleanMessage), false),
                    'citations' => [],
                    'suggest_complaint' => false,
                    'suggested_category_id' => null,
                    'suggested_category_name' => null,
                    'suggested_title' => null,
                    'model_used' => null,
                    'is_fallback' => false,
                    'time' => $nowWib,
                ],
                'assistant_message' => [
                    'id' => null,
                    'role' => 'assistant',
                    'content' => $aiResult['reply'],
                    'html' => $aiResult['reply_html'],
                    'citations' => [],
                    'suggest_complaint' => false,
                    'suggested_category_id' => null,
                    'suggested_category_name' => null,
                    'suggested_title' => null,
                    'model_used' => null,
                    'is_fallback' => true,
                    'time' => $nowWib,
                ],
                'sessions' => self::buildSessionList($student->id_mhs),
            ]);
        }

        [$userRecord, $assistantRecord] = DB::transaction(function () use ($student, $sessionKey, $cleanMessage, $aiResult): array {
            $userMsg = AiChatMessage::create([
                'id_mhs' => $student->id_mhs,
                'session_key' => $sessionKey,
                'role' => 'user',
                'content' => $cleanMessage,
                'model_used' => null,
                'metadata' => null,
                'created_at' => now(),
            ]);

            $assistantMsg = AiChatMessage::create([
                'id_mhs' => $student->id_mhs,
                'session_key' => $sessionKey,
                'role' => 'assistant',
                'content' => $aiResult['reply'],
                'model_used' => $aiResult['model_used'],
                'metadata' => [
                    'citations' => $aiResult['citations'],
                    'suggest_complaint' => $aiResult['suggest_complaint'],
                    'suggested_category_id' => $aiResult['suggested_category_id'],
                    'suggested_category_name' => $aiResult['suggested_category_name'],
                    'suggested_title' => $aiResult['suggested_title'],
                    'is_fallback' => false,
                ],
                'created_at' => now(),
            ]);

            return [$userMsg, $assistantMsg];
        });

        return response()->json([
            'session_key' => $sessionKey,
            'persisted' => true,
            'user_message' => self::formatMessage($userRecord, $formatter),
            'assistant_message' => self::formatMessage($assistantRecord, $formatter),
            'sessions' => self::buildSessionList($student->id_mhs),
        ]);
    }

    public function destroySession(string $sessionKey): JsonResponse
    {
        abort_unless(Str::isUuid($sessionKey), 404);

        $student = $this->student();
        $deletedCount = AiChatMessage::query()
            ->where('id_mhs', $student->id_mhs)
            ->where('session_key', $sessionKey)
            ->delete();

        abort_if($deletedCount === 0, 404);

        return response()->json([
            'deleted' => true,
            'sessions' => self::buildSessionList($student->id_mhs),
        ]);
    }

    /**
     * Menyusun daftar ringkasan sesi percakapan milik mahasiswa,
     * diurutkan dari yang terbaru dan dikelompokkan dalam zona waktu WIB.
     *
     * @return array<int, array{
     *     session_key: string,
     *     title: string,
     *     message_count: int,
     *     group: string,
     *     time_label: string,
     *     updated_ts: int
     * }>
     */
    public static function buildSessionList(int $studentId): array
    {
        $rows = AiChatMessage::query()
            ->where('id_mhs', $studentId)
            ->orderBy('id')
            ->get(['id', 'session_key', 'role', 'content', 'created_at']);

        if ($rows->isEmpty()) {
            return [];
        }

        $nowWib = now()->timezone('Asia/Jakarta');
        $todayDate = $nowWib->toDateString();
        $yesterdayDate = $nowWib->copy()->subDay()->toDateString();

        return $rows
            ->groupBy('session_key')
            ->map(function ($messages, string $sessionKey) use ($todayDate, $yesterdayDate): array {
                $firstUserMsg = $messages->firstWhere('role', 'user') ?? $messages->first();
                $lastMsg = $messages->last();

                $rawTitle = preg_replace('/\s+/', ' ', trim((string) ($firstUserMsg?->content ?? 'Percakapan')));
                $title = Str::limit((string) $rawTitle, 56, '…');

                $lastAt = $lastMsg?->created_at
                    ? $lastMsg->created_at->copy()->timezone('Asia/Jakarta')
                    : now()->timezone('Asia/Jakarta');

                $dateStr = $lastAt->toDateString();
                if ($dateStr === $todayDate) {
                    $group = 'Hari Ini';
                    $timeLabel = $lastAt->format('H:i') . ' WIB';
                } elseif ($dateStr === $yesterdayDate) {
                    $group = 'Kemarin';
                    $timeLabel = 'Kemarin, ' . $lastAt->format('H:i');
                } else {
                    $group = 'Sebelumnya';
                    $timeLabel = $lastAt->format('d M Y');
                }

                return [
                    'session_key' => $sessionKey,
                    'title' => $title !== '' ? $title : 'Percakapan Akademik',
                    'message_count' => $messages->count(),
                    'group' => $group,
                    'time_label' => $timeLabel,
                    'updated_ts' => $lastAt->getTimestamp(),
                ];
            })
            ->sortByDesc('updated_ts')
            ->values()
            ->all();
    }

    /**
     * Memformat satu baris AiChatMessage menjadi payload aman untuk UI Alpine.js.
     */
    public static function formatMessage(AiChatMessage $msg, AiResponseFormatter $formatter): array
    {
        $meta = is_array($msg->metadata) ? $msg->metadata : [];
        $time = $msg->created_at
            ? $msg->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
            : '';

        return [
            'id' => (int) $msg->id,
            'role' => $msg->role,
            'content' => $msg->content,
            'html' => $msg->role === 'assistant'
                ? $formatter->toSafeHtml($msg->content)
                : nl2br(e($msg->content), false),
            'citations' => is_array($meta['citations'] ?? null) ? $meta['citations'] : [],
            'suggest_complaint' => (bool) ($meta['suggest_complaint'] ?? false),
            'suggested_category_id' => $meta['suggested_category_id'] ?? null,
            'suggested_category_name' => $meta['suggested_category_name'] ?? null,
            'suggested_title' => $meta['suggested_title'] ?? null,
            'model_used' => $msg->model_used,
            'is_fallback' => (bool) ($meta['is_fallback'] ?? false),
            'time' => $time,
        ];
    }

    private function student(): Mahasiswa
    {
        return auth('mahasiswa')->user();
    }
}
