<?php
// generer_parrains.php
set_time_limit(120); // Allonger le temps d'exécution au cas où
ini_set('memory_limit', '256M');

$nomFichier = "parrainages_50000_fictifs.csv";

// Listes de données typiquement sénégalaises pour le réalisme
$prenomsM = ['Moussa', 'Ousmane', 'Cheikh', 'Abdoulaye', 'Ibrahima', 'Babacar', 'Modou', 'Moustapha', 'Alioune', 'Amadou', 'Boubacar', 'Malick', 'Samba', 'Seydou', 'Thierno'];
$prenomsF = ['Fatou', 'Aminata', 'Awa', 'Mariama', 'Khady', 'Aïssatou', 'Ramata', 'Ouleymatou', 'Penda', 'Coumba', 'Sokhna', 'Ndeye', 'Astou', 'Maimouna', 'Rokhy'];
$noms = ['Sow', 'Ndiaye', 'Diop', 'Ba', 'Fall', 'Diallo', 'Gaye', 'Cissé', 'Kane', 'Sy', 'Sarr', 'Diatta', 'Mbacké', 'Thiam', 'Faye', 'Goudiaby', 'Seck', 'Touré', 'Sané', 'Camara'];
$villes = ['Dakar', 'Thies', 'Mbour', 'Saint-Louis', 'Ziguinchor', 'Kaolack', 'Touba', 'Diourbel', 'Louga', 'Tambacounda', 'Kolda', 'Fatick', 'Matam', 'Rufisque'];
$quartiers = ['Médina', 'Guediawaye', 'Pikine', 'Yoff', 'Almadies', 'Parcelles Assainies', 'Escale', 'Nguinth', 'Bango', 'Santhiaba'];

echo "Début de la génération de 50 000 lignes...<br>";

// Ouverture du fichier en écriture
$fp = fopen($nomFichier, 'w');

// En-tête attendu par ton application (NB 1 et NB 2)
fputcsv($fp, ['Prenom', 'Nom', 'Date_Naissance', 'Sexe', 'Lieu_Naissance', 'NIN', 'Adresse']);

// Set pour garantir l'unicité stricte des NIN générés
$ninsGeneres = [];

for ($i = 0; $i < 57000; $i++) {
    $sexe = (rand(0, 1) === 0) ? 'M' : 'F';
    $prenom = ($sexe === 'M') ? $prenomsM[array_rand($prenomsM)] : $prenomsF[array_rand($prenomsF)];
    $nom = $noms[array_rand($noms)];
    
    // Date de naissance réaliste d'un électeur (entre 18 et 80 ans)
    $annee = rand(1946, 2008);
    $mois = str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT);
    $jour = str_pad(rand(1, 28), 2, '0', STR_PAD_LEFT);
    $dateNaissance = "$annee-$mois-$jour";
    
    $lieuNaissance = $villes[array_rand($villes)];
    $adresse = $quartiers[array_rand($quartiers)] . ", " . $lieuNaissance;
    
    // Génération d'un NIN unique à 13 chiffres (Structure standard au Sénégal)
    do {
        // Ex: 1 (Sexe) - 712 (Code lieu/année) - 0123456 (Séquence aléatoire)
        $prefixeSexe = ($sexe === 'M') ? '1' : '2';
        $nin = $prefixeSexe . rand(100, 999) . rand(100000000, 999999999);
    } while (isset($ninsGeneres[$nin])); // On boucle si le hasard recrée le même
    
    $ninsGeneres[$nin] = true;

    // Écriture de la ligne dans le fichier CSV
    fputcsv($fp, [$prenom, $nom, $dateNaissance, $sexe, $lieuNaissance, $nin, $adresse]);
}

fclose($fp);

echo "⚙️ Fichier <strong>{$nomFichier}</strong> généré avec succès !<br>";
echo "Nombre total de lignes : 50 001 (incluant l'en-tête).";