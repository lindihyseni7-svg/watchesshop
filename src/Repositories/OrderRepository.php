<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use mysqli;
use RuntimeException;

// Order persistence. Placing an order locks the product rows so stock can never go negative.
final class OrderRepository
{
    public const STATUSES = [
        'pending' => 'Ne pritje',
        'processing' => 'Ne pergatitje',
        'shipped' => 'E derguar',
        'completed' => 'E perfunduar',
        'cancelled' => 'E anuluar',
    ];

    /** Statuses an order may move to from each current status. */
    public const TRANSITIONS = [
        'pending' => ['processing', 'cancelled'],
        'paid' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    private mysqli $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * @param array<int,int> $quantities product id => quantity
     * @return array{id:int, order_number:string}
     * @throws OutOfStockException when a product no longer has enough stock
     */
    public function place(array $customer, array $quantities, float $shippingFee, float $freeShippingFrom): array
    {
        $this->db->begin_transaction();
        try {
            $ids = array_keys($quantities);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare(
                "SELECT id, emri, modeli, cmimi, discount_percent, stock FROM orat WHERE id IN ({$placeholders}) FOR UPDATE"
            );
            $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
            $stmt->execute();
            $products = [];
            foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $products[(int) $row['id']] = $row;
            }

            $lines = [];
            $subtotal = 0.0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products[$productId] ?? null;
                if (!$product || (int) $product['stock'] < $quantity) {
                    throw new OutOfStockException($product['emri'] ?? 'Nje produkt');
                }
                $unitPrice = round((float) $product['cmimi'] * (1 - (float) $product['discount_percent'] / 100), 2);
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;
                $lines[] = [$productId, $product['emri'], $product['modeli'], $unitPrice, $quantity, $lineTotal];
            }

            $shipping = $subtotal >= $freeShippingFrom ? 0.0 : $shippingFee;
            $grandTotal = round($subtotal + $shipping, 2);
            $orderNumber = $this->newOrderNumber();

            $stmt = $this->db->prepare(
                'INSERT INTO orders
                    (order_number, user_id, customer_name, customer_email, customer_phone, shipping_address, city,
                     subtotal, shipping_total, grand_total, payment_method, notes, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\')'
            );
            $stmt->bind_param(
                'sisssssdddss',
                $orderNumber,
                $customer['user_id'],
                $customer['name'],
                $customer['email'],
                $customer['phone'],
                $customer['address'],
                $customer['city'],
                $subtotal,
                $shipping,
                $grandTotal,
                $customer['payment_method'],
                $customer['notes']
            );
            $stmt->execute();
            $orderId = (int) $this->db->insert_id;

            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, model, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $this->db->prepare(
                'UPDATE orat SET stock = stock - ?, popularity = LEAST(100, popularity + 1) WHERE id = ?'
            );
            foreach ($lines as [$productId, $name, $model, $unitPrice, $quantity, $lineTotal]) {
                $itemStmt->bind_param('iissdid', $orderId, $productId, $name, $model, $unitPrice, $quantity, $lineTotal);
                $itemStmt->execute();
                $stockStmt->bind_param('ii', $quantity, $productId);
                $stockStmt->execute();
            }

            $this->db->commit();
            return ['id' => $orderId, 'order_number' => $orderNumber];
        } catch (\Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }
    }

    public function findByNumber(string $orderNumber): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
        $stmt->bind_param('s', $orderNumber);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        return $order ? $this->withItems($order) : null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        return $order ? $this->withItems($order) : null;
    }

    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id) AS item_count
             FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Moves an order to a new status; cancelling puts the reserved stock back. */
    public function changeStatus(int $orderId, string $status): void
    {
        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $current = $stmt->get_result()->fetch_row()[0] ?? null;
            if ($current === null || !in_array($status, self::TRANSITIONS[$current] ?? [], true)) {
                throw new RuntimeException('Ky ndryshim statusi nuk lejohet.');
            }

            if ($status === 'cancelled') {
                $restock = $this->db->prepare(
                    'UPDATE orat o JOIN order_items i ON i.product_id = o.id SET o.stock = o.stock + i.quantity WHERE i.order_id = ?'
                );
                $restock->bind_param('i', $orderId);
                $restock->execute();
            }

            $update = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $update->bind_param('si', $status, $orderId);
            $update->execute();
            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }
    }

    public function revenueSummary(): array
    {
        $row = $this->db->query(
            "SELECT
                COUNT(*) AS orders,
                COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN grand_total END), 0) AS revenue,
                SUM(status = 'pending') AS pending
             FROM orders"
        )->fetch_assoc();
        return [
            'orders' => (int) $row['orders'],
            'revenue' => (float) $row['revenue'],
            'pending' => (int) $row['pending'],
        ];
    }

    public function recent(int $limit = 6): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT ?');
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private function withItems(array $order): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, o.slug, o.image FROM order_items i LEFT JOIN orat o ON o.id = i.product_id WHERE i.order_id = ? ORDER BY i.id'
        );
        $orderId = (int) $order['id'];
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $order['items'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        return $order;
    }

    private function newOrderNumber(): string
    {
        return 'WP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
