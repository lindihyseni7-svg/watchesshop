<?php
declare(strict_types=1);

namespace App\Repositories;

// Product catalog queries, filtering, sorting, pagination and detail retrieval.
use App\Core\Database;
use mysqli;

final class ProductRepository
{
    private mysqli $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function featured(int $limit = 8): array
    {
        $sql = "SELECT * FROM orat WHERE is_active = 1 ORDER BY popularity DESC, created_at DESC, id DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Most popular visible products; popularity grows with every order placed. */
    public function bestSellers(int $limit = 8): array
    {
        return $this->featured($limit);
    }

    public function discounted(int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM orat WHERE is_active = 1 AND discount_percent > 0 AND stock > 0
             ORDER BY discount_percent DESC, popularity DESC LIMIT ?'
        );
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function newest(int $limit = 8): array
    {
        $sql = "SELECT * FROM orat WHERE is_active = 1 ORDER BY is_new DESC, created_at DESC, id DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int|string $identifier, bool $visibleOnly = true): ?array
    {
        $field = is_numeric($identifier) ? 'id' : 'slug';
        $visible = $visibleOnly ? ' AND is_active = 1' : '';
        $stmt = $this->db->prepare("SELECT * FROM orat WHERE {$field} = ?{$visible} LIMIT 1");
        if ($field === 'id') {
            $id = (int) $identifier;
            $stmt->bind_param('i', $id);
        } else {
            $slug = (string) $identifier;
            $stmt->bind_param('s', $slug);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function related(array $product, int $limit = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM orat WHERE is_active = 1 AND brand = ? AND id <> ? ORDER BY popularity DESC LIMIT ?'
        );
        $stmt->bind_param('sii', $product['brand'], $product['id'], $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function brands(): array
    {
        $result = $this->db->query(
            "SELECT brand, COUNT(*) AS total FROM orat WHERE is_active = 1 AND brand <> '' GROUP BY brand ORDER BY brand"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function stats(): array
    {
        $result = $this->db->query(
            'SELECT COUNT(*) AS products, COUNT(DISTINCT brand) AS brands, MIN(cmimi) AS min_price FROM orat WHERE is_active = 1'
        );
        return $result->fetch_assoc();
    }

    public function catalog(array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = 12;
        $where = ['is_active = 1'];
        $params = [];
        $types = '';

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(emri LIKE ? OR modeli LIKE ? OR brand LIKE ? OR pershkrimi LIKE ? OR historia LIKE ? OR movement LIKE ? OR material LIKE ? OR water_resistance LIKE ? OR slug LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
            $types .= 'sssssssss';
        }

        $brand = trim((string) ($filters['brand'] ?? ''));
        if ($brand !== '') {
            $where[] = 'brand = ?';
            $params[] = $brand;
            $types .= 's';
        }

        if (($filters['min'] ?? '') !== '' && is_numeric($filters['min'])) {
            $where[] = 'cmimi >= ?';
            $params[] = (float) $filters['min'];
            $types .= 'd';
        }

        if (($filters['max'] ?? '') !== '' && is_numeric($filters['max'])) {
            $where[] = 'cmimi <= ?';
            $params[] = (float) $filters['max'];
            $types .= 'd';
        }

        if (!empty($filters['discount'])) {
            $where[] = 'discount_percent > 0';
        }

        if (!empty($filters['in_stock'])) {
            $where[] = 'stock > 0';
        }

        $orders = [
            'newest' => 'is_new DESC, created_at DESC, id DESC',
            'popular' => 'popularity DESC, id DESC',
            'discount_desc' => 'discount_percent DESC, popularity DESC',
            'price_asc' => '(cmimi * (1 - discount_percent / 100)) ASC',
            'price_desc' => '(cmimi * (1 - discount_percent / 100)) DESC',
            'brand_asc' => 'brand ASC, emri ASC',
            'brand_desc' => 'brand DESC, emri DESC',
        ];
        $order = $orders[$filters['sort'] ?? 'newest'] ?? $orders['newest'];
        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare('SELECT COUNT(*) AS total FROM orat' . $whereSql);
        if ($params) {
            $countStmt->bind_param($types, ...$params);
        }
        $countStmt->execute();
        $total = (int) $countStmt->get_result()->fetch_assoc()['total'];

        $offset = ($page - 1) * $perPage;
        $dataSql = "SELECT * FROM orat{$whereSql} ORDER BY {$order} LIMIT ? OFFSET ?";
        $dataParams = [...$params, $perPage, $offset];
        $dataTypes = $types . 'ii';
        $stmt = $this->db->prepare($dataSql);
        $stmt->bind_param($dataTypes, ...$dataParams);
        $stmt->execute();

        return [
            'items' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmt = $this->db->prepare("SELECT * FROM orat WHERE id IN ({$placeholders})");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $indexed = [];
        foreach ($products as $product) {
            $indexed[(int) $product['id']] = $product;
        }
        return $indexed;
    }
}
