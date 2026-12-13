<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Services\CartService;
use App\Services\FavoriteService;
use App\Services\RateLimiter;

// Serves guest authentication pages and processes login/registration actions.
final class AuthController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SECONDS = 900;

    public function __construct(
        private readonly AuthService $auth = new AuthService(),
        private readonly RateLimiter $limiter = new RateLimiter()
    ) {
    }

    public function loginForm(): void
    {
        require_guest();
        render('auth/login', $this->viewData('Kycu | Watches Prishtina'));
    }

    public function login(): void
    {
        require_guest();
        verify_form_csrf();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $accountKey = 'login:' . $email . '|' . client_ip();
        $ipKey = 'login-ip:' . client_ip();

        if ($this->limiter->tooManyAttempts($accountKey, self::MAX_LOGIN_ATTEMPTS, self::LOGIN_WINDOW_SECONDS)
            || $this->limiter->tooManyAttempts($ipKey, self::MAX_LOGIN_ATTEMPTS * 4, self::LOGIN_WINDOW_SECONDS)) {
            http_response_code(429);
            render('auth/login', $this->viewData('Kycu | Watches Prishtina', [
                'error' => 'Shume tentativa te deshtuara. Provo perseri pas 15 minutash.',
                'old' => ['email' => $email],
            ]));
            return;
        }

        if ($this->auth->attempt($email, (string) ($_POST['password'] ?? ''))) {
            $this->limiter->clear($accountKey);
            flash('success', 'Mire se erdhe perseri.');
            $intended = $_SESSION['intended'] ?? null;
            unset($_SESSION['intended']);
            redirect(can_access_admin() && !$intended ? 'admin' : ($intended ?? ''));
        }

        $this->limiter->hit($accountKey, self::LOGIN_WINDOW_SECONDS);
        $this->limiter->hit($ipKey, self::LOGIN_WINDOW_SECONDS);
        http_response_code(422);
        render('auth/login', $this->viewData('Kycu | Watches Prishtina', [
            'error' => 'Email ose fjalekalim i pasakte.',
            'old' => ['email' => $email],
        ]));
    }

    public function registerForm(): void
    {
        require_guest();
        render('auth/register', $this->viewData('Regjistrohu | Watches Prishtina'));
    }

    public function register(): void
    {
        require_guest();
        verify_form_csrf();
        if (!(new RateLimiter())->attempt('register:' . client_ip(), 5, 3600)) {
            http_response_code(429);
            render('auth/register', $this->viewData('Regjistrohu | Watches Prishtina', [
                'errors' => ['general' => 'Shume regjistrime nga kjo lidhje. Provo perseri me vone.'],
                'old' => $_POST,
            ]));
            return;
        }
        $data = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'personal_number' => null,
            'password' => $_POST['password'] ?? '',
            'password_confirmation' => $_POST['password_confirmation'] ?? '',
        ];
        $errors = $this->auth->register($data);
        if ($errors) {
            render('auth/register', $this->viewData('Regjistrohu | Watches Prishtina', [
                'errors' => $errors,
                'old' => $data,
            ]));
            return;
        }
        flash('success', 'Llogaria u krijua. Tani mund te kycesh.');
        redirect('login');
    }

    public function logout(): void
    {
        require_auth();
        verify_form_csrf();
        $this->auth->logout();
        flash('success', 'U ckyce me sukses.');
        redirect('');
    }

    private function viewData(string $title, array $data = []): array
    {
        return array_merge([
            'title' => $title,
            'cartCount' => (new CartService())->count(),
            'favoriteIds' => (new FavoriteService())->ids(),
            'favoriteCount' => (new FavoriteService())->count(),
        ], $data);
    }
}
