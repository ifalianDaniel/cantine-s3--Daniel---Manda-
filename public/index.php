<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function chargerAccueil(PDO $pdo, ?string $message = null, string $type = 'succes', array $form = []): void
{
    $menus = $pdo->query('SELECT code, libelle, prix_couvert FROM menus ORDER BY code')->fetchAll();
    $reservations = $pdo->query('SELECT * FROM reservations ORDER BY id DESC')->fetchAll();

    $defaults = [
        'date_jour' => '2026-03-02',
        'client' => '',
        'menu' => 'classique',
        'couverts' => '20',
        'date_debut' => '2026-04-10',
        'date_fin' => '2026-04-10',
    ];

    Flight::render('accueil', [
        'menus' => $menus,
        'reservations' => $reservations,
        'message' => $message,
        'type' => $type,
        'form' => array_merge($defaults, $form),
    ]);
}

function parserDateIso(string $date): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return null;
    }

    [$year, $month, $day] = array_map('intval', explode('-', $date));
    if (!checkdate($month, $day, $year)) {
        return null;
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $dt instanceof DateTimeImmutable ? $dt : null;
}

function validerR1EtR2(PDO $pdo, string $clientTrim, string $couvertsRaw, string $menu, string $dateDebutRaw, string $dateFinRaw): ?string
{
    $longueurNom = function_exists('mb_strlen') ? mb_strlen($clientTrim, 'UTF-8') : strlen($clientTrim);
    if ($longueurNom < 1 || $longueurNom > 40) {
        return 'R1 : le nom du client doit contenir entre 1 et 40 caractères.';
    }

    if (!preg_match('/^\d+$/', $couvertsRaw)) {
        return 'R1 : le nombre de couverts doit être un entier entre 1 et 50.';
    }
    $couverts = (int) $couvertsRaw;
    if ($couverts < 1 || $couverts > 50) {
        return 'R1 : le nombre de couverts doit être un entier entre 1 et 50.';
    }

    $stmtMenu = $pdo->prepare('SELECT 1 FROM menus WHERE code = :code LIMIT 1');
    $stmtMenu->execute([':code' => $menu]);
    if ($stmtMenu->fetchColumn() === false) {
        return 'R1 : menu inconnu.';
    }

    $dtDebut = parserDateIso($dateDebutRaw);
    $dtFin = parserDateIso($dateFinRaw);
    if ($dtDebut === null || $dtFin === null) {
        return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
    }

    if ($dtFin < $dtDebut) {
        return 'R2 : la date de fin ne peut pas être antérieure à la date de début.';
    }

    $dureeJours = (int) $dtDebut->diff($dtFin)->days + 1;
    if ($dureeJours > 5) {
        return 'R2 : la durée de réservation ne peut pas dépasser 5 jours.';
    }

    return null;
}

Flight::route('GET /', function () {
    $pdo = Database::getConnection();
    chargerAccueil($pdo);
});

Flight::route('POST /reserver', function () {
    $pdo = Database::getConnection();

    $form = [
        'date_jour' => trim((string) (Flight::request()->data->date_jour ?? '2026-03-02')),
        'client' => (string) (Flight::request()->data->client ?? ''),
        'menu' => trim((string) (Flight::request()->data->menu ?? '')),
        'couverts' => trim((string) (Flight::request()->data->couverts ?? '')),
        'date_debut' => trim((string) (Flight::request()->data->date_debut ?? '')),
        'date_fin' => trim((string) (Flight::request()->data->date_fin ?? '')),
    ];

    $client = trim($form['client']);
    $erreur = validerR1EtR2($pdo, $client, $form['couverts'], $form['menu'], $form['date_debut'], $form['date_fin']);
    if ($erreur !== null) {
        chargerAccueil($pdo, $erreur, 'erreur', $form);
        return;
    }

    $couverts = (int) $form['couverts'];
    $montant = 0;

    $stmt = $pdo->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)'
    );
    $stmt->execute([
        ':client' => $client,
        ':menu' => $form['menu'],
        ':couverts' => $couverts,
        ':date_debut' => $form['date_debut'],
        ':date_fin' => $form['date_fin'],
        ':montant' => $montant,
        ':statut' => 'confirmee',
        ':date_reservation' => $form['date_jour'] !== '' ? $form['date_jour'] : '2026-03-02',
    ]);

    chargerAccueil(
        $pdo,
        'Réservation enregistrée (montant provisoire : 0 Ar).',
        'succes',
        $form
    );
});

Flight::start();
