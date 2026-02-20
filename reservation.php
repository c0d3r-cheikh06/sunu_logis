<?php
/**
 * PAGE DE RÉSERVATION - SUNU-LOGIS
 * Formulaire de réservation d'un logement
 */

$page_title = "Réserver un logement";
include 'includes/header.php';

// Vérification de la connexion
if (!isLoggedIn()) {
    redirect('connexion.php', 'Veuillez vous connecter pour effectuer une réservation', 'warning');
}

// Vérification que l'utilisateur n'est pas un propriétaire
if (isProprietaire()) {
    redirect('index.php', 'Les propriétaires ne peuvent pas effectuer de réservations', 'error');
}

// Récupération de l'ID du logement
$logement_id = isset($_GET['logement_id']) ? (int)$_GET['logement_id'] : 0;

if ($logement_id <= 0) {
    redirect('recherche.php', 'Logement non trouvé', 'error');
}

// Récupération des informations du logement
$sql = "SELECT l.*, u.nom as proprio_nom, u.prenom as proprio_prenom
        FROM logements l
        JOIN users u ON l.proprietaire_id = u.id
        WHERE l.id = ? AND l.statut = 'disponible' AND l.actif = 1";
$logement = fetchOne($sql, [$logement_id]);

if (!$logement) {
    redirect('recherche.php', 'Logement non disponible', 'error');
}

$errors = [];
$success = false;

// Traitement du formulaire de réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $nombre_personnes = (int)($_POST['nombre_personnes'] ?? 1);
    $message_locataire = trim($_POST['message_locataire'] ?? '');
    
    // Validation
    if (empty($date_debut) || empty($date_fin)) {
        $errors[] = "Veuillez sélectionner les dates de séjour";
    }
    
    if ($nombre_personnes < 1 || $nombre_personnes > $logement['capacite_personnes']) {
        $errors[] = "Le nombre de personnes doit être entre 1 et " . $logement['capacite_personnes'];
    }
    
    // Vérification des dates
    if (empty($errors)) {
        $date_debut_obj = new DateTime($date_debut);
        $date_fin_obj = new DateTime($date_fin);
        $aujourd_hui = new DateTime();
        
        if ($date_debut_obj < $aujourd_hui) {
            $errors[] = "La date de début doit être dans le futur";
        }
        
        if ($date_fin_obj <= $date_debut_obj) {
            $errors[] = "La date de fin doit être après la date de début";
        }
        
        // Vérification de la disponibilité
        if (empty($errors)) {
            if (!isDateRangeAvailable($logement_id, $date_debut, $date_fin)) {
                $errors[] = "Ces dates ne sont pas disponibles pour ce logement";
            }
        }
    }
    
    // Si pas d'erreurs, créer la réservation
    if (empty($errors)) {
        $nombre_jours = calculateDays($date_debut, $date_fin);
        $prix_total = $nombre_jours * $logement['prix_journalier'];
        
        $sql_insert = "INSERT INTO reservations 
                       (logement_id, locataire_id, date_debut, date_fin, nombre_personnes, prix_total, message_locataire, statut)
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente')";
        
        $reservation_id = executeUpdate($sql_insert, [
            $logement_id,
            $_SESSION['user_id'],
            $date_debut,
            $date_fin,
            $nombre_personnes,
            $prix_total,
            $message_locataire
        ]);
        
        if ($reservation_id) {
            // Création d'un paiement en attente
            $reference_transaction = generateTransactionReference();
            $sql_paiement = "INSERT INTO paiements 
                            (reservation_id, montant, methode_paiement, reference_transaction, statut)
                            VALUES (?, ?, 'carte_bancaire', ?, 'en_attente')";
            
            executeUpdate($sql_paiement, [
                $reservation_id,
                $prix_total,
                $reference_transaction
            ]);
            
            // Redirection vers la page de paiement simulé
            redirect("paiement.php?reservation_id=$reservation_id", 'Réservation créée avec succès', 'success');
        } else {
            $errors[] = "Une erreur est survenue lors de la réservation";
        }
    }
}

// Calcul du prix estimé si dates fournies
$prix_estime = null;
$nombre_jours = null;
if (isset($_GET['date_debut']) && isset($_GET['date_fin'])) {
    $nombre_jours = calculateDays($_GET['date_debut'], $_GET['date_fin']);
    $prix_estime = $nombre_jours * $logement['prix_journalier'];
}
?>

