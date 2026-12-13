<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

// Fixed-window rate limiter stored in MySQL, so limits survive new sessions and cleared cookies.
final class RateLimiter
{
    public function tooManyAttempts(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT hits, TIMESTAMPDIFF(SECOND, window_started_at, NOW()) AS age FROM rate_limits WHERE bucket = ? LIMIT 1'
        );
        $bucket = $this->bucket($key);
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        return $row !== null && (int) $row['age'] < $windowSeconds && (int) $row['hits'] >= $maxAttempts;
    }

    public function hit(string $key, int $windowSeconds): void
    {
        $bucket = $this->bucket($key);
        $stmt = Database::connection()->prepare(
            'INSERT INTO rate_limits (bucket, hits, window_started_at) VALUES (?, 1, NOW())
             ON DUPLICATE KEY UPDATE
                hits = IF(TIMESTAMPDIFF(SECOND, window_started_at, NOW()) >= ?, 1, hits + 1),
                window_started_at = IF(TIMESTAMPDIFF(SECOND, window_started_at, NOW()) >= ?, NOW(), window_started_at)'
        );
        $stmt->bind_param('sii', $bucket, $windowSeconds, $windowSeconds);
        $stmt->execute();
    }

    public function clear(string $key): void
    {
        $bucket = $this->bucket($key);
        $stmt = Database::connection()->prepare('DELETE FROM rate_limits WHERE bucket = ?');
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
    }

    /** Counts one attempt and reports whether the caller is still within the limit. */
    public function attempt(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        if ($this->tooManyAttempts($key, $maxAttempts, $windowSeconds)) {
            return false;
        }
        $this->hit($key, $windowSeconds);
        return true;
    }

    private function bucket(string $key): string
    {
        return hash('sha256', $key);
    }
}
