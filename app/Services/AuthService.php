<?php

namespace App\Services;

class AuthService
{
    protected \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;

        // session ensure (ideally bootstrap/app.php already does)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * User create (registration)
     */
    public function register(string $name, string $email, string $password): int
    {
        // email unique check
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            throw new \RuntimeException('Email already in use');
        }

        // strong hash
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare("
            INSERT INTO users (name, email, password, created_at, updated_at)
            VALUES (:name, :email, :password, NOW(), NOW())
        ");
        $stmt->execute([
            'name'     => $name,
            'email'    => $email,
            'password' => $hash
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Attempt login (true/false)
     */
    public function attempt(string $email, string $password): bool
    {
        $stmt = $this->db->prepare("
            SELECT id, name, email, password, is_admin
            FROM users WHERE email = :email LIMIT 1
        ");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            return false;
        }

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        // rotate session id to prevent fixation
        session_regenerate_id(true);

        // minimal session payload
        $_SESSION['auth'] = [
            'id'      => (int)$user['id'],
            'name'    => $user['name'],
            'email'   => $user['email'],
            'is_admin'=> (bool)$user['is_admin'],
        ];

        return true;
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        unset($_SESSION['auth']);
        // optional full destroy:
        // session_destroy();
    }

    public function user(): ?array
    {
        return $_SESSION['auth'] ?? null;
    }

    public function check(): bool
    {
        return isset($_SESSION['auth']['id']);
    }

    public function id(): ?int
    {
        return $this->check() ? (int)$_SESSION['auth']['id'] : null;
    }
}

