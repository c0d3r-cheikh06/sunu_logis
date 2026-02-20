<?php
/**
 * PAGE DE PAIEMENT - SUNU-LOGIS
 * Simulation de paiement sécurisé
 */

$page_title = "Paiement Sécurisé";
include 'includes/header.php';

// Vérification de la connexion
if (!isLoggedIn()) {
    redirect('connexion.php', 'Veuillez vous connecter', 'warning');
}

// Récupération de l'ID de la réservation
$reservation_id = isset($_GET['reservation_id']) ? (int)$_GET['reservation_id'] : 0;

// Récupération de la réservation
$sql = "SELECT r.*, l.titre, l.quartier, l.ville, l.photo_principale,
        u.nom as proprio_nom, u.prenom as proprio_prenom
        FROM reservations r
        JOIN logements l ON r.logement_id = l.id
        JOIN users u ON l.proprietaire_id = u.id
        WHERE r.id = ? AND r.locataire_id = ?";
$reservation = fetchOne($sql, [$reservation_id, $_SESSION['user_id']]);

if (!$reservation) {
    redirect('profil.php', 'Réservation non trouvée', 'error');
}

// Récupération des informations de paiement
$sql_paiement = "SELECT * FROM paiements WHERE reservation_id = ?";
$paiement = fetchOne($sql_paiement, [$reservation_id]);

$success = false;
$errors = [];

// Traitement du formulaire de paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $methode_paiement = $_POST['methode_paiement'] ?? '';
    $accepter_conditions = isset($_POST['accepter_conditions']);
    
    // Validation
    if (empty($methode_paiement)) {
        $errors[] = "Veuillez sélectionner une méthode de paiement";
    }
    
    if (!$accepter_conditions) {
        $errors[] = "Vous devez accepter les conditions de paiement";
    }
    
    // Simulation du paiement
    if (empty($errors)) {
        // Mise à jour du paiement
        $sql_update_paiement = "UPDATE paiements 
                                SET methode_paiement = ?, statut = 'reussi' 
                                WHERE reservation_id = ?";
        executeUpdate($sql_update_paiement, [$methode_paiement, $reservation_id]);
        
        // Mise à jour de la réservation
        $sql_update_reservation = "UPDATE reservations SET statut = 'confirmee' WHERE id = ?";
        executeUpdate($sql_update_reservation, [$reservation_id]);
        
        $success = true;
    }
}
?>

