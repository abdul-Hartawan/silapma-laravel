<?php

namespace App\Services;

class AiResponseFormatter
{
  /**
   * Membersihkan output mentah LLM agar bebas dari LaTeX, simbol rusak,
   * dan tanda bold/italic yang tidak berpasangan, sambil mempertahankan
   * format rapi (**tebal**, *miring*, daftar, dan simbol Unicode relevan).
   */
  public function sanitize(string $text): string
  {
    $text = str_replace(["\r\n", "\r"], "\n", trim($text));
    if ($text === '') {
      return '';
    }

    // 1. Konversi simbol & perintah LaTeX umum ke Unicode bersih
    $latexMap = [
      '\\leftrightarrow' => '↔',
      '\\Rightarrow' => '⇒',
      '\\rightarrow' => '→',
      '\\leftarrow' => '←',
      '\\to' => '→',
      '\\geq' => '≥',
      '\\ge' => '≥',
      '\\leq' => '≤',
      '\\le' => '≤',
      '\\neq' => '≠',
      '\\approx' => '≈',
      '\\times' => '×',
      '\\div' => '÷',
      '\\pm' => '±',
      '\\cdot' => '·',
      '\\bullet' => '•',
      '\\ldots' => '…',
      '\\dots' => '…',
      '\\%' => '%',
    ];
    $text = str_replace(array_keys($latexMap), array_values($latexMap), $text);

    // Hapus pembungkus fungsi LaTeX seperti \text{...}, \textbf{...}, \mathrm{...}
    $text = preg_replace('/\\\\(?:text|textbf|textit|mathrm|mathbf|operatorname)\{([^}]*)\}/u', '$1', $text) ?? $text;
    $text = preg_replace('/\\\\frac\{([^}]*)\}\{([^}]*)\}/u', '$1/$2', $text) ?? $text;

    // Buka pembungkus math LaTeX $$...$$ dan $...$
    $text = preg_replace('/\$\$(.*?)\$\$/su', '$1', $text) ?? $text;
    $text = preg_replace('/\$([^$\n]{1,120})\$/u', '$1', $text) ?? $text;
    $text = str_replace(['\\(', '\\)', '\\[', '\\]'], '', $text);

    // Hapus sisa perintah LaTeX tak dikenal (\alpha, \quad, dll.) dan backslash liar
    $text = preg_replace('/\\\\[a-zA-Z]+/u', '', $text) ?? $text;
    $text = str_replace('\\', '', $text);

    // 2. Hapus code fence, inline backtick, strikethrough ~~, dan simbol pengganggu $ / ~
    $text = preg_replace('/```[a-zA-Z0-9_-]*\n?/u', '', $text) ?? $text;
    $text = str_replace('`', '', $text);
    $text = preg_replace('/~~(.*?)~~/su', '$1', $text) ?? $text;
    $text = str_replace(['~', '$'], '', $text);

    // 3. Normalisasi per baris agar bold/italic dan daftar selalu rapi & seimbang
    $lines = explode("\n", $text);
    $cleanedLines = [];

    foreach ($lines as $rawLine) {
      $line = rtrim($rawLine);

      // Hapus garis pemisah markdown (---, ***, ___)
      if (preg_match('/^\s*([-*_])\1{2,}\s*$/u', $line)) {
        continue;
      }

      // Ubah heading markdown (### Judul) menjadi bold bersih (**Judul**)
      if (preg_match('/^\s*#{1,6}\s+(.+)$/u', $line, $match)) {
        $headingText = trim(str_replace('*', '', $match[1]));
        $line = $headingText !== '' ? '**' . $headingText . '**' : '';
      }

      // Seragamkan bullet (*, +, •) di awal baris menjadi "- " agar tidak bentrok dengan *italic*
      if (preg_match('/^\s*[*+•]\s+(.+)$/u', $line, $match)) {
        $line = '- ' . trim($match[1]);
      }

      // Ubah ***teks*** menjadi **teks** agar tidak memicu sisa bintang tunggal
      $line = preg_replace('/\*{3,}([^*\n]+?)\*{3,}/u', '**$1**', $line) ?? $line;

      // Rapikan tanda underscore ganda (__teks__) menjadi **teks**
      $line = preg_replace('/__([^_\n]+?)__/u', '**$1**', $line) ?? $line;

      // Seimbangkan pasangan ** dan * di baris ini (jika ganjil/cacat, buang tanda yang liar)
      $line = $this->balanceInlineEmphasis($line);

      // Bersihkan spasi berlebih di tengah baris
      $line = preg_replace('/[ \t]{2,}/u', ' ', $line) ?? $line;

      $cleanedLines[] = $line;
    }

    $result = implode("\n", $cleanedLines);

    // Maksimal 1 baris kosong beruntun antar paragraf
    $result = preg_replace("/\n{3,}/", "\n\n", $result) ?? $result;

    return trim($result);
  }

