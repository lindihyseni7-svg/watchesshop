<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

// Handles password verification, hash upgrades and secure session identity.
final class AuthService
{
    private const DUMMY_HASH = '$2y$10$4qrBZBSgTQNJRFbznJEGUOEzTulEPBT58K7UNxp8e9Ho3C3aZbr/G';

    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    public function attempt(string $email, string $password): bool
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        // Verify against a dummy hash when the email is unknown so response time
        // does not reveal which accounts exist.
        $stored = $user ? (string) $user['fjalekalimi'] : self::DUMMY_HASH;
        if (!password_verify($password, $stored) || !$user) {
            return false;
        }

        if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
            $this->users->upgradePassword((int) $user['perdoruesiid'], $password);
        }

        session_regenerate_id(true);
        $_SESSION['perdoruesi'] = [
            'id' => (int) $user['perdoruesiid'],
            'name' => trim($user['emri'] . ' ' . $user['mbiemri']),
            'email' => $user['email'],
            'role' => $this->normalizeRole($user['role']),
        ];
        $this->users->markLogin((int) $user['perdoruesiid']);
        return true;
    }

    public function register(array $data): array
    {
        $data['email'] = strtolower(trim($data['email'] ?? ''));
        $errors = $this->validate($data);
        if ($this->users->emailExists($data['email'])) {
            $errors['email'] = 'Ky email eshte regjistruar me pare.';
        }
        if ($errors) {
            return $errors;
        }

        $data['role'] = 'Perdorues';
        $this->users->create($data);
        return [];
    }

    public function logout(): void
    {
        // Cart and favorites are visitor data; only the identity is removed.
        unset($_SESSION['perdoruesi']);
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
    }

    private function validate(array $data): array
    {
        $errors = [];
        $firstName = trim($data['first_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $password = (string) ($data['password'] ?? '');
        if (mb_strlen($firstName) < 2 || mb_strlen($firstName) > 100) $errors['first_name'] = 'Shkruaj emrin.';
        if (mb_strlen($lastName) < 2 || mb_strlen($lastName) > 100) $errors['last_name'] = 'Shkruaj mbiemrin.';
        if (!filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 190) $errors['email'] = 'Email nuk eshte valide.';
        if (strlen($password) < 8) {
            $errors['password'] = 'Fjalekalimi duhet te kete se paku 8 karaktere.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Fjalekalimi mund te kete deri ne 72 karaktere.';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Fjalekalimi duhet te kete shkronja dhe numra.';
        }
        if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = 'Fjalekalimet nuk perputhen.';
        }
        return $errors;
    }

    private function normalizeRole(string $role): string
    {
        $normalized = strtolower(trim($role));
        if (in_array($normalized, ['admin', 'administrator'], true)) {
            return 'Administrator';
        }
        if (in_array($normalized, ['demoadmin', 'demo_admin', 'demo-admin', 'demo viewer', 'demo_viewer'], true)) {
            return 'DemoAdmin';
        }
        return 'Perdorues';
    }
}
