<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class BrevoTransport extends AbstractTransport
{
    public function __construct(#[\SensitiveParameter] private readonly string $key)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = $message->getOriginalMessage();
        if (!$email instanceof Email || $email->getAttachments() || trim($this->key) === '') {
            throw new TransportException('Brevo requires an API key and a message without attachments.');
        }

        $address = static fn (Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName()]);
        $response = Http::withHeaders(['api-key' => $this->key])
            ->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', array_filter([
                'sender' => $address($email->getFrom()[0] ?? $message->getEnvelope()->getSender()),
                'to' => array_map($address, $email->getTo()),
                'cc' => array_map($address, $email->getCc()),
                'bcc' => array_map($address, $email->getBcc()),
                'replyTo' => $email->getReplyTo() ? $address($email->getReplyTo()[0]) : null,
                'subject' => $email->getSubject(),
                'textContent' => $email->getTextBody(),
                'htmlContent' => $email->getHtmlBody(),
            ]));

        if (!$response->successful() || !filled($response->json('messageId'))) {
            throw new TransportException('Brevo did not confirm delivery acceptance (HTTP '.$response->status().').');
        }
        $message->setMessageId($response->json('messageId'));
    }

    public function __toString(): string
    {
        return 'brevo+https';
    }
}
