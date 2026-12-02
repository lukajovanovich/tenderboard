<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoryRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /** @return list<array{id: int, name: string, slug: string}> */
    public function all(): array
    {
        return $this->db->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll();
    }

    /** @return list<int> used to validate that a submitted category_id really exists */
    public function ids(): array
    {
        return array_map('intval', $this->db->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN));
    }
}
