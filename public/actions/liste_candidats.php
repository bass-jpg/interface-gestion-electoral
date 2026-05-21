<?php
// public/actions/liste_candidats.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

try {
    $stmt = $pdo->query("SELECT id, prenom, nom, age, nationalite, chemin_fichier_parrainage, statut_candidature, motif_rejet FROM candidats ORDER BY id DESC");
    $candidats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'candidats' => $candidats
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => "Erreur de chargement : " . $e->getMessage()
    ]);
}