<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Brevo API key is not configured (set BREVO_API_KEY).');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;

        $payload = array_filter([
            'sender' => array_filter([
                'email' => $from?->getAddress() ?: (string) config('mail.from.address'),
                'name' => ($from?->getName() ?: (string) config('mail.from.name')) ?: null,
            ]),
            'to' => $this->formatAddresses($email->getTo()),
            'cc' => $this->formatAddresses($email->getCc()),
            'bcc' => $this->formatAddresses($email->getBcc()),
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
        ], fn (mixed $value): bool => $value !== null && $value !== []);

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Brevo API mail request failed: '.$response->body());
        }
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, array<string, string>>
     */
    private function formatAddresses(array $addresses): array
    {
        return array_map(
            fn (Address $address): array => array_filter([
                'email' => $address->getAddress(),
                'name' => $address->getName() ?: null,
            ]),
            $addresses
        );
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
