<?php

use Kirby\Cache\Cache;
use Kirby\Toolkit\Str;

/**
 * Limits for every mail the site sends: per IP, per address and a budget for the whole site.
 *
 * Counters live in the plugin cache under hashed keys, never plain addresses or IPs.
 * Concurrent requests may overshoot a limit by one or two; the site budget stays the hard ceiling.
 */
class MailGuard
{
    public const KINDS = ['reset', 'verify'];

    /** Domains and TLDs that never get mail (RFC 2606, RFC 6761) */
    protected const RESERVED_DOMAINS = ['example.com', 'example.net', 'example.org'];
    protected const RESERVED_TLDS    = ['test', 'invalid', 'localhost', 'example'];

    public static function option(string $key): int|float
    {
        return option('kreativ-anders.mail-guard.' . $key);
    }

    protected static function cache(): Cache
    {
        return kirby()->cache('kreativ-anders.mail-guard');
    }

    protected static function hash(string $value): string
    {
        return hash('sha256', Str::lower(trim($value)));
    }

    /**
     * Checks and records one mail request.
     *
     * @return 'ok'|'ip'|'address'|'paused'
     */
    public static function check(string $kind, string $email): string
    {
        if (!in_array($kind, static::KINDS, true)) {
            throw new InvalidArgumentException('Unknown mail kind: ' . $kind);
        }

        if (static::budgetLeft($kind) === false) {
            return 'paused';
        }

        $cache = static::cache();
        $ip    = 'ip.' . static::hash((string)kirby()->visitor()->ip(hash: true)) . '.' . date('YmdH');
        $hits  = (int)$cache->get($ip, 0);

        $cache->set($ip, $hits + 1, 60);

        if ($hits >= static::option('perIp')) {
            return 'ip';
        }

        $address = 'addr.' . $kind . '.' . static::hash($email);

        if ($cache->exists($address)) {
            return 'address';
        }

        // the cache expires in whole minutes (0 would mean forever, so no limit is stored at all)
        if (($minutes = (int)ceil(static::option('perAddress') / 60)) > 0) {
            $cache->set($address, time(), $minutes);
        }

        return 'ok';
    }

    /** When the address may get the next mail of this kind, null if it may now */
    public static function nextAllowed(string $kind, string $email): ?int
    {
        $sent = static::cache()->get('addr.' . $kind . '.' . static::hash($email));

        if (!is_int($sent) || ($next = $sent + (int)static::option('perAddress')) <= time()) {
            return null;
        }

        return $next;
    }

    /** A filled honeypot or a form sent too fast (or without having been rendered) */
    public static function isBot(): bool
    {
        if (!empty(get('bc_hp'))) {
            return true;
        }

        $rendered = kirby()->session()->get('mail-guard.form');

        return !is_int($rendered) || time() - $rendered < static::option('minSeconds');
    }

    /** Remembers when a mail form was rendered (time trap) */
    public static function stampForm(): void
    {
        kirby()->session()->set('mail-guard.form', time());
    }

    /** A mail that is built and validated but neither sent nor collected in Kirby's test mode */
    public static function unsent(array $props): Kirby\Email\Email
    {
        $debug = Kirby\Email\Email::$debug;
        Kirby\Email\Email::$debug = false;

        try {
            return new Kirby\Email\PHPMailer($props, true);
        } finally {
            Kirby\Email\Email::$debug = $debug;
        }
    }

    public static function isReserved(string $email): bool
    {
        $domain = Str::lower(trim(Str::after($email, '@')));

        foreach (static::RESERVED_DOMAINS as $reserved) {
            if ($domain === $reserved || str_ends_with($domain, '.' . $reserved)) {
                return true;
            }
        }

        $tld = str_contains($domain, '.') ? substr(strrchr($domain, '.'), 1) : $domain;

        return in_array($tld, static::RESERVED_TLDS, true);
    }

    /** Mail limit of a window: 'hour', 'day' or 'month' */
    public static function limit(string $window): int
    {
        return (int)static::option(match ($window) {
            'hour'  => 'perHour',
            'day'   => 'perDay',
            'month' => 'perMonth',
        });
    }

    /** Cache keys and lifetimes (minutes) of the current windows */
    protected static function windows(): array
    {
        return [
            'hour'  => ['sent.h.' . date('YmdH'), 60],
            'day'   => ['sent.d.' . date('Ymd'), 60 * 24],
            'month' => ['sent.m.' . date('Ym'), 60 * 24 * 31],
        ];
    }

    protected static function sent(string $window): int
    {
        return (int)static::cache()->get(static::windows()[$window][0], 0);
    }

    /** Verification mails may only use part of the budget, the rest stays for resets */
    public static function budgetLeft(string $kind = 'reset'): bool
    {
        $share = $kind === 'verify' ? (float)static::option('verifyShare') : 1.0;

        foreach (['hour', 'day', 'month'] as $window) {
            $limit = (int)floor(static::limit($window) * $share);

            if (static::sent($window) >= $limit) {
                return false;
            }
        }

        return true;
    }

    /** Counts one sent mail */
    public static function record(): void
    {
        $cache = static::cache();

        foreach (static::windows() as $window => [$key, $minutes]) {
            $cache->set($key, static::sent($window) + 1, $minutes);
        }
    }

    public static function sentThisMonth(): int
    {
        return static::sent('month');
    }

    /** Remembers the first blocked mail of the month; returns true for the first one */
    public static function markPaused(): bool
    {
        $key = 'paused.' . date('Ym');

        if (static::cache()->exists($key)) {
            return false;
        }

        static::cache()->set($key, time(), 60 * 24 * 31);

        return true;
    }

    /** When mail was first blocked this month, null while the budget lasts */
    public static function pausedSince(): ?int
    {
        if (static::budgetLeft()) {
            return null;
        }

        $since = static::cache()->get('paused.' . date('Ym'));

        return is_int($since) ? $since : null;
    }
}