<section class="p-lg">
    <div class="container">
        <div style="max-width: 900px; margin: 0 auto;">
            <h1 class="mb-md">Réserver ce Logement</h1>
            
            <?php if (!empty($errors)): ?>
                <div class="message-error mb-md">
                    <strong>Erreurs :</strong>
                    <ul style="margin-top: 8px; margin-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo secure($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-lg);">
                <!-- Formulaire de réservation -->
                <div class="card">
                    <div class="card-content">
                        <h2 class="mb-md">Détails de la Réservation</h2>
                        
                        <form method="POST" action="" id="reservation-form">
                            <!-- Dates de séjour -->
                            <div class="form-group">
                                <label for="date_debut">Date d'Arrivée *</label>
                                <input type="date" id="date_debut" name="date_debut" 
                                       value="<?php echo $_POST['date_debut'] ?? $_GET['date_debut'] ?? ''; ?>"
                                       min="<?php echo date('Y-m-d'); ?>"
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="date_fin">Date de Départ *</label>
                                <input type="date" id="date_fin" name="date_fin" 
                                       value="<?php echo $_POST['date_fin'] ?? $_GET['date_fin'] ?? ''; ?>"
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                       required>
                            </div>
                            
                            <!-- Nombre de personnes -->
                            <div class="form-group">
                                <label for="nombre_personnes">Nombre de Personnes *</label>
                                <select id="nombre_personnes" name="nombre_personnes" required>
                                    <?php for ($i = 1; $i <= $logement['capacite_personnes']; $i++): ?>
                                        <option value="<?php echo $i; ?>" 
                                                <?php echo (isset($_POST['nombre_personnes']) && $_POST['nombre_personnes'] == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i; ?> personne<?php echo $i > 1 ? 's' : ''; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <!-- Message au propriétaire -->
                            <div class="form-group">
                                <label for="message_locataire">Message au Propriétaire (optionnel)</label>
                                <textarea id="message_locataire" name="message_locataire" 
                                          rows="4" 
                                          placeholder="Présentez-vous et expliquez l'objet de votre séjour..."><?php echo secure($_POST['message_locataire'] ?? ''); ?></textarea>
                            </div>
                            
                            <!-- Acceptation des conditions -->
                            <div class="form-group">
                                <label style="display: flex; align-items: start; cursor: pointer;">
                                    <input type="checkbox" name="accepter_conditions" required style="margin-right: 8px; margin-top: 4px;">
                                    <span style="font-size: 14px;">
                                        J'accepte les 
                                        <a href="#" style="color: var(--primary-color);">conditions de réservation</a> 
                                        et la 
                                        <a href="#" style="color: var(--primary-color);">politique d'annulation</a>
                                    </span>
                                </label>
                            </div>
                            
                            <!-- Bouton de soumission -->
                            <button type="submit" class="btn btn-primary btn-lg btn-block">
                                Confirmer et Payer
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Récapitulatif -->
                <div>
                    <!-- Informations du logement -->
                    <div class="card mb-md">
                        <div class="card-content">
                            <h3 class="mb-sm">Récapitulatif</h3>
                            
                            <div style="display: flex; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid var(--border-color); margin-bottom: 16px;">
                                <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary-color), var(--dark-green)); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: white; font-size: 32px;">
                                    🏠
                                </div>
                                <div>
                                    <h4 style="margin-bottom: 4px;"><?php echo secure($logement['titre']); ?></h4>
                                    <p style="color: #777; font-size: 14px;">
                                        <?php echo secure($logement['quartier']); ?>, <?php echo secure($logement['ville']); ?>
                                    </p>
                                    <p style="color: #777; font-size: 14px;">
                                        <?php echo ucfirst($logement['type_logement']); ?> · 
                                        <?php echo $logement['nombre_chambres']; ?> ch. · 
                                        <?php echo $logement['capacite_personnes']; ?> pers.
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Détails du prix -->
                            <div id="prix-details">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                                    <span>Prix par jour</span>
                                    <span><?php echo formatPrice($logement['prix_journalier']); ?></span>
                                </div>
                                
                                <div style="display: flex; justify-content: space-between; margin-bottom: 12px;" id="ligne-nombre-jours">
                                    <span>Nombre de jours</span>
                                    <span id="display-nombre-jours">-</span>
                                </div>
                                
                                <div style="display: flex; justify-content: space-between; padding-top: 12px; border-top: 2px solid var(--border-color); font-size: 18px; font-weight: 600;">
                                    <span>Total</span>
                                    <span style="color: var(--primary-color);" id="display-prix-total">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informations de sécurité -->
                    <div class="card" style="background-color: #F0F8FF; border: 1px solid #B0D4FF;">
                        <div class="card-content">
                            <h3 style="color: #0066CC; margin-bottom: 12px;">Réservation Sécurisée</h3>
                            <ul style="font-size: 14px; line-height: 1.8; color: #555; margin-left: 20px;">
                                <li>Paiement 100% sécurisé</li>
                                <li>Annulation gratuite jusqu'à 48h avant</li>
                                <li>Vérification de l'identité du propriétaire</li>
                                <li>Support client disponible 7j/7</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="/js/reservation.js"></script>
<script>
// Calcul automatique du prix
const prixJournalier = <?php echo $logement['prix_journalier']; ?>;

function calculerPrix() {
    const dateDebut = document.getElementById('date_debut').value;
    const dateFin = document.getElementById('date_fin').value;
    
    if (dateDebut && dateFin) {
        const debut = new Date(dateDebut);
        const fin = new Date(dateFin);
        const diffTime = Math.abs(fin - debut);
        const nombreJours = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (nombreJours > 0) {
            const prixTotal = nombreJours * prixJournalier;
            document.getElementById('display-nombre-jours').textContent = nombreJours + ' jour' + (nombreJours > 1 ? 's' : '');
            document.getElementById('display-prix-total').textContent = formatPrice(prixTotal);
        }
    }
}

document.getElementById('date_debut').addEventListener('change', calculerPrix);
document.getElementById('date_fin').addEventListener('change', calculerPrix);

// Calcul initial si dates déjà remplies
calculerPrix();

// Fonction de formatage du prix
function formatPrice(price) {
    return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
}
</script>

<?php include 'includes/footer.php'; ?>