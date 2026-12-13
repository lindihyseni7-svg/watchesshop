<?php
declare(strict_types=1);

namespace App\Repositories;

use RuntimeException;

// Raised while placing an order when a product no longer has the requested quantity.
final class OutOfStockException extends RuntimeException
{
    public function __construct(public readonly string $productName)
    {
        parent::__construct("{$productName} nuk ka me stok te mjaftueshem.");
    }
}
