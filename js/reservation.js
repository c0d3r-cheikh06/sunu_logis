/**
 * JAVASCRIPT POUR LA RÉSERVATION - SUNU-LOGIS
 * Gestion de la logique de réservation côté client
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Gestion de la sélection des dates
    const dateDebutInput = document.getElementById('date_debut');
    const dateFinInput = document.getElementById('date_fin');
    
    if (dateDebutInput && dateFinInput) {
        // Définir la date minimum (aujourd'hui)
        const today = new Date().toISOString().split('T')[0];
        dateDebutInput.min = today;
        
        // Quand la date de début change, ajuster la date minimum de fin
        dateDebutInput.addEventListener('change', function() {
            const dateDebut = new Date(this.value);
            dateDebut.setDate(dateDebut.getDate() + 1); // Minimum 1 jour après
            dateFinInput.min = dateDebut.toISOString().split('T')[0];
            
            // Si la date de fin est avant la nouvelle date minimum, la réinitialiser
            if (dateFinInput.value && new Date(dateFinInput.value) <= new Date(this.value)) {
                dateFinInput.value = '';
            }
        });
    }
    
    // Validation du formulaire de réservation
    const reservationForm = document.getElementById('reservation-form');
    if (reservationForm) {
        reservationForm.addEventListener('submit', function(e) {
            const dateDebut = dateDebutInput.value;
            const dateFin = dateFinInput.value;
            const nombrePersonnes = document.getElementById('nombre_personnes').value;
            const accepterConditions = document.querySelector('input[name="accepter_conditions"]').checked;
            
            let errors = [];
            
            // Validation des dates
            if (!dateDebut || !dateFin) {
                errors.push('Veuillez sélectionner les dates de séjour');
            } else {
                const debut = new Date(dateDebut);
                const fin = new Date(dateFin);
                const aujourd_hui = new Date();
                aujourd_hui.setHours(0, 0, 0, 0);
                
                if (debut < aujourd_hui) {
                    errors.push('La date de début doit être dans le futur');
                }
                
                if (fin <= debut) {
                    errors.push('La date de fin doit être après la date de début');
                }
                
                // Vérifier que la réservation n'est pas trop courte (minimum 1 jour)
                const diffTime = Math.abs(fin - debut);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                if (diffDays < 1) {
                    errors.push('La durée minimale de réservation est de 1 jour');
                }
            }
            
            // Validation du nombre de personnes
            if (!nombrePersonnes || parseInt(nombrePersonnes) < 1) {
                errors.push('Veuillez sélectionner le nombre de personnes');
            }
            
            // Vérification de l'acceptation des conditions
            if (!accepterConditions) {
                errors.push('Vous devez accepter les conditions de réservation');
            }
            
            // Affichage des erreurs
            if (errors.length > 0) {
                e.preventDefault();
                alert('Erreurs de validation :\n\n' + errors.join('\n'));
                return false;
            }
            
            // Confirmation avant soumission
            const nombreJours = calculateDays(dateDebut, dateFin);
            const confirmation = confirm(
                'Vous êtes sur le point de réserver ce logement pour ' + nombreJours + ' jour(s).\n\n' +
                'Date d\'arrivée : ' + formatDateFR(dateDebut) + '\n' +
                'Date de départ : ' + formatDateFR(dateFin) + '\n' +
                'Nombre de personnes : ' + nombrePersonnes + '\n\n' +
                'Voulez-vous continuer ?'
            );
            
            if (!confirmation) {
                e.preventDefault();
                return false;
            }
        });
    }
});

/**
 * Calcule le nombre de jours entre deux dates
 */
function calculateDays(dateDebut, dateFin) {
    const debut = new Date(dateDebut);
    const fin = new Date(dateFin);
    const diffTime = Math.abs(fin - debut);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
}

/**
 * Formate une date au format français
 */
function formatDateFR(dateString) {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return date.toLocaleDateString('fr-FR', options);
}

/**
 * Formate un prix en FCFA
 */
function formatPrice(price) {
    return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
}