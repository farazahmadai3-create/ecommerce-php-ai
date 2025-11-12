<?php

namespace App\Middlewares;

final class CsrfGuard
{
    private const SESSION_KEY = '_csrf_tokens';
    private const TOKEN_TTL   = 1800; // 30 min

    public static function token(): string
    {
        if (!isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }

        // rotate per-request token
        $token = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY][$token] = time();

        // garbage collect old tokens
        foreach ($_SESSION[self::SESSION_KEY] as $t => $ts) {
            if (time() - $ts > self::TOKEN_TTL) unset($_SESSION[self::SESSION_KEY][$t]);
        }

        return $token;
    }

    public static function validate(?string $token): bool
    {
        if (!$token) return false;

        $bag = $_SESSION[self::SESSION_KEY] ?? [];
        if (!isset($bag[$token])) return false;

        // one-time use
        unset($_SESSION[self::SESSION_KEY][$token]);
        return true;
    }

    public static function field(): string
    {
        $token = self::token();
        return '<input type="hidden" name="_token" value="'.htmlspecialchars($token, ENT_QUOTES, 'UTF-8').'">';
    }
}

