<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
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
      ->map(fn($address) => $address->getAddress())
      ->implode(',');

    $from = $email->getFrom();
    $fromName = (! empty($from) && $from[0]->getName())
      ? $from[0]->getName()
      : config('mail.from.name', 'SILAPMA UINSU');

    $html = $email->getHtmlBody();
    $text = $email->getTextBody();

    $response = Http::timeout(20)
      ->acceptJson()
      ->post($this->url, [
        'token' => $this->token,
        'to' => $to,
        'subject' => $email->getSubject() ?? '',
        'html' => is_string($html) ? $html : '',
        'text' => is_string($text) ? $text : '',
        'from_name' => $fromName,
      ]);

    if ($response->failed()) {
      throw new RuntimeException('Gagal menghubungi Google Apps Script: HTTP ' . $response->status());
    }

    $result = $response->json();

    if (is_array($result) && ($result['success'] ?? false) !== true) {
      throw new RuntimeException('Google Apps Script menolak pengiriman: ' . ($result['message'] ?? 'Unknown error'));
    }
  }

  public function __toString(): string
  {
    return 'gas';
  }
}
