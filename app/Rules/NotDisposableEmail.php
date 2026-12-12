<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Rejects well-known disposable / temporary email domains.
 *
 * The email verification link is the primary proof that an inbox is real;
 * this rule additionally stops the most common throwaway-mail services from
 * registering at all. Subdomains of a listed domain are rejected too.
 */
class NotDisposableEmail implements ValidationRule
{
    /**
     * @var list<string>
     */
    protected array $domains = [
        '10minutemail.com',
        '10minutemail.net',
        '10minutemail.org',
        '2prong.com',
        '30minutemail.com',
        '33mail.com',
        '5mail.xyz',
        'burnermail.io',
        'disposablemail.com',
        'disposablemail.de',
        'dispostable.com',
        'emailfake.com',
        'emailondeck.com',
        'fakeinbox.com',
        'fakemailgenerator.com',
        'getairmail.com',
        'getnada.com',
        'guerrillamail.biz',
        'guerrillamail.com',
        'guerrillamail.de',
        'guerrillamail.info',
        'guerrillamail.net',
        'guerrillamail.org',
        'guerrillamail.xyz',
        'guerrillamailblock.com',
        'harakirimail.com',
        'maildrop.cc',
        'mailforspam.com',
        'mailinator.com',
        'mailinator.net',
        'mailinator2.com',
        'mailnesia.com',
        'mailtrap.io',
        'mintemail.com',
        'mohmal.com',
        'notsharingmy.info',
        'recv.me',
        'sharklasers.com',
        'shmrm.com',
        'shoutmail.com',
        'spam4.me',
        'spamhereplease.com',
        'temp-mail.io',
        'temp-mail.net',
        'temp-mail.org',
        'tempail.com',
        'tempeml.com',
        'tempmail.com',
        'tempmail.io',
        'tempinbox.com',
        'tempinbox.xyz',
        'throwaway.email',
        'tmpeml.com',
        'tmpmail.net',
        'tmpmail.org',
        'trashmail.com',
        'trashmail.de',
        'yopmail.com',
        'yopmail.fr',
        'yopmail.net',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isDisposableEmail((string) $value)) {
            $fail(__('Please use a permanent email address. Temporary email addresses are not allowed.'));
        }
    }

    public function isDisposableEmail(string $email): bool
    {
        $domain = Str::lower(trim(Str::afterLast($email, '@')));

        if ($domain === '' || $domain === $email) {
            return false;
        }

        $domain = rtrim($domain, '.');

        while ($domain !== '') {
            if (in_array($domain, $this->domains, true)) {
                return true;
            }

            $position = strpos($domain, '.');

            if ($position === false) {
                break;
            }

            $domain = substr($domain, $position + 1);
        }

        return false;
    }
}
