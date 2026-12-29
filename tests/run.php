<?php
declare(strict_types=1);
// Tests Jalon 1 (SQLite en mémoire) : php tests/run.php
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\{Application, Config, Database, Request, Session};

Config::set('db.driver', 'sqlite');
Config::set('db.path', ':memory:');
Config::set('log.db', false);
Database::reset();
Session::demarrer();

$pdo = Database::getInstance()->pdo();
$pdo->exec(<<<'SQL'
CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL UNIQUE);
CREATE TABLE events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL REFERENCES categories(id),
    titre TEXT NOT NULL,
    description TEXT NOT NULL,
    lieu TEXT NOT NULL,
    date_debut TEXT NOT NULL,
    date_fin TEXT NOT NULL,
    capacite INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'brouillon',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE registrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
SQL);

foreach (['Conférence', 'Atelier', 'Projet', 'Vie étudiante'] as $cat) {
    $pdo->prepare('INSERT INTO categories (nom) VALUES (?)')->execute([$cat]);
}

$stmt = $pdo->prepare('INSERT INTO events (categorie_id, titre, description, lieu, date_debut, date_fin, capacite, statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
// 1 événement passé
$stmt->execute([1, "L'IA générative", 'Passé', 'Amphi A', (new DateTimeImmutable('-5 days'))->format('Y-m-d 17:00:00'), (new DateTimeImmutable('-5 days'))->format('Y-m-d 19:00:00'), 100, 'publie']);
// 7 événements à venir publiés (pagination 6 + 1)
for ($i = 1; $i <= 7; $i++) {
    $d = (new DateTimeImmutable("+$i days"))->format('Y-m-d 14:00:00');
    $f = (new DateTimeImmutable("+$i days"))->format('Y-m-d 17:00:00');
    $stmt->execute([$i % 2 === 0 ? 2 : 1, "Événement $i", "Desc $i", "Salle $i", $d, $f, $i === 7 ? 2 : 50, 'publie']);
}
// Brouillon et annulé
$stmt->execute([1, 'Brouillon', 'Desc', 'Amphi B', (new DateTimeImmutable('+10 days'))->format('Y-m-d 10:00:00'), (new DateTimeImmutable('+10 days'))->format('Y-m-d 12:00:00'), 30, 'brouillon']);
$stmt->execute([2, 'Annulé', 'Desc', 'Salle 9', (new DateTimeImmutable('+11 days'))->format('Y-m-d 10:00:00'), (new DateTimeImmutable('+11 days'))->format('Y-m-d 12:00:00'), 30, 'annule']);
// 2 inscrits sur événement 8 (complet)
$pdo->exec('INSERT INTO registrations (user_id, event_id) VALUES (1, 8), (2, 8)');

$ok = 0; $ko = 0;
function verifier(string $nom, bool $c, string $detail = ''): void
{
    global $ok, $ko;
    $c ? $ok++ : $ko++;
    echo ($c ? 'OK  ' : 'KO  ') . $nom . ($c ? '' : "  -> $detail") . "\n";
}
function appel(string $chemin, array $query = []): App\Core\Response
{
    return (new Application(new Request('GET', $chemin, '', $query)))->traiter();
}

$r1 = appel('/');
verifier('GET / -> 200', $r1->statut() === 200);
verifier('Pagination page 1 -> 6 cartes', substr_count($r1->corps(), 'class="card h-100"') === 6);
verifier('Passé/brouillon/annulé absents', !str_contains($r1->corps(), 'générative') && !str_contains($r1->corps(), 'Brouillon') && !str_contains($r1->corps(), 'Annulé'));
verifier('Pagination page 2 -> 1 carte', substr_count(appel('/', ['page' => '2'])->corps(), 'class="card h-100"') === 1);
verifier('Page hors limites -> 200 sans erreur', appel('/', ['page' => '999'])->statut() === 200);
verifier('Filtre catégorie 2 -> 3 cartes', substr_count(appel('/', ['categorie' => '2'])->corps(), 'class="card h-100"') === 3);
verifier('Catégorie inexistante -> message vide', str_contains(appel('/', ['categorie' => '999'])->corps(), 'Aucun événement'));
verifier('Détail complet -> badge Complet', str_contains(appel('/evenements/8')->corps(), 'Complet'));
verifier('Détail brouillon -> 404', appel('/evenements/9')->statut() === 404);
verifier('Détail annulé -> 404', appel('/evenements/10')->statut() === 404);

echo "\n$ok OK, $ko KO\n";
exit($ko === 0 ? 0 : 1);