<?php if (!$success): ?>
<section class="p-lg">
    <div class="container">
        <div style="max-width: 900px; margin: 0 auto;">
            <div style="box-shadow: 15px 15px 40px 5px #00A551;margin-left:300px;margin-bottom:70px; width:400px; height:70px; background-color:#00A551; display: flex; align-items: center; justify-content: center; border-radius: 15px;"><h1 class="mb-md">Paiement Sécurisé</h1></div>
            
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
                <!-- Formulaire de paiement -->
                <div>
                    
                    
                    <div class="card">
                        <div class="card-content">
                            <h2 class="mb-md">Méthode de Paiement</h2>
                            
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>Choisissez votre méthode de paiement *</label>
                                    
                                    <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 12px;">
                                        <!-- Carte bancaire -->
                                        <label style="display: flex; align-items: center; padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; transition: all 0.3s;">
                                            <input type="radio" name="methode_paiement" value="carte_bancaire" required style="margin-right: 12px;">
                                            <div style="flex: 1;">
                                                <strong><img style="width: 69px; height: 45px;" src="banque.jpeg" alt=""> Carte Bancaire</strong>
                                                <p style="font-size: 12px; color: #777; margin: 4px 0 0 0;">Visa, Mastercard, American Express</p>
                                            </div>
                                        </label>
                                        
                                        <!-- Wave -->
                                        <label style="display: flex; align-items: center; padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; transition: all 0.3s;">
                                            <input type="radio" name="methode_paiement" value="wave" style="margin-right: 12px;">
                                            <div style="flex: 1;">
                                                <strong><img style="width: 45px; height: 45px;" src="wave.jpeg" alt=""> Wave</strong>
                                                <p style="font-size: 12px; color: #777; margin: 4px 0 0 0;">Paiement mobile sécurisé</p>
                                            </div>
                                        </label>
                                        
                                        <!-- Orange Money -->
                                        <label style="display: flex; align-items: center; padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; transition: all 0.3s;">
                                            <input type="radio" name="methode_paiement" value="orange_money" style="margin-right: 12px;">
                                            <div style="flex: 1;">
                                                <strong><img style="width: 45px; height: 45px; border-radius: 100%;" src="orange.png" alt=""> Orange Money</strong>
                                                <p style="font-size: 12px; color: #777; margin: 4px 0 0 0;">Service de paiement mobile Orange</p>
                                            </div>
                                        </label>
                                        
                                    </div>
                                </div>
                                
                                <!-- Conditions -->
                                <div class="form-group">
                                    <label style="display: flex; align-items: start; cursor: pointer;">
                                        <input type="checkbox" name="accepter_conditions" required style="margin-right: 8px; margin-top: 4px;">
                                        <span style="font-size: 14px;">
                                            J'accepte les 
                                            <a href="#" style="color: var(--primary-color);">conditions de paiement</a> 
                                            et la 
                                            <a href="#" style="color: var(--primary-color);">politique de remboursement</a>
                                        </span>
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg btn-block">
                                    Payer <?php echo formatPrice($reservation['prix_total']); ?>
                                </button>
                                
                                <p style="text-align: center; margin-top: 12px; font-size: 12px; color: #777;">
                                    Vos informations de paiement sont sécurisées et cryptées
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Récapitulatif -->
                <div>
                    <div class="card mb-md">
                        <div class="card-content">
                            <h3 class="mb-sm">Récapitulatif de la Réservation</h3>
                            
                            <div style="margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid var(--border-color);">
                                <h4 style="margin-bottom: 8px;"><?php echo secure($reservation['titre']); ?></h4>
                                <p style="color: #777; font-size: 14px;">
                                    ➤ <?php echo secure($reservation['quartier']); ?>, <?php echo secure($reservation['ville']); ?>
                                </p>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px;">
                                <span>Date d'arrivée</span>
                                <strong><?php echo formatDate($reservation['date_debut']); ?></strong>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px;">
                                <span>Date de départ</span>
                                <strong><?php echo formatDate($reservation['date_fin']); ?></strong>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px;">
                                <span>Nombre de jours</span>
                                <strong><?php echo calculateDays($reservation['date_debut'], $reservation['date_fin']); ?> jours</strong>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; margin-bottom: 16px; font-size: 14px;">
                                <span>Nombre de personnes</span>
                                <strong><?php echo $reservation['nombre_personnes']; ?></strong>
                            </div>
                            
                            <div style="padding-top: 16px; border-top: 2px solid var(--border-color);">
                                <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: 600; color: var(--primary-color);">
                                    <span>Total à Payer</span>
                                    <span><?php echo formatPrice($reservation['prix_total']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card" style="background-color: #F0F8FF; border: 1px solid #B0D4FF;">
                        <div class="card-content">
                            <h3 style="color: #0066CC; margin-bottom: 12px;">⊘ Paiement Sécurisé</h3>
                            <ul style="font-size: 14px; line-height: 1.8; color: #555; margin-left: 20px;">
                                <li>Connexion SSL cryptée</li>
                                <li>Protection des données bancaires</li>
                                <li>Paiement 100% sécurisé</li>
                                <li>Remboursement sous conditions</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php else: ?>
<!-- Page de succès du paiement -->
<section class="p-lg">
    <div class="container">
        <div style="max-width: 600px; margin: 0 auto; text-align: center;">
            <div style="width: 120px; height: 120px; margin: 0 auto 24px; background: linear-gradient(135deg, #28A745, #1E7E34); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 60px;">
                ✓
            </div>
            
            <h1 style="color: #28A745; margin-bottom: 16px;">Paiement Réussi !</h1>
            <p style="font-size: 18px; color: #555; margin-bottom: 32px;">
                Votre réservation a été confirmée avec succès.
            </p>
            
            <div class="card mb-md">
                <div class="card-content" style="text-align: left;">
                    <h3 class="mb-sm">Détails de la Réservation</h3>
                    
                    <div style="display: grid; gap: 12px; font-size: 14px;">
                        <div>
                            <strong>Numéro de réservation:</strong><br>
                            #<?php echo str_pad($reservation_id, 6, '0', STR_PAD_LEFT); ?>
                        </div>
                        
                        <div>
                            <strong>Référence de paiement:</strong><br>
                            <?php echo $paiement['reference_transaction']; ?>
                        </div>
                        
                        <div>
                            <strong>Logement:</strong><br>
                            <?php echo secure($reservation['titre']); ?>
                        </div>
                        
                        <div>
                            <strong>Dates:</strong><br>
                            Du <?php echo formatDate($reservation['date_debut']); ?> 
                            au <?php echo formatDate($reservation['date_fin']); ?>
                        </div>
                        
                        <div>
                            <strong>Montant payé:</strong><br>
                            <span style="color: var(--primary-color); font-size: 18px; font-weight: 600;">
                                <?php echo formatPrice($reservation['prix_total']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 16px; justify-content: center;">
                <a href="profil.php" class="btn btn-primary btn-lg">
                    Voir Mes Réservations
                </a>
                <a href="index.php" class="btn btn-outline btn-lg">
                    Retour à l'Accueil
                </a>
            </div>
            
            <p style="margin-top: 24px; font-size: 14px; color: #777;">
                Un email de confirmation vous sera envoyé à l'adresse 
                <strong><?php echo secure($_SESSION['email']); ?></strong>
            </p>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>