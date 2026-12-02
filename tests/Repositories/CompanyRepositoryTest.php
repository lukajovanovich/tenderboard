<?php

declare(strict_types=1);

namespace Tests\Repositories;

use App\Repositories\CompanyRepository;
use PDOException;
use Tests\DatabaseTestCase;

final class CompanyRepositoryTest extends DatabaseTestCase
{
    private CompanyRepository $companies;

    protected function setUp(): void
    {
        parent::setUp();
        $this->companies = new CompanyRepository($this->db);
    }

    private function createCompany(array $overrides = []): int
    {
        return $this->companies->create([
            'name'          => 'Gradnja doo',
            'email'         => 'office@gradnja.rs',
            'password_hash' => password_hash('tajna1234', PASSWORD_DEFAULT),
            'city'          => 'Novi Sad',
            ...$overrides,
        ]);
    }

    public function testCreateReturnsIdAndFindByIdReturnsCompany(): void
    {
        $id = $this->createCompany(['industry' => 'Građevina']);

        $company = $this->companies->findById($id);

        self::assertSame($id, $company['id']);
        self::assertSame('Gradnja doo', $company['name']);
        self::assertSame('Novi Sad', $company['city']);
        self::assertSame('Građevina', $company['industry']);
    }

    public function testFindByIdNeverReturnsPasswordHash(): void
    {
        $company = $this->companies->findById($this->createCompany());

        self::assertArrayNotHasKey('password_hash', $company);
    }

    public function testFindByEmailReturnsPasswordHashForLogin(): void
    {
        $this->createCompany();

        $company = $this->companies->findByEmail('office@gradnja.rs');

        self::assertTrue(password_verify('tajna1234', $company['password_hash']));
    }

    public function testFindReturnsNullWhenMissing(): void
    {
        self::assertNull($this->companies->findById(999999));
        self::assertNull($this->companies->findByEmail('nema@nikog.rs'));
    }

    public function testEmptyOptionalFieldsAreStoredAsNull(): void
    {
        $company = $this->companies->findById($this->createCompany(['website' => '', 'description' => '']));

        self::assertNull($company['website']);
        self::assertNull($company['description']);
        self::assertNull($company['industry']);
    }

    public function testEmailExists(): void
    {
        $this->createCompany();

        self::assertTrue($this->companies->emailExists('office@gradnja.rs'));
        self::assertFalse($this->companies->emailExists('drugi@gradnja.rs'));
    }

    public function testDatabaseRejectsDuplicateEmail(): void
    {
        $this->createCompany();

        $this->expectException(PDOException::class);
        $this->createCompany(['name' => 'Druga firma']);
    }

    public function testUpdatePasswordHash(): void
    {
        $id = $this->createCompany();

        $this->companies->updatePasswordHash($id, password_hash('nova-lozinka', PASSWORD_DEFAULT));

        $company = $this->companies->findByEmail('office@gradnja.rs');
        self::assertTrue(password_verify('nova-lozinka', $company['password_hash']));
    }

    public function testSqlInjectionAttemptIsTreatedAsPlainText(): void
    {
        $this->createCompany();

        // If the query were built by string concatenation, this would match every row.
        self::assertNull($this->companies->findByEmail("' OR '1'='1"));
        self::assertFalse($this->companies->emailExists("x' OR 1=1 -- "));
    }
}
