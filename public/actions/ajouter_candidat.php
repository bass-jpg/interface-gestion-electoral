<?php
// public/actions/ajouter_candidat.php
header('Content-Type: application/json; charset=utf-8');

// Utilisation du fichier de config centralisé (Recule de deux crans : sort d'actions/ puis de public/)
require_once __DIR__ . '/../../config/database.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prenom = $_POST['prenom'] ?? '';
    $nom = $_POST['nom'] ?? '';
    $nin = trim($_POST['nin'] ?? '');
    $date_naissance = $_POST['date_naissance'] ?? '';
    $nationalite = $_POST['nationalite'] ?? '';

    // Vérification de l'âge (Minimum requis : 35 ans)
    $age = date_diff(date_create($date_naissance), date_create('today'))->y;
    if ($age < 35) {
        echo json_encode(['success' => true, 'message' => "Rejet immédiat : Le candidat n'a que $age ans (Minimum requis : 35 ans)."]);
        exit;
    }

    // Vérification de la nationalité
    if (strtolower(trim($nationalite)) !== 'senegalaise' && strtolower(trim($nationalite)) !== 'sénégalaise') {
        echo json_encode(['success' => true, 'message' => "Rejet immédiat : Le candidat n'est pas exclusivement de nationalité sénégalaise."]);
        exit;
    }

    if (!isset($_FILES['fichier_electoral']) || !isset($_FILES['fichier_parrainage'])) {
        echo json_encode(['success' => false, 'message' => "Veuillez fournir les deux fichiers CSV requis."]);
        exit;
    }

    $fileElectoral = $_FILES['fichier_electoral'];
    $fileParrainage = $_FILES['fichier_parrainage'];

    // Dossier de stockage à la racine du projet complet
    $uploadDir = __DIR__ . '/../../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $unique_suffix = time() . '_' . uniqid();
    $pathElectoral = $uploadDir . 'electoral_' . $unique_suffix . '.csv';
    $pathParrainage = $uploadDir . 'parrainage_' . $unique_suffix . '.csv';

    // Chemin relatif propre qui sera enregistré en BDD pour être réutilisé par l'arbitrage
    $bddPathParrainage = 'uploads/parrainage_' . $unique_suffix . '.csv';

    if (!move_uploaded_file($fileElectoral['tmp_name'], $pathElectoral) || !move_uploaded_file($fileParrainage['tmp_name'], $pathParrainage)) {
        echo json_encode(['success' => false, 'message' => "Erreur lors du téléversement des fichiers sur le serveur."]);
        exit;
    }

    // ANALYSE CSV
    $electeursNIN = [];
    $totalElecteurs = 0;

    if (($handleElectorat = fopen($pathElectoral, "r")) !== FALSE) {
        fgetcsv($handleElectorat, 1000, ","); // Passer l'en-tête
        while (($row = fgetcsv($handleElectorat, 1000, ",")) !== FALSE) {
            if (isset($row[5])) {
                $nin_ref = trim($row[5]);
                $electeursNIN[$nin_ref] = true;
                $totalElecteurs++;
            }
        }
        fclose($handleElectorat);
    }

    $seuilMin = ceil($totalElecteurs * 0.008); 
    $seuilMax = floor($totalElecteurs * 0.01);  

    $parrainsValides = 0;
    $doublonsInternes = [];
    $motifRejet = null;
    $statutCandidature = 'Acceptée';

    if (($handleParrainage = fopen($pathParrainage, "r")) !== FALSE) {
        fgetcsv($handleParrainage, 1000, ","); 
        while (($row = fgetcsv($handleParrainage, 1000, ",")) !== FALSE) {
            if (!isset($row[5])) continue;
            
            $ninParrain = trim($row[5]);
            if (isset($doublonsInternes[$ninParrain])) {
                continue; 
            }
            $doublonsInternes[$ninParrain] = true;

            if (isset($electeursNIN[$ninParrain])) {
                $parrainsValides++;
            }
        }
        fclose($handleParrainage);
    }

    if ($parrainsValides < $seuilMin) {
        $statutCandidature = 'Rejetée';
        $motifRejet = "Nombre de parrains valides insuffisant ($parrainsValides trouvés, minimum requis : $seuilMin sur un bassin de $totalElecteurs électeurs).";
    } elseif ($parrainsValides > $seuilMax) {
        $statutCandidature = 'Rejetée';
        $motifRejet = "Nombre de parrains supérieur au plafond légal ($parrainsValides trouvés, maximum autorisé : $seuilMax).";
    }

    try {
        $sql = "INSERT INTO candidats (prenom, nom, nin, age, date_naissance, lieu_naissance, nationalite, chemin_fichier_parrainage, statut_candidature, motif_rejet) 
                VALUES (:prenom, :nom, :nin, :age, :date_naissance, :lieu_naissance, :nationalite, :chemin, :statut, :motif)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':prenom'         => $prenom,
            ':nom'            => $nom,
            ':nin'            => $nin, 
            ':age'            => $age,
            ':date_naissance' => $date_naissance,
            ':lieu_naissance' => 'Dakar',
            ':nationalite'    => $nationalite,
            ':chemin'         => $bddPathParrainage,
            ':statut'         => $statutCandidature,
            ':motif'          => $motifRejet
        ]);

        echo json_encode([
            'success' => true,
            'message' => ($statutCandidature === 'Acceptée') 
                ? "Validation réussie ! Le candidat récolte $parrainsValides parrains conformes (Seuil requis : $seuilMin - $seuilMax). Dossier validé."
                : "Dossier Arbitré. Statut : REJETÉ. Motif : $motifRejet"
        ]);

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => "Erreur : Un candidat avec ce numéro de NIN ($nin) est déjà inscrit."]);
        } else {
            echo json_encode(['success' => false, 'message' => "Erreur d'écriture en BDD : " . $e->getMessage()]);
        }
    }
}