<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_NAME', 'cour_supreme_election');
define('DB_USER', 'root'); // À modifier selon votre configuration locale (ex: 'root' sur XAMPP)
define('DB_PASS', '');     // À modifier selon votre configuration locale (vide par défaut sur XAMPP)

try {
    // Configuration de la connexion PDO avec support du charset utf8mb4
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,             // Active le lancer d'exceptions en cas d'erreur SQL
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retourne les résultats sous forme de tableaux associatifs
            PDO::ATTR_EMULATE_PREPARES => false,                    // Désactive l'émulation pour utiliser les vraies requêtes préparées (sécurité)
        ]
    );
} catch (PDOException $e) {
    // En production, il faudra loguer l'erreur discrètement. En développement, on l'affiche pour déboguer.
    die("Erreur de connexion à la base de données de la Cour Suprême : " . $e->getMessage());
}