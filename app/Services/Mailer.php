<?php

namespace App\Services;

final class Mailer
{
    private string $path;

    public function __construct()
    {
        $this->path = \BASE_PATH . '/storage/logs/mail.log';
    }

    public function send(string $to, string $subject, string $html): void
    {
        $entry = sprintf(
            "[%s] TO:%s | SUB:%s\n%s\n\n",
            date('c'), $to, $subject, $html
        );
        @file_put_contents($this->path, $entry, FILE_APPEND | LOCK_EX);
    }
}

