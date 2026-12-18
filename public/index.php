<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});

// Réaffiche la page avec un message (succès ou erreur).
function afficherPage(?string $message, string $type, array $saisie = [], string $dateJour = '2026-03-02'): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = (string) ($donnees['menu'] ?? '');
    $couverts = trim((string) ($donnees['couverts'] ?? ''));
    $debut = trim((string) ($donnees['date_debut'] ?? ''));
    $fin = trim((string) ($donnees['date_fin'] ?? ''));
    $jour = trim((string) ($donnees['date_jour'] ?? ''));

    $saisie = ['client' => $client, 'menu' => $menu, 'couverts' => $couverts, 'date_debut' => $debut, 'date_fin' => $fin];

    // Contrôles dans l'ordre R1, R2, R3, R4 : le premier refus s'affiche seul
    $erreur = Validation::verifierSaisies($pdo, $client, $menu, $couverts)
        ?? Validation::verifierDates($debut, $fin, $jour)
        ?? Disponibilite::verifierDelai($jour, $debut)
        ?? Disponibilite::verifierDisponibilite($pdo, $debut, $fin, (int) $couverts);

    if ($erreur !== null) {
        afficherPage($erreur, 'erreur', $saisie, $jour);
        return;
    }

    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $menu]);
    $montant = Tarif::calculer(
        (int) $stmt->fetchColumn(),
        (int) $couverts,
        Disponibilite::ecartJours($debut, $fin) + 1,
        Disponibilite::ecartJours($jour, $debut)
    );
    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client' => $client, ':menu' => $menu, ':couverts' => (int) $couverts,
        ':debut' => $debut, ':fin' => $fin, ':montant' => $montant, ':jour' => $jour,
    ]);

    afficherPage(
        'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée : ' . number_format($montant, 0, '', ' ') . ' Ar.',
        'succes',
        [],
        $jour
    );
});
Flight::route('POST /annuler/@id', function (string $id) {
    $jour = trim((string) (Flight::request()->data->getData()['date_jour'] ?? ''));
    [$ok, $message] = Annulation::annuler(Database::connexion(), $id, $jour);
    afficherPage($message, $ok ? 'succes' : 'erreur', [], $jour);
});

Flight::start();