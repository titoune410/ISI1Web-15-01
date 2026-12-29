<?php
declare(strict_types=1);

namespace App\Model;

/** Entité : une catégorie d'événement. */
final readonly class Category
{
    public function __construct(
        public int $id,
        public string $nom,
    ) {
    }

    /** @param array<string, mixed> $l */
    public static function depuisLigne(array $l): self
    {
        return new self((int) $l['id'], (string) $l['nom']);
    }
}
