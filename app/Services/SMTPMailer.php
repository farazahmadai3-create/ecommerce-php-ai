<?php

namespace App\Services;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

class SMTPMailer
{
    private Mailer $mailer;

    public function __construct()
    {
        $dsn = $_ENV['MAILER_DSN'] ?? null;
        if (!$dsn) {
            throw new \RuntimeException("MAILER_DSN missing");
        }
        $transport = Transport::fromDsn($dsn);
        $this->mailer = new Mailer($transport);
    }

    public function send(string $to, string $subject, string $html, string $text = ''): void
    {
        $fromEmail = $_ENV['MAIL_FROM'] ?? 'no-reply@example.com';
        $fromName  = $_ENV['MAIL_FROM_NAME'] ?? 'Store';

        $email = (new Email())
            ->from("$fromName <$fromEmail>")
            ->to($to)
            ->subject($subject)
            ->html($html)
            ->text($text ?: strip_tags($html));

        $this->mailer->send($email);
    }
}
