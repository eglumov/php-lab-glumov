<?php
declare(strict_types=1);

namespace App;

final class Config
{
    private static ?array $data = null;

    public static function get(string $key, $default = null)
    {
        if (self::$data === null) {
            self::$data = require dirname(__DIR__) . '/config.php';
        }
        $value = self::$data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
