document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-candidat');

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault(); // Empêche le rechargement de la page

            // Sélection du bouton pour afficher un état de chargement
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnHtml = submitBtn.innerHTML;
            
            // Verrouillage du bouton pendant le traitement
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<i class="fa-solid fa-spinner animate-spin"></i> Traitement en cours par la Cour...`;

            // Récupération automatique de tous les champs du formulaire (textes + fichiers)
            const formData = new FormData(form);

            try {
                // CORRECTION : Appel propre vers le dossier public/actions/
                const response = await fetch('actions/ajouter_candidat.php', {
                    method: 'POST',
                    body: formData
                });

                // Transformation de la réponse serveur en JSON
                const result = await response.json();

                if (result.success) {
                    // Message de succès solennel
                    alert(`⚖️ Succès : ${result.message}`);
                    form.reset(); // Réinitialisation du formulaire
                    
                    // 🔄 MISE À JOUR DU TABLEAU DE BORD
                    if (typeof chargerStatistiques === 'function') {
                        chargerStatistiques();
                    }

                    // Basculer vers l'onglet de suivi des candidatures
                    if (typeof switchTab === 'function') {
                        switchTab('liste');
                    }
                    
                    // RECHARGE DYNAMIQUE : Rafraîchir le registre
                    if (typeof chargerCandidatures === 'function') {
                        chargerCandidatures();
                    }
                    
                } else {
                    // Gestion des erreurs métiers renvoyées par PHP
                    alert(`❌ Erreur de conformité : ${result.message}`);
                }

            } catch (error) {
                console.error("Erreur système lors de la communication :", error);
                alert("❌ Une erreur technique est survenue lors de la transmission des données.");
            } finally {
                // Restauration du bouton dans tous les cas
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
        });
    }
});