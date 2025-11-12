<?php
namespace App\Helpers;

use App\Middlewares\CsrfGuard;

final class ResponseHelpers {
    public static function csrf(): string { return CsrfGuard::field(); }
}

