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

function couvertsDejaReservesJour(PDO $pdo, string $dateIso): int
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0)
         FROM reservations
         WHERE statut = 'confirmee'
           AND date_debut <= :date_jour
           AND date_fin >= :date_jour"
    );
    $stmt->execute([':date_jour' => $dateIso]);
    return (int) $stmt->fetchColumn();
}

function validerR3EtR4(PDO $pdo, string $dateJourRaw, string $dateDebutRaw, string $dateFinRaw, int $couverts): ?string
{
    $dtJour = parserDateIso($dateJourRaw) ?? new DateTimeImmutable('2026-03-02');
    $dtDebut = parserDateIso($dateDebutRaw);
    $dtFin = parserDateIso($dateFinRaw);

    if ($dtDebut === null || $dtFin === null) {
        return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
    }

    $limiteMin = $dtJour->modify('+2 days');
    if ($dtDebut < $limiteMin) {
        return 'R3 : le premier jour doit être au moins 2 jours après la date du jour.';
    }

    $courant = $dtDebut;
    while ($courant <= $dtFin) {
        $jourIso = $courant->format('Y-m-d');
        $dejaReserves = couvertsDejaReservesJour($pdo, $jourIso);
        if ($dejaReserves + $couverts > 120) {
            return "R4 : capacité dépassée le {$jourIso} ({$dejaReserves} déjà réservés).";
        }
        $courant = $courant->modify('+1 day');
    }

    return null;
}

function calculerMontant(PDO $pdo, string $menu, int $couverts, string $dateJourRaw, string $dateDebutRaw, string $dateFinRaw): int
{
    $stmt = $pdo->prepare('SELECT prix_couvert FROM menus WHERE code = :code LIMIT 1');
    $stmt->execute([':code' => $menu]);
    $prixCouvert = (int) $stmt->fetchColumn();

    $dtJour = parserDateIso($dateJourRaw) ?? new DateTimeImmutable('2026-03-02');
    $dtDebut = parserDateIso($dateDebutRaw) ?? $dtJour;
    $dtFin = parserDateIso($dateFinRaw) ?? $dtDebut;

    $nbJours = (int) $dtDebut->diff($dtFin)->days + 1;
    $repas = $couverts * $nbJours;

    // R5 : prix de base + majoration express (écart 2 à 4 jours)
    $montant = $repas * $prixCouvert;
    $diff = $dtJour->diff($dtDebut);
    $ecart = $diff->invert === 1 ? - (int) $diff->days : (int) $diff->days;
    if ($ecart >= 2 && $ecart <= 4) {
        $montant += intdiv($montant * 10, 100);
    }

    // R6 : remise grand groupe (repas >= 100)
    if ($repas >= 100) {
        $montant -= intdiv($montant * 10, 100);
    }

    // R7 : arrondi à la centaine d'Ariary supérieure
    if ($montant > 0) {
        $montant = intdiv($montant + 99, 100) * 100;
    }

    return $montant;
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
    $dateJour = $form['date_jour'] !== '' ? $form['date_jour'] : '2026-03-02';

    $erreur = validerR3EtR4($pdo, $dateJour, $form['date_debut'], $form['date_fin'], $couverts);
    if ($erreur !== null) {
        chargerAccueil($pdo, $erreur, 'erreur', $form);
        return;
    }

    $montant = calculerMontant($pdo, $form['menu'], $couverts, $dateJour, $form['date_debut'], $form['date_fin']);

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
        ':date_reservation' => $dateJour,
    ]);

    chargerAccueil(
        $pdo,
        'Réservation enregistrée — montant : ' . number_format($montant, 0, '', ' ') . ' Ar.',
        'succes',
        $form
    );
});

Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::getConnection();

    $dateJourRaw = trim((string) (Flight::request()->data->date_jour ?? '2026-03-02'));
    $form = ['date_jour' => $dateJourRaw !== '' ? $dateJourRaw : '2026-03-02'];

    if (!preg_match('/^\d+$/', $id)) {
        chargerAccueil($pdo, 'R8 : numéro de réservation inconnu.', 'erreur', $form);
        return;
    }

    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $id]);
    $resa = $stmt->fetch();

    if (!$resa) {
        chargerAccueil($pdo, 'R8 : réservation introuvable.', 'erreur', $form);
        return;
    }

    if (($resa['statut'] ?? '') === 'annulee') {
        chargerAccueil($pdo, 'R8 : cette réservation est déjà annulée.', 'erreur', $form);
        return;
    }

    $dtJour = parserDateIso($form['date_jour']) ?? new DateTimeImmutable('2026-03-02');
    $dtDebut = parserDateIso((string) $resa['date_debut']);
    if ($dtDebut === null) {
        chargerAccueil($pdo, 'R8 : date de réservation invalide.', 'erreur', $form);
        return;
    }

    $diff = $dtJour->diff($dtDebut);
    $ecart = $diff->invert === 1 ? - (int) $diff->days : (int) $diff->days;

    if ($ecart < 0) {
        chargerAccueil($pdo, 'R8 : annulation refusée, la réservation a déjà commencé.', 'erreur', $form);
        return;
    }

    if ($ecart >= 7) {
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $pourcentage = 50;
    } else {
        $pourcentage = 0;
    }

    $montant = (int) $resa['montant'];
    $remboursement = intdiv($montant * $pourcentage, 100);

    $upd = $pdo->prepare(
        "UPDATE reservations
         SET statut = 'annulee', date_annulation = :date_annulation, remboursement = :remboursement
         WHERE id = :id"
    );
    $upd->execute([
        ':date_annulation' => $form['date_jour'],
        ':remboursement' => $remboursement,
        ':id' => (int) $id,
    ]);

    chargerAccueil(
        $pdo,
        'Réservation #' . (int) $id . ' annulée — remboursement : ' . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pourcentage . ' %).',
        'succes',
        $form
    );
});

Flight::start();
