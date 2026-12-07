<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/**
 * 100% free HTTPS mail transport via Google Apps Script Web App (Port 443).
 * Sends emails directly through the user's own Gmail account without SMTP ports
 * or paid third-party email services.
 */
class GoogleScriptHttpTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $webhookUrl,
        private readonly string $secret = ''
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->webhookUrl) === '') {
            throw new RuntimeException('GAS_MAIL_URL belum dikonfigurasi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromList = $email->getFrom();
        $fromName = ! empty($fromList) && $fromList[0]->getName() !== ''
            ? $fromList[0]->getName()
            : (string) config('mail.from.name');

        $toList = $email->getTo();
        if (empty($toList)) {
            throw new RuntimeException('Alamat email penerima kosong.');
        }

        $payload = [
            'secret' => $this->secret,
            'to' => implode(',', array_map(fn ($addr) => $addr->getAddress(), $toList)),
            'name' => $fromName,
            'subject' => (string) $email->getSubject(),
            'htmlBody' => (string) ($email->getHtmlBody() ?? $email->getTextBody() ?? ''),
        ];

        $response = Http::asJson()
            ->timeout(20)
            ->post(trim($this->webhookUrl), $payload);

        $response->throw();

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Respon Google Apps Script bukan JSON. Pastikan Deploy Web App disetel "Who has access: Anyone".');
        }
        if (isset($json['ok']) && $json['ok'] === false) {
            throw new RuntimeException((string) ($json['error'] ?? 'Google Apps Script gagal mengirim email.'));
        }
    }

    public function __toString(): string
    {
        return 'gas';
    }
}
