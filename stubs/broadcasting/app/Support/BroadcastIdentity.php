<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class BroadcastIdentity
{
    public const BROWSER_COOKIE = 'broadcasting_browser';

    private const COOKIE_LIFETIME_MINUTES = 60 * 24 * 365 * 5;

    public static function globalChannel(): string
    {
        return 'commands.global';
    }

    public static function browserChannel(string $browserId): string
    {
        return 'commands.browser.' . $browserId;
    }

    public static function tabChannel(string $tabId): string
    {
        return 'commands.tab.' . $tabId;
    }

    public function browserIdFromRequest(Request $request): ?string
    {
        $browserId = $request->cookie(self::BROWSER_COOKIE);

        return is_string($browserId) && Str::isUuid($browserId) ? $browserId : null;
    }

    public function generateId(): string
    {
        return (string) Str::uuid();
    }

    public function browserCookie(string $browserId): Cookie
    {
        return cookie(
            self::BROWSER_COOKIE,
            $browserId,
            self::COOKIE_LIFETIME_MINUTES,
            '/',
            null,
            null,
            true,
            false,
            'lax',
        );
    }

    public function browserToken(string $browserId): string
    {
        return $this->sign([
            'type' => 'browser',
            'browser_id' => $browserId,
        ]);
    }

    public function tabToken(string $browserId, string $tabId): string
    {
        return $this->sign([
            'type' => 'tab',
            'browser_id' => $browserId,
            'tab_id' => $tabId,
        ]);
    }

    public function browserIdFromToken(string $token): ?string
    {
        $payload = $this->verifyToken($token);

        if ($payload === null || ($payload['type'] ?? null) !== 'browser') {
            return null;
        }

        $browserId = $payload['browser_id'] ?? null;

        return is_string($browserId) && Str::isUuid($browserId) ? $browserId : null;
    }

    /**
     * @return array{browserId: string, tabId: string}|null
     */
    public function tabIdentityFromToken(string $token): ?array
    {
        $payload = $this->verifyToken($token);

        if ($payload === null || ($payload['type'] ?? null) !== 'tab') {
            return null;
        }

        $browserId = $payload['browser_id'] ?? null;
        $tabId = $payload['tab_id'] ?? null;

        if (! is_string($browserId) || ! is_string($tabId) || ! Str::isUuid($browserId) || ! Str::isUuid($tabId)) {
            return null;
        }

        return [
            'browserId' => $browserId,
            'tabId' => $tabId,
        ];
    }

    /**
     * @param array<string, string> $payload
     */
    private function sign(array $payload): string
    {
        $encoded = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $encoded, $this->key(), true);

        return $encoded . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyToken(string $token): ?array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        [$encoded, $signature] = $parts;
        $expected = $this->base64UrlEncode(hash_hmac('sha256', $encoded, $this->key(), true));

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $json = $this->base64UrlDecode($encoded);

        if ($json === null) {
            return null;
        }

        try {
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        $remainder = strlen($value) % 4;

        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    private function key(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $key;
    }
}
