<?php
declare(strict_types=1);

namespace App\Services;

// Keeps cart quantities in session and resolves live product pricing from the database.
use App\Repositories\ProductRepository;

final class CartService
{
    public const FREE_SHIPPING_FROM = 300.0;
    public const SHIPPING_FEE = 10.0;

    public function add(int $productId, int $quantity = 1): void
    {
        $quantity = max(1, min(10, $quantity));
        $_SESSION['cart'][$productId] = min(10, ($_SESSION['cart'][$productId] ?? 0) + $quantity);
    }

    public function update(int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }
        $_SESSION['cart'][$productId] = min(10, $quantity);
    }

    public function remove(int $productId): void
    {
        unset($_SESSION['cart'][$productId]);
    }

    public function quantity(int $productId): int
    {
        return (int) ($_SESSION['cart'][$productId] ?? 0);
    }

    public function clear(): void
    {
        $_SESSION['cart'] = [];
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    public function count(): int
    {
        return array_sum($_SESSION['cart'] ?? []);
    }

    public function details(ProductRepository $products): array
    {
        $cart = $_SESSION['cart'] ?? [];
        $records = $products->findMany(array_keys($cart));
        $items = [];
        $total = 0.0;

        foreach ($cart as $id => $quantity) {
            if (!isset($records[$id])) {
                continue;
            }
            $product = $records[$id];
            $price = round((float) $product['cmimi'] * (1 - ((float) $product['discount_percent'] / 100)), 2);
            $subtotal = $price * $quantity;
            $total += $subtotal;
            $items[] = compact('product', 'quantity', 'price', 'subtotal');
        }

        $shipping = $items && $total < self::FREE_SHIPPING_FROM ? self::SHIPPING_FEE : 0.0;
        $grand_total = $total + $shipping;

        return compact('items', 'total', 'shipping', 'grand_total');
    }
}
