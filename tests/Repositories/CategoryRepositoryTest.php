<?php

declare(strict_types=1);

namespace Tests\Repositories;

use App\Repositories\CategoryRepository;
use Tests\DatabaseTestCase;

final class CategoryRepositoryTest extends DatabaseTestCase
{
    public function testAllReturnsSeededCategoriesSortedByName(): void
    {
        $names = array_column((new CategoryRepository($this->db))->all(), 'name');

        // utf8mb4_unicode_ci sorts "Đ" right after "D", as in the Serbian alphabet.
        self::assertSame(['Energetika', 'Građevina', 'IT i softver', 'Saobraćaj', 'Usluge', 'Zdravstvo'], $names);
    }

    public function testIdsAreIntegers(): void
    {
        $ids = (new CategoryRepository($this->db))->ids();

        self::assertCount(6, $ids);
        self::assertContainsOnlyInt($ids);
    }
}
