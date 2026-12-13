<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\OrderRepository;
use App\Repositories\OutOfStockException;
use App\Repositories\ProductRepository;
use App\Services\CartService;
use App\Services\FavoriteService;

// Checkout, order confirmation and the customer's order history.
final class CheckoutController
{
    public function __construct(
        private readonly CartService $cart = new CartService(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly OrderRepository $orders = new OrderRepository()
    ) {
    }

    public function show(array $errors = [], array $old = []): void
    {
        if ($this->cart->isEmpty()) {
            flash('error', 'Shporta eshte bosh.');
            redirect('cart');
        }

        $user = current_user();
        render('checkout', $this->shared([
            'title' => 'Porosia | Watches Prishtina',
            'cart' => $this->cart->details($this->products),
            'errors' => $errors,
            'old' => $old + [
                'name' => $user['name'] ?? '',
                'email' => $user['email'] ?? '',
            ],
        ]));
    }

    public function place(): void
    {
        verify_form_csrf();
        if ($this->cart->isEmpty()) {
            redirect('cart');
        }

        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        $errors = $this->validate($input);
        if ($errors) {
            http_response_code(422);
            $this->show($errors, $input);
            return;
        }
        if (!throttle_form('checkout', 5, 3600)) {
            http_response_code(429);
            $this->show(['general' => 'Shume porosi nga kjo lidhje. Na kontakto direkt per porosi te tjera.'], $input);
            return;
        }

        try {
            $order = $this->orders->place(
                $input + [
                    'user_id' => is_authenticated() ? (int) current_user()['id'] : null,
                    'payment_method' => 'cash_on_delivery',
                    'notes' => $input['notes'] !== '' ? $input['notes'] : null,
                ],
                $_SESSION['cart'],
                CartService::SHIPPING_FEE,
                CartService::FREE_SHIPPING_FROM
            );
        } catch (OutOfStockException $exception) {
            http_response_code(409);
            $this->show(['general' => $exception->productName . ' nuk ka me stok te mjaftueshem. Perditeso shporten dhe provo perseri.'], $input);
            return;
        }

        $this->cart->clear();
        // Guests can reopen their own confirmation page during this session only.
        $_SESSION['placed_orders'][] = $order['order_number'];
        redirect('order/' . $order['order_number']);
    }

    public function confirmation(string $orderNumber): void
    {
        $order = $this->orders->findByNumber($orderNumber);
        if (!$order || !$this->canView($order)) {
            http_response_code(404);
            render('404', $this->shared(['title' => 'Porosia nuk u gjet']));
            return;
        }

        render('order', $this->shared([
            'title' => 'Porosia ' . $order['order_number'] . ' | Watches Prishtina',
            'order' => $order,
            'justPlaced' => ($_SESSION['placed_orders'] ?? [null])[array_key_last($_SESSION['placed_orders'] ?? [null])] === $order['order_number'],
        ]));
    }

    public function history(): void
    {
        require_auth();
        render('account-orders', $this->shared([
            'title' => 'Porosite e mia | Watches Prishtina',
            'orders' => $this->orders->forUser((int) current_user()['id']),
        ]));
    }

    private function canView(array $order): bool
    {
        if (can_access_admin()) {
            return true;
        }
        if (is_authenticated() && (int) $order['user_id'] === (int) current_user()['id']) {
            return true;
        }
        return in_array($order['order_number'], $_SESSION['placed_orders'] ?? [], true);
    }

    private function validate(array $input): array
    {
        $errors = [];
        if (mb_strlen($input['name']) < 3 || mb_strlen($input['name']) > 160) {
            $errors['name'] = 'Shkruaj emrin dhe mbiemrin.';
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 190) {
            $errors['email'] = 'Email nuk eshte valide.';
        }
        if (!preg_match('/^\+?[0-9 ()-]{8,20}$/', $input['phone'])) {
            $errors['phone'] = 'Shkruaj nje numer telefoni valid, p.sh. +383 44 123 456.';
        }
        if (mb_strlen($input['address']) < 5 || mb_strlen($input['address']) > 255) {
            $errors['address'] = 'Shkruaj adresen e plote.';
        }
        if (mb_strlen($input['city']) < 2 || mb_strlen($input['city']) > 120) {
            $errors['city'] = 'Shkruaj qytetin.';
        }
        if (mb_strlen($input['notes']) > 1000) {
            $errors['notes'] = 'Shenimi mund te kete deri ne 1000 karaktere.';
        }
        return $errors;
    }

    private function shared(array $data): array
    {
        return array_merge([
            'cartCount' => $this->cart->count(),
            'favoriteIds' => (new FavoriteService())->ids(),
            'favoriteCount' => (new FavoriteService())->count(),
        ], $data);
    }
}
