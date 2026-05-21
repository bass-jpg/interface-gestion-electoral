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

    // Initialisation automatique des tables si nécessaires
    $pdo->exec("CREATE TABLE IF NOT EXISTS candidats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prenom VARCHAR(255) NOT NULL,
        nom VARCHAR(255) NOT NULL,
        nin VARCHAR(50) UNIQUE NOT NULL,
        age INT NOT NULL,
        date_naissance DATE NOT NULL,
        lieu_naissance VARCHAR(255) DEFAULT 'Dakar',
        nationalite VARCHAR(255) NOT NULL,
        chemin_fichier_parrainage VARCHAR(255) NOT NULL,
        statut_candidature VARCHAR(50) DEFAULT 'En attente',
        motif_rejet TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS electeurs_fichier_global (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prenom VARCHAR(255),
        nom VARCHAR(255),
        date_naissance DATE,
        sexe VARCHAR(10),
        lieu_naissance VARCHAR(255),
        nin VARCHAR(50) UNIQUE NOT NULL,
        adresse TEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

} catch (PDOException $e) {
    // En production, il faudra loguer l'erreur discrètement. En développement, on l'affiche pour déboguer.
    die("Erreur de connexion à la base de données de la Cour Suprême : " . $e->getMessage());
}