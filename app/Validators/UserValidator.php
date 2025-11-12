<?php

namespace App\Validators;

use Respect\Validation\Validator as v;

final class UserValidator
{
    public static function forRegister(array $data): array
    {
        $errors = [];

        if (!v::stringType()->length(2, 120)->validate($data['name'] ?? '')) {
            $errors['name'] = 'Name invalid';
        }
        if (!v::email()->validate($data['email'] ?? '')) {
            $errors['email'] = 'Email invalid';
        }
        if (!v::stringType()->length(6, null)->validate($data['password'] ?? '')) {
            $errors['password'] = 'Password too short';
        }

        return $errors;
    }
}

