<?php
session_start();

if (!isset($_SESSION['utilisateur_id'])) {
    header('Location: /login.php');
    exit;
}

if ($_SESSION['role'] !== 'membre') {
    http_response_code(403);
    exit('Accès refusé.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

// TODO : Refuser la suppression si le jeton CSRF est absent ou différent de celui de la session.

$atelierId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$animateurId = $_SESSION['utilisateur_id'];

if (!$atelierId || $atelierId < 1) {
    $_SESSION['erreur'] = 'Identifiant invalide.';
} else {
    require_once __DIR__ . '/../config/db.php';

    // Supprimer uniquement un atelier du membre connecté.
    $stmt = $pdo->prepare("DELETE FROM ateliers WHERE id = ? AND animateur_id = ?");
    $stmt->execute([$atelierId, $animateurId]);

    if ($stmt->rowCount() === 1) {
        $_SESSION['succes'] = 'Votre atelier a été supprimé.';
    } else {
        $_SESSION['erreur'] = 'Atelier introuvable ou déjà supprimé.';
    }
}

header('Location: /dashboard.php');
exit;
