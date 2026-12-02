<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * All SQL for the companies table. Like a DAO/Repository in Java or C#:
 * controllers never write SQL, they call these methods.
 *
 * Every query uses placeholders (:email) with prepared statements,
 * so user input is sent as data and can never change the SQL itself.
 */
final class CompanyRepository
{
    /** Public columns: never select password_hash unless it is really needed. */
    private const PUBLIC_COLUMNS = 'id, name, email, city, industry, description, website, created_at';

    // The PDO connection is passed in (dependency injection), so tests can use a test database.
    public function __construct(private readonly PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::PUBLIC_COLUMNS . ' FROM companies WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Includes password_hash, because it is used for login.
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::PUBLIC_COLUMNS . ', password_hash FROM companies WHERE email = :email');
        $stmt->execute(['email' => $email]);

        return $stmt->fetch() ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM companies WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array{name: string, email: string, password_hash: string, city: string,
     *              industry?: string, description?: string, website?: string} $data
     * @return int id of the new company
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO companies (name, email, password_hash, city, industry, description, website)
             VALUES (:name, :email, :password_hash, :city, :industry, :description, :website)'
        );

        $stmt->execute([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password_hash' => $data['password_hash'],
            'city'          => $data['city'],
            // Empty optional fields are stored as NULL, not as ''.
            'industry'      => self::nullIfEmpty($data['industry'] ?? null),
            'description'   => self::nullIfEmpty($data['description'] ?? null),
            'website'       => self::nullIfEmpty($data['website'] ?? null),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** Used when PHP's default hashing algorithm gets stronger (password_needs_rehash). */
    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE companies SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $hash, 'id' => $id]);
    }

    private static function nullIfEmpty(?string $value): ?string
    {
        return $value === null || $value === '' ? null : $value;
    }
}
