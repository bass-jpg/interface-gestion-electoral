/**
 * Charge dynamiquement la liste des candidats depuis le backend PHP
 * et met à jour le tableau HTML.
 */
async function chargerCandidatures() {
    const tbody = document.getElementById('table-candidats-body');
    if (!tbody) return;

    try {
        // CORRECTION : Chemin public direct
        const response = await fetch('actions/liste_candidats.php');
        const result = await response.json();

        if (result.success && result.candidats.length > 0) {
            tbody.innerHTML = ''; // On vide l'état "Aucun candidat"

            result.candidats.forEach(cand => {
                // Définition des couleurs de badge selon le statut juridique
                let badgeClass = "bg-amber-100 text-amber-800"; // En attente
                if (cand.statut_candidature === 'Acceptée') badgeClass = "bg-emerald-100 text-emerald-800";
                if (cand.statut_candidature === 'Rejetée') badgeClass = "bg-rose-100 text-rose-800";

                // Affichage du motif si la candidature est rejetée
                const motifHtml = cand.motif_rejet ? `<p class="text-xs text-rose-500 mt-1 italic">Motif : ${cand.motif_rejet}</p>` : '';

                tbody.innerHTML += `
                    <tr class="hover:bg-slate-50 border-b border-slate-200">
                        <td class="p-4">
                            <div class="font-bold text-slate-900">${cand.prenom} ${cand.nom}</div>
                            <div class="text-xs text-slate-500">NIN: ${cand.nin}</div>
                        </td>
                        <td class="p-4">
                            <div>${cand.age} ans</div>
                            <div class="text-xs text-slate-500">${cand.nationalite}</div>
                        </td>
                        <td class="p-4">
                            <span class="text-xs font-mono text-slate-600 bg-slate-100 px-2 py-1 rounded">
                                <i class="fa-regular fa-file-excel text-emerald-600 mr-1"></i> ${cand.chemin_fichier_parrainage.split('/').pop()}
                            </span>
                        </td>
                        <td class="p-4">
                            <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full ${badgeClass}">
                                ${cand.statut_candidature}
                            </span>
                            ${motifHtml}
                        </td>
                        <td class="p-4 text-right">
                            ${cand.statut_candidature === 'En attente' ? 
                                `<button onclick="arbitrerCandidat(${cand.id})" class="bg-slate-800 hover:bg-amber-600 text-white text-xs px-3 py-1.5 rounded transition-colors cursor-pointer">
                                    <i class="fa-solid fa-gavel mr-1"></i> Arbitrer
                                </button>` : 
                                `<span class="text-xs text-slate-400 italic">Traité</span>`
                            }
                        </td>
                    </tr>
                `;
            });
        } else {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="p-8 text-center text-slate-400 italic">Aucun candidat enregistré pour le moment.</td>
                </tr>
            `;
        }
    } catch (error) {
        console.error("Erreur lors du rechargement de la liste :", error);
    }
}

/**
 * Déclenche l'arbitrage juridique d'un candidat
 * @param {number} idCandidat - L'ID unique du candidat en base de données
 */
async function arbitrerCandidat(idCandidat) {
    if (!confirm("⚖️ Êtes-vous sûr de vouloir lancer la procédure d'arbitrage légal pour ce candidat ?")) return;

    const formData = new FormData();
    formData.append('id', idCandidat);

    try {
        // CORRECTION : Chemin public direct
        const response = await fetch('actions/arbitrer_candidat.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        // Message de verdict de la Cour
        alert(result.message);
        
        // Rafraîchissement instantané du tableau des candidatures
        chargerCandidatures(); 
        
        // Rafraîchissement instantané des compteurs du Tableau de bord
        if (typeof chargerStatistiques === 'function') {
            chargerStatistiques();
        }

    } catch (error) {
        console.error("Erreur lors de l'exécution de l'arbitrage :", error);
        alert("❌ Une erreur est survenue pendant le calcul de recevabilité.");
    }
}

// Lancer le chargement automatique de la liste dès que l'application démarre
document.addEventListener('DOMContentLoaded', chargerCandidatures);