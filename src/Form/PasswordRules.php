<?php

namespace App\Form;

use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

/** One password policy for registration and password change. */
final class PasswordRules
{
    public static function constraints(): array
    {
        return [
            new NotBlank(message: 'Enter a password.'),
            new Length(min: 8, max: 4096, minMessage: 'At least 8 characters.'),
            new Regex(pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', message: 'Use an uppercase letter, a lowercase letter and a digit.'),
        ];
    }
}
