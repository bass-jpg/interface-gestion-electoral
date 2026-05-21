<?php
// public/actions/arbitrer_candidat.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Requête invalide.']);
    exit;
}

$candidat_id = intval($_POST['id']);

try {
    $stmt = $pdo->prepare("SELECT *, TIMESTAMPDIFF(YEAR, date_naissance, CURDATE()) AS age FROM candidats WHERE id = ?");
    $stmt->execute([$candidat_id]);
    $candidat = $stmt->fetch();

    if (!$candidat) {
        echo json_encode(['success' => false, 'message' => 'Candidat introuvable.']);
        exit;
    }

    if ($candidat['age'] < 35) {
        rejeterCandidat($pdo, $candidat_id, "Le candidat est âgé de " . $candidat['age'] . " ans (Minimum requis : plus de 35 ans).");
        exit;
    }

    $nationalite = mb_strtolower(trim($candidat['nationalite']), 'UTF-8');
    if ($nationalite !== 'sénégalaise' && $nationalite !== 'senegalaise') {
        rejeterCandidat($pdo, $candidat_id, "Nationalité renseignée : '" . $candidat['nationalite'] . "'. Le candidat doit être de nationalité sénégalaise.");
        exit;
    }

    $totalElecteurs = intval($pdo->query("SELECT COUNT(*) FROM electeurs_fichier_global")->fetchColumn());
    if ($totalElecteurs === 0) {
        $totalElecteurs = 7000000; 
    }

    $seuilMin = ceil($totalElecteurs * 0.008); 
    $seuilMax = floor($totalElecteurs * 0.01);  

    // Reconstitution du chemin absolu sur le serveur
    $cheminFichier = __DIR__ . '/../../' . $candidat['chemin_fichier_parrainage'];

    if (!file_exists($cheminFichier)) {
        echo json_encode(['success' => false, 'message' => 'Fichier de parrainage physique introuvable sur le serveur local.']);
        exit;
    }

    $parrainsValides = 0;
    $ninsTraites = []; 

    if (($handle = fopen($cheminFichier, "r")) !== FALSE) {
        // Détection automatique du séparateur CSV (, ou ;)
        $delimiter = ",";
        $firstLine = fgets($handle);
        if (strpos($firstLine, ';') !== false) {
            $delimiter = ";";
        }
        rewind($handle);

        fgetcsv($handle, 1000, $delimiter); 

        while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
            if (!isset($data[5])) continue;
            
            $ninParrain = trim($data[5]);
            if (in_array($ninParrain, $ninsTraites)) {
                continue; 
            }
            $ninsTraites[] = $ninParrain;

            $stmtCheckParrain = $pdo->prepare("SELECT COUNT(*) FROM electeurs_fichier_global WHERE nin = ?");
            $stmtCheckParrain->execute([$ninParrain]);
            if ($stmtCheckParrain->fetchColumn() > 0) {
                $parrainsValides++;
            }
        }
        fclose($handle);
    }

    if ($parrainsValides < $seuilMin) {
        rejeterCandidat($pdo, $candidat_id, "Nombre de parrains valides insuffisant : $parrainsValides (Minimum requis : $seuilMin sur un bassin de $totalElecteurs électeurs).");
    } elseif ($parrainsValides > $seuilMax) {
        rejeterCandidat($pdo, $candidat_id, "Nombre de parrains valides excédentaire : $parrainsValides (Maximum autorisé : $seuilMax).");
    } else {
        validerCandidat($pdo, $candidat_id, $parrainsValides, $seuilMin, $seuilMax);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur d\'arbitrage : ' . $e->getMessage()]);
}

function rejeterCandidat($pdo, $id, $motif) {
    $stmt = $pdo->prepare("UPDATE candidats SET statut_candidature = 'Rejetée', motif_rejet = ? WHERE id = ?");
    $stmt->execute([$motif, $id]);
    echo json_encode(['success' => true, 'status' => 'Rejetée', 'message' => 'Candidature arbitrée : REJETÉE. ' . $motif]);
}

function validerCandidat($pdo, $id, $parrainsValides, $seuilMin, $seuilMax) {
    $stmt = $pdo->prepare("UPDATE candidats SET statut_candidature = 'Acceptée', motif_rejet = NULL WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true, 'status' => 'Acceptée', 'message' => "Candidature arbitrée : VALIDÉE ET ACCEPTÉE. Le candidat récolte $parrainsValides parrains conformes (Seuils requis : $seuilMin - $seuilMax)."]);
}