  /**
   * Mengubah teks bersih menjadi HTML aman (XSS-safe) dengan dukungan
   * bold (<strong>), italic (<em>), paragraf, dan daftar bernomor/poin.
   */
  public function toSafeHtml(string $cleanText): string
  {
    $cleanText = $this->sanitize($cleanText);
    if ($cleanText === '') {
      return '';
    }

    $lines = explode("\n", $cleanText);
    $blocks = [];
    $listType = null;
    $listItems = [];
    $paragraphLines = [];

    $flushParagraph = function () use (&$blocks, &$paragraphLines): void {
      if ($paragraphLines === []) {
        return;
      }
      $joined = implode('<br>', array_map(fn(string $l) => $this->formatInlineHtml($l), $paragraphLines));
      $blocks[] = '<p>' . $joined . '</p>';
      $paragraphLines = [];
    };

    $flushList = function () use (&$blocks, &$listType, &$listItems): void {
      if ($listItems === [] || $listType === null) {
        return;
      }
      $tag = $listType;
      $itemsHtml = implode('', array_map(fn(string $item) => '<li>' . $this->formatInlineHtml($item) . '</li>', $listItems));
      $blocks[] = "<{$tag}>{$itemsHtml}</{$tag}>";
      $listType = null;
      $listItems = [];
    };

    foreach ($lines as $line) {
      $trimmed = trim($line);

      if ($trimmed === '') {
        $flushParagraph();
        $flushList();
        continue;
      }

      if (preg_match('/^-\s+(.+)$/u', $trimmed, $m)) {
        $flushParagraph();
        if ($listType !== 'ul') {
          $flushList();
          $listType = 'ul';
        }
        $listItems[] = trim($m[1]);
        continue;
      }

      if (preg_match('/^\d+\.\s+(.+)$/u', $trimmed, $m)) {
        $flushParagraph();
        if ($listType !== 'ol') {
          $flushList();
          $listType = 'ol';
        }
        $listItems[] = trim($m[1]);
        continue;
      }

      $flushList();
      $paragraphLines[] = $trimmed;
    }

    $flushParagraph();
    $flushList();

    return implode("\n", $blocks);
  }

  private function balanceInlineEmphasis(string $line): string
  {
    // Hapus pasangan kosong seperti **** atau ** **
    $line = preg_replace('/\*\*\s*\*\*/u', '', $line) ?? $line;

    // Lindungi pasangan **teks** yang valid dengan placeholder sementara
    $boldPlaceholders = [];
    $line = preg_replace_callback('/\*\*([^*\n]+?)\*\*/u', function (array $m) use (&$boldPlaceholders): string {
      $inner = trim($m[1]);
      if ($inner === '') {
        return '';
      }
      $key = '[[BOLD_' . count($boldPlaceholders) . ']]';
      $boldPlaceholders[$key] = '**' . $inner . '**';
      return $key;
    }, $line) ?? $line;

    // Buang semua sisa ** yang tidak memiliki pasangan
    $line = str_replace('**', '', $line);

    // Lindungi pasangan *teks* (italic) yang valid
    $italicPlaceholders = [];
    $line = preg_replace_callback('/(?<!\w)\*([^*\n]+?)\*(?!\w)/u', function (array $m) use (&$italicPlaceholders): string {
      $inner = trim($m[1]);
      if ($inner === '') {
        return '';
      }
      $key = '[[ITALIC_' . count($italicPlaceholders) . ']]';
      $italicPlaceholders[$key] = '*' . $inner . '*';
      return $key;
    }, $line) ?? $line;

    // Buang seluruh sisa tanda * tunggal yang cacat/tak berpasangan
    $line = str_replace('*', '', $line);

    // Kembalikan pasangan valid
    if ($italicPlaceholders !== []) {
      $line = str_replace(array_keys($italicPlaceholders), array_values($italicPlaceholders), $line);
    }
    if ($boldPlaceholders !== []) {
      $line = str_replace(array_keys($boldPlaceholders), array_values($boldPlaceholders), $line);
    }

    return $line;
  }

  private function formatInlineHtml(string $line): string
  {
    $escaped = htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $escaped = preg_replace('/\*\*([^*\n]+?)\*\*/u', '<strong>$1</strong>', $escaped) ?? $escaped;
    $escaped = preg_replace('/(?<!\w)\*([^*\n]+?)\*(?!\w)/u', '<em>$1</em>', $escaped) ?? $escaped;

    return $escaped;
  }
}
