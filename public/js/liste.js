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
                // Définition des badges et puces d'état selon le statut juridique
                let badgeHtml = '';
                if (cand.statut_candidature === 'En attente') {
                    badgeHtml = `
                        <span class="bg-amber-50 text-amber-700 border border-amber-200/60 px-2.5 py-1 inline-flex items-center gap-1.5 rounded-full text-[10px] font-bold uppercase tracking-wider">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-amber-500"></span>
                            </span>
                            ${cand.statut_candidature}
                        </span>
                    `;
                } else if (cand.statut_candidature === 'Acceptée') {
                    badgeHtml = `
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200/60 px-2.5 py-1 inline-flex items-center gap-1.5 rounded-full text-[10px] font-bold uppercase tracking-wider">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            ${cand.statut_candidature}
                        </span>
                    `;
                } else if (cand.statut_candidature === 'Rejetée') {
                    badgeHtml = `
                        <span class="bg-rose-50 text-rose-700 border border-rose-200/60 px-2.5 py-1 inline-flex items-center gap-1.5 rounded-full text-[10px] font-bold uppercase tracking-wider">
                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                            ${cand.statut_candidature}
                        </span>
                    `;
                }

                // Affichage du motif si la candidature est rejetée
                const motifHtml = cand.motif_rejet ? `
                    <p class="text-[11px] text-rose-500 font-medium mt-1.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-triangle-exclamation"></i> ${cand.motif_rejet}
                    </p>
                ` : '';

                tbody.innerHTML += `
                    <tr class="hover:bg-slate-50 border-b border-slate-100 transition-all duration-150">
                        <td class="p-5">
                            <div class="font-bold text-obsidian-900 text-sm">${cand.prenom} ${cand.nom}</div>
                            <div class="text-[11px] text-slate-400 font-mono mt-0.5">NIN: ${cand.nin}</div>
                        </td>
                        <td class="p-5">
                            <div class="font-medium text-slate-800">${cand.age} ans</div>
                            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider mt-0.5">${cand.nationalite}</div>
                        </td>
                        <td class="p-5">
                            <span class="text-xs font-mono text-slate-600 bg-slate-50 border border-slate-200/60 px-3 py-1.5 rounded-lg inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-file-csv text-emerald-600 text-sm"></i> ${cand.chemin_fichier_parrainage.split('/').pop()}
                            </span>
                        </td>
                        <td class="p-5">
                            ${badgeHtml}
                            ${motifHtml}
                        </td>
                        <td class="p-5 text-right">
                            ${cand.statut_candidature === 'En attente' ? 
                                `<button onclick="arbitrerCandidat(${cand.id})" class="bg-obsidian-950 hover:bg-senegal-gold hover:text-obsidian-950 text-white text-[10px] font-bold uppercase tracking-wider px-4 py-2.5 rounded-xl transition-all duration-200 shadow-sm flex items-center justify-center gap-1.5 hover:scale-[1.03] active:scale-[0.98] border border-senegal-gold/20 inline-flex cursor-pointer">
                                    <i class="fa-solid fa-gavel text-xs"></i> Arbitrer
                                </button>` : 
                                `<span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest bg-slate-100 px-2.5 py-1.5 rounded-lg border border-slate-200/40 inline-flex items-center gap-1"><i class="fa-solid fa-lock"></i> Traité</span>`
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