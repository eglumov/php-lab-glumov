<?php
declare(strict_types=1);

namespace App;

final class Settings
{
    public const DEFAULT_BG = '#ffffff';
    public const DEFAULT_FG = '#222222';

    public static function isColor($value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    public static function fromCookies(): array
    {
        $bg = $_COOKIE[Auth::COOKIE_BG] ?? '';
        $fg = $_COOKIE[Auth::COOKIE_FG] ?? '';
        return [
            self::isColor($bg) ? strtolower($bg) : self::DEFAULT_BG,
            self::isColor($fg) ? strtolower($fg) : self::DEFAULT_FG,
        ];
    }
}
