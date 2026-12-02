<?php

declare(strict_types=1);

namespace Tests\Repositories;

use App\Repositories\CompanyRepository;
use App\Repositories\TenderRepository;
use Tests\DatabaseTestCase;

final class TenderRepositoryTest extends DatabaseTestCase
{
    private TenderRepository $tenders;
    private int $owner;
    private int $otherCompany;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenders = new TenderRepository($this->db);

        $companies = new CompanyRepository($this->db);
        $this->owner = $companies->create([
            'name' => 'Gradnja doo', 'email' => 'gradnja@test.rs', 'password_hash' => 'x', 'city' => 'Novi Sad',
        ]);
        $this->otherCompany = $companies->create([
            'name' => 'Druga firma', 'email' => 'druga@test.rs', 'password_hash' => 'x', 'city' => 'Niš',
        ]);
    }

    private function tenderData(array $overrides = []): array
    {
        return [
            'category_id' => 1,
            'title'       => 'Izgradnja parkinga',
            'description' => 'Izgradnja parkinga sa 50 mesta u centru grada.',
            'city'        => 'Novi Sad',
            'budget'      => '1500000.00',
            'deadline'    => '2030-01-15',
            ...$overrides,
        ];
    }

    public function testCreateAndFindByIdWithCompanyAndCategory(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        $tender = $this->tenders->findById($id);

        self::assertSame('Izgradnja parkinga', $tender['title']);
        self::assertSame($this->owner, $tender['company_id']);
        self::assertSame('Gradnja doo', $tender['company_name']);
        self::assertSame('Građevina', $tender['category_name']);
        self::assertSame('1500000.00', $tender['budget']);
        self::assertSame('2030-01-15', $tender['deadline']);
        self::assertSame('open', $tender['status']);
    }

    public function testEmptyBudgetIsStoredAsNull(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData(['budget' => '']));

        self::assertNull($this->tenders->findById($id)['budget']);
    }

    public function testFindByIdReturnsNullWhenMissing(): void
    {
        self::assertNull($this->tenders->findById(999999));
    }

    public function testFindByCompanyReturnsOnlyThatCompanysTendersNewestFirst(): void
    {
        $first = $this->tenders->create($this->owner, $this->tenderData(['title' => 'Prvi tender']));
        $second = $this->tenders->create($this->owner, $this->tenderData(['title' => 'Drugi tender']));
        $this->tenders->create($this->otherCompany, $this->tenderData(['title' => 'Tuđi tender']));

        $ids = array_column($this->tenders->findByCompany($this->owner), 'id');

        self::assertSame([$second, $first], $ids);
    }

    public function testOwnerCanUpdate(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        $updated = $this->tenders->update($id, $this->owner, $this->tenderData(['title' => 'Novi naslov', 'category_id' => '2']));

        self::assertTrue($updated);
        $tender = $this->tenders->findById($id);
        self::assertSame('Novi naslov', $tender['title']);
        self::assertSame('IT i softver', $tender['category_name']);
    }

    public function testUpdateWithoutChangesStillReportsSuccess(): void
    {
        // Relies on MYSQL_ATTR_FOUND_ROWS; without it MySQL reports 0 affected rows here.
        $id = $this->tenders->create($this->owner, $this->tenderData());

        self::assertTrue($this->tenders->update($id, $this->owner, $this->tenderData()));
    }

    public function testOtherCompanyCannotUpdate(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        $updated = $this->tenders->update($id, $this->otherCompany, $this->tenderData(['title' => 'Hakovano']));

        self::assertFalse($updated);
        self::assertSame('Izgradnja parkinga', $this->tenders->findById($id)['title']);
    }

    public function testOwnerCanCloseOnlyOnce(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        self::assertTrue($this->tenders->close($id, $this->owner));
        self::assertSame('closed', $this->tenders->findById($id)['status']);
        self::assertFalse($this->tenders->close($id, $this->owner));
    }

    public function testOtherCompanyCannotClose(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        self::assertFalse($this->tenders->close($id, $this->otherCompany));
        self::assertSame('open', $this->tenders->findById($id)['status']);
    }

    public function testOwnerCanDelete(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        self::assertTrue($this->tenders->delete($id, $this->owner));
        self::assertNull($this->tenders->findById($id));
    }

    public function testOtherCompanyCannotDelete(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        self::assertFalse($this->tenders->delete($id, $this->otherCompany));
        self::assertNotNull($this->tenders->findById($id));
    }

    public function testDeletingCompanyDeletesItsTenders(): void
    {
        $id = $this->tenders->create($this->owner, $this->tenderData());

        $this->db->prepare('DELETE FROM companies WHERE id = ?')->execute([$this->owner]);

        self::assertNull($this->tenders->findById($id)); // ON DELETE CASCADE
    }
}
