<?php

namespace App\Support;

/**
 * Minimal user-agent parser for the "active devices" and "login history" cards.
 * Only the browser family and the OS family are needed, so a short ordered list
 * of patterns is enough — no third-party package. Unknown agents yield null.
 */
class UserAgent
{
    /**
     * Browser patterns, most specific first: Edge, Opera and Samsung Internet
     * all carry "Chrome/", and Chrome carries "Safari/".
     *
     * @var array<string, string>
     */
    private const BROWSERS = [
        '/Edg(e|A|iOS)?\//' => 'Edge',
        '/(OPR|Opera)\//' => 'Opera',
        '/SamsungBrowser\//' => 'Samsung Internet',
        '/(Firefox|FxiOS)\//' => 'Firefox',
        '/(Chrome|CriOS|Chromium)\//' => 'Chrome',
        '/Version\/[\d.]+.*Safari\//' => 'Safari',
    ];

    /**
     * OS patterns, most specific first: Android agents also say "Linux",
     * and iPad agents may say "Mac OS X".
     *
     * @var array<string, string>
     */
    private const SYSTEMS = [
        '/Windows/' => 'Windows',
        '/Android/' => 'Android',
        '/(iPhone|iPad|iPod)/' => 'iOS',
        '/CrOS/' => 'ChromeOS',
        '/Mac OS X|Macintosh/' => 'macOS',
        '/Linux/' => 'Linux',
    ];

    /**
     * @return array{browser: string|null, os: string|null}
     */
    public static function parse(?string $agent): array
    {
        return [
            'browser' => self::match(self::BROWSERS, $agent),
            'os' => self::match(self::SYSTEMS, $agent),
        ];
    }

    /**
     * @param  array<string, string>  $patterns
     */
    private static function match(array $patterns, ?string $agent): ?string
    {
        if (! $agent) {
            return null;
        }

        foreach ($patterns as $pattern => $name) {
            if (preg_match($pattern, $agent)) {
                return $name;
            }
        }

        return null;
    }
}
