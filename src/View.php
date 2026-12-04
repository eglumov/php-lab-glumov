<?php
declare(strict_types=1);

namespace App;

final class View
{
    public static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function header(string $title, string $bg, string $fg): void
    {
        header('Content-Type: text/html; charset=utf-8');
        $bg = Settings::isColor($bg) ? $bg : Settings::DEFAULT_BG;
        $fg = Settings::isColor($fg) ? $fg : Settings::DEFAULT_FG;
        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8">'
           . '<meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>' . self::e($title) . '</title><style>'
           . 'body{font-family:Segoe UI,Arial,sans-serif;max-width:640px;margin:30px auto;padding:0 16px;'
           . 'background:' . $bg . ';color:' . $fg . '}'
           . 'form{border:1px solid currentColor;border-radius:8px;padding:14px 18px;margin:14px 0}'
           . 'label{display:block;margin:10px 0 4px}input[type=text],input[type=password]{width:100%;padding:7px;box-sizing:border-box}'
           . 'button{padding:8px 18px;margin-top:12px;cursor:pointer}'
           . '.err{background:#fde8e8;color:#9b1c1c;padding:8px 12px;border-radius:6px;margin:10px 0}'
           . '.ok{background:#e6f6e6;color:#1e6b1e;padding:8px 12px;border-radius:6px;margin:10px 0}'
           . 'table{border-collapse:collapse;width:100%}td,th{border:1px solid currentColor;padding:4px 8px;text-align:left;font-size:14px}'
           . 'code{font-family:Consolas,monospace}a{color:inherit}'
           . '</style></head><body><h1>' . self::e($title) . '</h1>';
    }

    public static function footer(): void
    {
        echo '</body></html>';
    }

    public static function errors(array $errors): void
    {
        foreach ($errors as $err) {
            echo '<div class="err">' . self::e($err) . '</div>';
        }
    }
}
