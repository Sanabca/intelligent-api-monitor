<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PublicHttpUrl implements ValidationRule
{
    private const BLOCKED_HOST_SUFFIXES = [
        '.local',
        '.internal',
        '.localhost',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a valid public HTTP or HTTPS URL.');

            return;
        }

        $parts = parse_url($value);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            $fail('The :attribute must be a valid public HTTP or HTTPS URL.');

            return;
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            $fail('The :attribute must use the http or https scheme.');

            return;
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($this->allowLocalUrls()) {
            return;
        }

        if ($host === 'localhost' || $this->hasBlockedSuffix($host)) {
            $fail('The :attribute must not point to an internal or local host.');

            return;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicIp($host)) {
                $fail('The :attribute must not point to a private, loopback, or reserved IP address.');
            }

            return;
        }

        $resolvedIps = @gethostbynamel($host);
        if (is_array($resolvedIps)) {
            foreach ($resolvedIps as $ip) {
                if (! $this->isPublicIp($ip)) {
                    $fail('The :attribute resolves to a private, loopback, or reserved IP address.');

                    return;
                }
            }
        }
    }

    private function allowLocalUrls(): bool
    {
        return app()->environment('local') && (bool) config('monitoring.allow_local_urls', false);
    }

    private function hasBlockedSuffix(string $host): bool
    {
        foreach (self::BLOCKED_HOST_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
