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

    // Calcul de l'âge sans rejet immédiat (l'arbitrage s'en chargera)
    $age = 0;
    if (!empty($date_naissance)) {
        $age = date_diff(date_create($date_naissance), date_create('today'))->y;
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

    // IMPORTATION DU FICHIER ÉLECTORAL GLOBAL EN BDD
    try {
        if (($handleElectorat = fopen($pathElectoral, "r")) !== FALSE) {
            // Détection automatique du séparateur CSV (, ou ;)
            $delimiter = ",";
            $firstLine = fgets($handleElectorat);
            if (strpos($firstLine, ';') !== false) {
                $delimiter = ";";
            }
            rewind($handleElectorat);

            // Vider l'ancienne table des électeurs pour repartir de la nouvelle référence
            $pdo->exec("TRUNCATE TABLE electeurs_fichier_global");

            $pdo->beginTransaction();
            $sqlInsert = "INSERT INTO electeurs_fichier_global (prenom, nom, date_naissance, sexe, lieu_naissance, nin, adresse) 
                          VALUES (:prenom, :nom, :date_naissance, :sexe, :lieu_naissance, :nin, :adresse)
                          ON DUPLICATE KEY UPDATE nin=nin";
            $stmtInsert = $pdo->prepare($sqlInsert);

            fgetcsv($handleElectorat, 1000, $delimiter); // Passer l'en-tête
            while (($row = fgetcsv($handleElectorat, 1000, $delimiter)) !== FALSE) {
                if (!isset($row[5])) continue;

                $nin_ref = trim($row[5]);
                if (empty($nin_ref)) continue;

                $prenom_ref = trim($row[0] ?? '');
                $nom_ref = trim($row[1] ?? '');
                $sexe_ref = trim($row[3] ?? '');
                $lieu_ref = trim($row[4] ?? '');
                $adresse_ref = trim($row[6] ?? '');

                // Formatage de la date de naissance (conversion DD/MM/YYYY vers YYYY-MM-DD)
                $date_raw = trim($row[2] ?? '');
                $date_formatted = null;
                if (!empty($date_raw)) {
                    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $date_raw, $matches)) {
                        $date_formatted = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
                    } else {
                        $date_formatted = date('Y-m-d', strtotime($date_raw));
                    }
                }

                $stmtInsert->execute([
                    ':prenom'         => $prenom_ref,
                    ':nom'            => $nom_ref,
                    ':date_naissance' => $date_formatted,
                    ':sexe'           => $sexe_ref,
                    ':lieu_naissance' => $lieu_ref,
                    ':nin'            => $nin_ref,
                    ':adresse'        => $adresse_ref
                ]);
            }
            fclose($handleElectorat);
            $pdo->commit();
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => "Erreur lors de l'importation du fichier électoral : " . $e->getMessage()]);
        exit;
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
            ':statut'         => 'En attente',
            ':motif'          => null
        ]);

        echo json_encode([
            'success' => true,
            'message' => "Dossier enregistré avec succès ! Le statut est actuellement 'En attente' d'arbitrage par le Conseil Constitutionnel."
        ]);

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(['success' => false, 'message' => "Erreur : Un candidat avec ce numéro de NIN ($nin) est déjà inscrit."]);
        } else {
            echo json_encode(['success' => false, 'message' => "Erreur d'écriture en BDD : " . $e->getMessage()]);
        }
    }
}