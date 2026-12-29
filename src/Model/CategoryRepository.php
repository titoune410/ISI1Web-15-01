<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use PDO;

/** Accès aux données des catégories. */
final class CategoryRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /** @return list<Category> */
    public function toutes(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM categories ORDER BY nom');

        return array_map(Category::depuisLigne(...), $stmt->fetchAll());
    }
}
