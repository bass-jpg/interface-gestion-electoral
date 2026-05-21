<?php
// public/actions/recuperer_stats.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php'; // Correction du chemin relatif d'inclusion

try {
    $totalFichierGlobal = intval($pdo->query("SELECT COUNT(*) FROM electeurs_fichier_global")->fetchColumn());
    if ($totalFichierGlobal === 0) {
        $totalFichierGlobal = 7000000; 
    }

    $statsStatut = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut_candidature = 'Acceptée' THEN 1 ELSE 0 END) as acceptes,
            SUM(CASE WHEN statut_candidature = 'Rejetée' THEN 1 ELSE 0 END) as rejetes,
            SUM(CASE WHEN statut_candidature = 'En attente' THEN 1 ELSE 0 END) as en_attente
        FROM candidats
    ")->fetch();

    $sqlMotifs = "SELECT motif_rejet, COUNT(*) as occurrence 
                  FROM candidats 
                  WHERE statut_candidature = 'Rejetée' 
                  GROUP BY motif_rejet 
                  ORDER BY occurrence DESC 
                  LIMIT 5";
    $motifs = $pdo->query($sqlMotifs)->fetchAll();

    echo json_encode([
        'success' => true,
        'global' => [
            'total_fichier_electoral' => $totalFichierGlobal,
            'total_candidats' => intval($statsStatut['total']),
            'candidats_acceptes' => intval($statsStatut['acceptes']),
            'candidats_rejetes' => intval($statsStatut['rejetes']),
            'candidats_en_attente' => intval($statsStatut['en_attente'])
        ],
        'motifs_rejet' => $motifs
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de calcul statistique : ' . $e->getMessage()]);
}