<?php

$hote = getenv('DB_HOST');
$port = getenv('DB_PORT');
$base = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');

$dsn = "mysql:host=$hote;port=$port;dbname=$base;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $erreur) {
    http_response_code(500);
    exit('Connexion à la base de données impossible.');
}
