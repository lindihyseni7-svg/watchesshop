<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

// Generic prepared-statement CRUD used only with controller-owned table configuration.
final class AdminRepository
{
    public function page(string $table, string $primaryKey, int $page, int $perPage): array
    {
        $total = (int) Database::connection()->query("SELECT COUNT(*) FROM {$table}")->fetch_row()[0];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $stmt = Database::connection()->prepare("SELECT * FROM {$table} ORDER BY {$primaryKey} DESC LIMIT ? OFFSET ?");
        $stmt->bind_param('ii', $perPage, $offset);
        $stmt->execute();
        return [
            'rows' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function find(string $table, string $primaryKey, int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM {$table} WHERE {$primaryKey} = ? LIMIT 1"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function create(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = Database::connection()->prepare(
            "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES ({$placeholders})"
        );
        $values = array_values($data);
        $types = $this->parameterTypes($values);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        return (int) Database::connection()->insert_id;
    }

    public function update(string $table, string $primaryKey, int $id, array $data): void
    {
        $assignments = implode(', ', array_map(fn (string $column) => "{$column} = ?", array_keys($data)));
        $stmt = Database::connection()->prepare(
            "UPDATE {$table} SET {$assignments} WHERE {$primaryKey} = ?"
        );
        $values = [...array_values($data), $id];
        $types = $this->parameterTypes($values);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
    }

    public function delete(string $table, string $primaryKey, int $id): void
    {
        $stmt = Database::connection()->prepare("DELETE FROM {$table} WHERE {$primaryKey} = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
    }

    public function counts(): array
    {
        $tables = [
            'products' => 'orat',
            'users' => 'perdoruesit',
            'brands' => 'brendet',
            'categories' => 'kategorite',
            'offers' => 'ofertat',
            'messages' => 'contact_messages',
            'newsletter' => 'newsletter_subscribers',
            'watch_sale_requests' => 'watch_sale_requests',
            'orders' => 'orders',
            'order_items' => 'order_items',
        ];
        $counts = [];
        foreach ($tables as $key => $table) {
            $counts[$key] = (int) Database::connection()->query("SELECT COUNT(*) FROM {$table}")->fetch_row()[0];
        }
        return $counts;
    }

    public function lowStock(int $threshold, int $limit): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, slug, emri, modeli, stock FROM orat WHERE is_active = 1 AND stock <= ? ORDER BY stock ASC, popularity DESC LIMIT ?'
        );
        $stmt->bind_param('ii', $threshold, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function selectOptions(string $table, string $idColumn, string $labelColumn): array
    {
        $result = Database::connection()->query(
            "SELECT {$idColumn} AS value, {$labelColumn} AS label FROM {$table} ORDER BY {$labelColumn}"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function parameterTypes(array $values): string
    {
        $types = '';
        foreach ($values as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
        }
        return $types;
    }
}
