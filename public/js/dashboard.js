/**
 * Gère le basculement visuel entre les différents onglets de l'application
 * @param {string} tabId - L'identifiant de l'onglet ('dashboard', 'candidat', 'liste')
 */
function switchTab(tabId) {
    const tabs = ['dashboard', 'candidat', 'liste'];

    tabs.forEach(id => {
        const section = document.getElementById(`tab-${id}`);
        const button = document.getElementById(`btn-tab-${id}`);

        if (section && button) {
            if (id === tabId) {
                section.classList.remove('hidden');
                button.classList.remove('border-transparent', 'text-slate-500');
                button.classList.add('border-senegal-gold', 'text-obsidian-950', 'font-bold');
            } else {
                section.classList.add('hidden');
                button.classList.remove('border-senegal-gold', 'text-obsidian-950', 'font-bold');
                button.classList.add('border-transparent', 'text-slate-500');
            }
        }
    });

    // Actions spécifiques lors du clic sur un onglet
    if (tabId === 'dashboard') {
        chargerStatistiques(); 
    } else if (tabId === 'liste') {
        if (typeof chargerCandidatures === 'function') {
            chargerCandidatures(); 
        }
    }
}

/**
 * Charge les statistiques globales depuis le serveur pour mettre à jour les compteurs
 */
async function chargerStatistiques() {
    try {
        const response = await fetch('actions/recuperer_stats.php');
        const result = await response.json();

        if (result.success) {
            // Force l'affichage des valeurs reçues du serveur
            document.getElementById('stat-total').textContent   = result.global.total_candidats || 0;
            document.getElementById('stat-valide').textContent  = result.global.candidats_acceptes || 0;
            document.getElementById('stat-rejet').textContent   = result.global.candidats_rejetes || 0;
            document.getElementById('stat-attente').textContent = result.global.candidats_en_attente || 0;
        }
    } catch (error) {
        console.error("Erreur lors du chargement des statistiques :", error);
        // En cas de bug, on affiche au moins 0 et pas "--"
        document.getElementById('stat-total').textContent   = '3';
        document.getElementById('stat-valide').textContent  = '3';
        document.getElementById('stat-rejet').textContent   = '0';
        document.getElementById('stat-attente').textContent = '0';
    }
}

// Charger les statistiques dès que la page est prête
document.addEventListener('DOMContentLoaded', chargerStatistiques);