<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use PDO;

/** Accès aux données des événements : le seul endroit où l'on écrit du SQL pour cette entité. */
final class EventRepository
{
    private const SELECT = 'SELECT e.*, c.nom AS categorie,
                                   (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS inscrits
                            FROM events e JOIN categories c ON c.id = e.categorie_id';

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    public function compterPubliesAVenir(?int $categorieId = null): int
    {
        $sql = "SELECT COUNT(*) FROM events e WHERE e.statut = 'publie' AND e.date_fin >= CURRENT_TIMESTAMP";
        $params = [];
        if ($categorieId !== null && $categorieId > 0) {
            $sql .= ' AND e.categorie_id = :categorie_id';
            $params['categorie_id'] = $categorieId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return list<Event> */
    public function publiesAVenir(?int $categorieId, int $limite, int $decalage): array
    {
        $sql = self::SELECT . " WHERE e.statut = 'publie' AND e.date_fin >= CURRENT_TIMESTAMP";
        if ($categorieId !== null && $categorieId > 0) {
            $sql .= ' AND e.categorie_id = :categorie_id';
        }
        $sql .= ' ORDER BY e.date_debut ASC LIMIT :limite OFFSET :decalage';

        $stmt = $this->pdo->prepare($sql);
        if ($categorieId !== null && $categorieId > 0) {
            $stmt->bindValue(':categorie_id', $categorieId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(Event::depuisLigne(...), $stmt->fetchAll());
    }

    public function parId(int $id): ?Event
    {
        $stmt = $this->pdo->prepare(self::SELECT . " WHERE e.id = :id AND e.statut = 'publie'");
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne === false ? null : Event::depuisLigne($ligne);
    }
}
