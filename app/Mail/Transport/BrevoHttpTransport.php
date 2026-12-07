<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Lightweight HTTPS mail transport for Brevo API v3 (Port 443),
 * ideal for cloud free tiers (like Railway) that block outbound SMTP ports.
 */
class BrevoHttpTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new RuntimeException('BREVO_API_KEY belum dikonfigurasi.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $fromList = $email->getFrom();
        $fromAddress = ! empty($fromList) ? $fromList[0]->getAddress() : (string) config('mail.from.address');
        $fromName = ! empty($fromList) && $fromList[0]->getName() !== ''
            ? $fromList[0]->getName()
            : (string) config('mail.from.name');

        $to = array_map(
            fn (Address $addr) => array_filter([
                'email' => $addr->getAddress(),
                'name' => $addr->getName() !== '' ? $addr->getName() : null,
            ]),
            $email->getTo()
        );

        $payload = [
            'sender' => array_filter([
                'email' => $fromAddress,
                'name' => $fromName !== '' ? $fromName : null,
            ]),
            'to' => array_values($to),
            'subject' => (string) $email->getSubject(),
        ];

        if ($email->getHtmlBody() !== null) {
            $payload['htmlContent'] = (string) $email->getHtmlBody();
        }
        if ($email->getTextBody() !== null) {
            $payload['textContent'] = (string) $email->getTextBody();
        }

        Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload)
            ->throw();
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
