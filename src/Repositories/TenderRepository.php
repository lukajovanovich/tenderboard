<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * All SQL for the tenders table.
 *
 * update/delete/close take the company id and put it in the WHERE clause.
 * The controller already checks ownership, so this is a second line of defense
 * (defense in depth): even a buggy controller cannot change another company's tender.
 */
final class TenderRepository
{
    /** Tender columns plus the company and category names, joined once. */
    private const SELECT_WITH_RELATIONS = '
        SELECT t.id, t.company_id, t.category_id, t.title, t.description, t.city,
               t.budget, t.deadline, t.status, t.created_at, t.updated_at,
               c.name AS company_name, c.city AS company_city, c.website AS company_website,
               cat.name AS category_name, cat.slug AS category_slug
        FROM tenders t
        JOIN companies c    ON c.id = t.company_id
        JOIN categories cat ON cat.id = t.category_id';

    public function __construct(private readonly PDO $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_RELATIONS . ' WHERE t.id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * All tenders of one company, newest first (for the dashboard).
     *
     * @return list<array<string, mixed>>
     */
    public function findByCompany(int $companyId): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_WITH_RELATIONS . ' WHERE t.company_id = :company_id ORDER BY t.created_at DESC, t.id DESC'
        );
        $stmt->execute(['company_id' => $companyId]);

        return $stmt->fetchAll();
    }

    /**
     * @param array{category_id: int|string, title: string, description: string,
     *              city: string, budget?: string|null, deadline: string} $data
     * @return int id of the new tender
     */
    public function create(int $companyId, array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tenders (company_id, category_id, title, description, city, budget, deadline)
             VALUES (:company_id, :category_id, :title, :description, :city, :budget, :deadline)'
        );
        $stmt->execute(['company_id' => $companyId, ...self::params($data)]);

        return (int) $this->db->lastInsertId();
    }

    /** @return bool false if the tender does not exist or belongs to another company */
    public function update(int $id, int $companyId, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tenders
             SET category_id = :category_id, title = :title, description = :description,
                 city = :city, budget = :budget, deadline = :deadline
             WHERE id = :id AND company_id = :company_id'
        );
        $stmt->execute(['id' => $id, 'company_id' => $companyId, ...self::params($data)]);

        // Database sets MYSQL_ATTR_FOUND_ROWS, so this counts matched rows,
        // not only rows whose values actually changed.
        return $stmt->rowCount() === 1;
    }

    /** @return bool false if the tender was already closed, missing, or not owned */
    public function close(int $id, int $companyId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE tenders SET status = 'closed' WHERE id = :id AND company_id = :company_id AND status = 'open'"
        );
        $stmt->execute(['id' => $id, 'company_id' => $companyId]);

        return $stmt->rowCount() === 1;
    }

    /** @return bool false if the tender is missing or not owned */
    public function delete(int $id, int $companyId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tenders WHERE id = :id AND company_id = :company_id');
        $stmt->execute(['id' => $id, 'company_id' => $companyId]);

        return $stmt->rowCount() === 1;
    }

    /** Maps validated form data to query parameters. */
    private static function params(array $data): array
    {
        $budget = $data['budget'] ?? null;

        return [
            'category_id' => (int) $data['category_id'],
            'title'       => $data['title'],
            'description' => $data['description'],
            'city'        => $data['city'],
            'budget'      => $budget === null || $budget === '' ? null : $budget,
            'deadline'    => $data['deadline'],
        ];
    }
}
