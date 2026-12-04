<?php
declare(strict_types=1);

namespace App;

use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByLogin(string $login): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE login = :login LIMIT 1');
        $st->execute([':login' => $login]);
        return $st->fetch() ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(string $login, string $passwordHash, string $bg, string $fg): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO users (login, password_hash, bg_color, font_color)
             VALUES (:login, :hash, :bg, :fg)'
        );
        $st->execute([':login' => $login, ':hash' => $passwordHash, ':bg' => $bg, ':fg' => $fg]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateSettings(int $id, string $bg, string $fg): void
    {
        $st = $this->pdo->prepare('UPDATE users SET bg_color = :bg, font_color = :fg WHERE id = :id');
        $st->execute([':bg' => $bg, ':fg' => $fg, ':id' => $id]);
    }

    public function addToken(int $userId, string $selector, string $tokenHash, string $expiresAt): void
    {
        // заодно удаляем просроченные токены
        $this->pdo->exec('DELETE FROM auth_tokens WHERE expires_at < NOW()');
        $st = $this->pdo->prepare(
            'INSERT INTO auth_tokens (user_id, selector, token_hash, expires_at)
             VALUES (:uid, :sel, :hash, :exp)'
        );
        $st->execute([':uid' => $userId, ':sel' => $selector, ':hash' => $tokenHash, ':exp' => $expiresAt]);
    }

    public function findToken(string $selector): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM auth_tokens WHERE selector = :sel LIMIT 1');
        $st->execute([':sel' => $selector]);
        return $st->fetch() ?: null;
    }

    public function deleteToken(string $selector): void
    {
        $st = $this->pdo->prepare('DELETE FROM auth_tokens WHERE selector = :sel');
        $st->execute([':sel' => $selector]);
    }
}
