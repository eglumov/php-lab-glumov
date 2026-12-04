<?php
declare(strict_types=1);

namespace App;

use PDOException;

final class Auth
{
    public const COOKIE_REMEMBER = 'remember';
    public const COOKIE_BG       = 'bg_color';
    public const COOKIE_FG       = 'font_color';

    private UserRepository $users;
    private ?array $user = null;
    private bool $resolved = false;

    public function __construct(?UserRepository $users = null)
    {
        date_default_timezone_set((string)Config::get('timezone', 'UTC'));
        $this->users = $users ?? new UserRepository(Database::pdo());

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('lab3_sid');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;

        if (!empty($_SESSION['user_id'])) {
            $u = $this->users->findById((int)$_SESSION['user_id']);
            if ($u !== null) {
                $this->user = $u;
                return $u;
            }
            unset($_SESSION['user_id']);
        }
        $this->user = $this->loginByRememberCookie();
        return $this->user;
    }

    public function via(): string
    {
        return (string)($_SESSION['via'] ?? 'password');
    }

    public function register(string $login, string $password, string $password2, string $bg, string $fg): array
    {
        $errors = [];
        if (preg_match('/^[A-Za-z0-9_]{3,32}$/', $login) !== 1) {
            $errors[] = 'Логин: 3–32 символа, только латинские буквы, цифры и подчёркивание.';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'Пароль должен быть не короче 6 символов.';
        }
        if ($password !== $password2) {
            $errors[] = 'Пароли не совпадают.';
        }
        if (!Settings::isColor($bg) || !Settings::isColor($fg)) {
            $errors[] = 'Некорректный цвет (ожидается формат #rrggbb).';
        }
        if ($errors) {
            return $errors;
        }
        if ($this->users->findByLogin($login) !== null) {
            return ['Пользователь с таким логином уже существует.'];
        }
        try {
            $this->users->create($login, password_hash($password, PASSWORD_DEFAULT), strtolower($bg), strtolower($fg));
        } catch (PDOException $e) {
            return ['Не удалось создать пользователя: логин уже занят или ошибка БД.'];
        }
        return [];
    }

    public function attempt(string $login, string $password): bool
    {
        $u = $this->users->findByLogin($login);
        if ($u === null || !password_verify($password, $u['password_hash'])) {
            return false;
        }
        $this->openSession($u, 'password');
        $this->issueRememberToken((int)$u['id']);
        return true;
    }

    public function updateSettings(int $userId, string $bg, string $fg): array
    {
        if (!Settings::isColor($bg) || !Settings::isColor($fg)) {
            return ['Некорректный цвет (ожидается формат #rrggbb).'];
        }
        $bg = strtolower($bg);
        $fg = strtolower($fg);
        $this->users->updateSettings($userId, $bg, $fg);
        $this->setSettingsCookies($bg, $fg);
        return [];
    }

    public function logout(): void
    {
        $parts = $this->parseRememberCookie();
        if ($parts !== null) {
            $this->users->deleteToken($parts[0]);
        }

        $_SESSION = [];
        $this->expireCookie(session_name());
        session_destroy();

        $this->expireCookie(self::COOKIE_REMEMBER);
        $this->expireCookie(self::COOKIE_BG);
        $this->expireCookie(self::COOKIE_FG);

        $this->user = null;
        $this->resolved = true;
    }


    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    public function checkCsrf($token): bool
    {
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    private function openSession(array $u, string $via): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['via']     = $via;
        $this->setSettingsCookies($u['bg_color'], $u['font_color']);
        $this->user = $u;
        $this->resolved = true;
    }

    private function loginByRememberCookie(): ?array
    {
        $parts = $this->parseRememberCookie();
        if ($parts === null) {
            if (($_COOKIE[self::COOKIE_REMEMBER] ?? '') !== '') {
                $this->expireCookie(self::COOKIE_REMEMBER);
            }
            return null;
        }
        [$selector, $validator] = $parts;

        $row = $this->users->findToken($selector);
        if ($row === null) {
            $this->expireCookie(self::COOKIE_REMEMBER);
            return null;
        }
        $valid = strtotime($row['expires_at']) > time()
              && hash_equals($row['token_hash'], hash('sha256', $validator));
        if (!$valid) {
            $this->users->deleteToken($selector);
            $this->expireCookie(self::COOKIE_REMEMBER);
            return null;
        }

        $u = $this->users->findById((int)$row['user_id']);
        if ($u === null) {
            $this->users->deleteToken($selector);
            $this->expireCookie(self::COOKIE_REMEMBER);
            return null;
        }

        $this->users->deleteToken($selector);
        $this->openSession($u, 'remember');
        $this->issueRememberToken((int)$u['id']);
        return $u;
    }

    private function issueRememberToken(int $userId): void
    {
        $selector  = bin2hex(random_bytes(9)); 
        $validator = bin2hex(random_bytes(32)); 
        $expires   = time() + 86400 * (int)Config::get('remember_days', 30);

        $this->users->addToken($userId, $selector, hash('sha256', $validator), date('Y-m-d H:i:s', $expires));
        $this->setCookie(self::COOKIE_REMEMBER, $selector . ':' . $validator, $expires, true);
    }

    private function parseRememberCookie(): ?array
    {
        $raw = $_COOKIE[self::COOKIE_REMEMBER] ?? '';
        if (is_string($raw) && preg_match('/^([0-9a-f]{18}):([0-9a-f]{64})$/', $raw, $m) === 1) {
            return [$m[1], $m[2]];
        }
        return null;
    }

    private function setSettingsCookies(string $bg, string $fg): void
    {
        $expires = time() + 86400 * (int)Config::get('remember_days', 30);

        $this->setCookie(self::COOKIE_BG, $bg, $expires, false);
        $this->setCookie(self::COOKIE_FG, $fg, $expires, false);
    }

    private function setCookie(string $name, string $value, int $expires, bool $httpOnly): void
    {
        setcookie($name, $value, [
            'expires'  => $expires,
            'path'     => '/',
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
    }

    private function expireCookie(string $name): void
    {
        setcookie($name, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax']);
    }
}
