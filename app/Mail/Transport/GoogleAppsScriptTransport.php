<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class GoogleAppsScriptTransport extends AbstractTransport
{
    public function __construct(
        protected string $url,
        protected string $token
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->url === '') {
            throw new RuntimeException('GAS_MAIL_URL belum diatur di environment.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $to = collect($email->getTo())
            ->map(fn ($address) => $address->getAddress())
            ->implode(',');

        $from = $email->getFrom();
        $fromName = (! empty($from) && $from[0]->getName())
            ? $from[0]->getName()
            : config('mail.from.name', 'SILAPMA UINSU');

        $html = is_string($email->getHtmlBody()) ? $email->getHtmlBody() : '';
        $text = $email->getTextBody();

        if (! is_string($text) || trim($text) === '') {
            $cleanHtml = preg_replace('/<(head|style|script)\b[^>]*>.*?<\/\1>/is', '', $html);
            $text = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $cleanHtml)));
        }

        $startedAt = microtime(true);

        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->withHeaders([
                'Expect' => '',
            ])
            ->withOptions([
                'force_ip_resolve' => 'v4',
                'version' => 1.1,
            ])
            ->acceptJson()
            ->post($this->url, [
                'token' => $this->token,
                'to' => $to,
                'subject' => $email->getSubject() ?? '',
                'html' => $html,
                'text' => $text,
                'from_name' => $fromName,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gagal menghubungi Google Apps Script: HTTP ' . $response->status());
        }

        $result = $response->json();

        if (is_array($result) && ($result['success'] ?? false) !== true) {
            throw new RuntimeException('Google Apps Script menolak pengiriman: ' . ($result['message'] ?? 'Unknown error'));
        }

        Log::info('GAS mail sent', [
            'to' => $to,
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);
    }

    public function __toString(): string
    {
        return 'gas';
    }
}