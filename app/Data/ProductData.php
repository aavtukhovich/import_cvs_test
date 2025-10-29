<?php

namespace App\Data;

class ProductData
{
    public function __construct(
        public string $name,
        public string $desc,
        public string $code,
        public float $price,
        public int $stock,
        public bool $discontinued,
    ) {
    }

    public static function fromCsvRow(array $row): self
    {
        return new self(
            name: trim($row['product_name'] ?? ''),
            desc: trim($row['product_description'] ?? ''),
            code: trim($row['product_code'] ?? ''),
            price: self::parsePrice($row['cost_in_gbp'] ?? '0'),
            stock: (int) ($row['stock'] ?? 0),
            discontinued: self::parseDiscontinued($row['discontinued'] ?? ''),
        );
    }

    private static function parsePrice(string $price): float
    {
        $price = preg_replace('/[^0-9.]/', '', $price);
        return (float) $price;
    }

    private static function parseDiscontinued(string $discontinued): bool
    {
        $discontinued = strtolower(trim($discontinued));
        return in_array($discontinued, ['yes', 'y', '1', 'true']);
    }
}
