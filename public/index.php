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
