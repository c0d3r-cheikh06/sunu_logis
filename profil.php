<?php
/**
 * PAGE PROFIL UTILISATEUR - SUNU-LOGIS
 * Affichage et modification du profil + réservations
 */

$page_title = "Mon Profil";
include 'includes/header.php';

// Vérification de la connexion
if (!isLoggedIn()) {
    redirect('connexion.php', 'Veuillez vous connecter', 'warning');
}

$user_id = $_SESSION['user_id'];

// Récupération des informations de l'utilisateur
$sql_user = "SELECT * FROM users WHERE id = ?";
$user = fetchOne($sql_user, [$user_id]);

// Récupération des réservations (pour les locataires)
$reservations = [];
if (!isProprietaire()) {
    $sql_reservations = "SELECT r.*, l.titre, l.quartier, l.ville, l.photo_principale,
                         u.nom as proprio_nom, u.prenom as proprio_prenom
                         FROM reservations r
                         JOIN logements l ON r.logement_id = l.id
                         JOIN users u ON l.proprietaire_id = u.id
                         WHERE r.locataire_id = ?
                         ORDER BY r.date_debut DESC";
    $reservations = executeQuery($sql_reservations, [$user_id]);
}

// Traitement de la modification du profil
$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier_profil'])) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    
    // Validation
    if (empty($nom) || empty($prenom)) {
        $errors[] = "Le nom et le prénom sont obligatoires";
    }
    
    if (empty($telephone)) {
        $errors[] = "Le téléphone est obligatoire";
    }
    
    // Mise à jour si pas d'erreurs
    if (empty($errors)) {
        $sql_update = "UPDATE users SET nom = ?, prenom = ?, telephone = ?, ville = ?, adresse = ? WHERE id = ?";
        $result = executeUpdate($sql_update, [$nom, $prenom, $telephone, $ville, $adresse, $user_id]);
        
        if ($result) {
            $success = true;
            $_SESSION['nom'] = $nom;
            $_SESSION['prenom'] = $prenom;
            $user = fetchOne($sql_user, [$user_id]); // Rafraîchir les données
        }
    }
}
?>

<section class="p-lg">
    <div class="container">
        <h1 class="mb-lg">Mon Profil</h1>
        
        <?php if ($success): ?>
            <div class="message-success mb-md">
                ✓ Votre profil a été mis à jour avec succès !
            </div>
        <?php endif; ?>
        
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
        
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: var(--spacing-lg);">
            <!-- Carte du profil -->
            <div>
                <div class="card mb-md">
                    <div class="card-content" style="text-align: center;">
                        <div style="width: 100px; height: 100px; margin: 0 auto 16px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color), var(--dark-green)); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px; font-weight: bold;">
                            <?php echo substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1); ?>
                        </div>
                        
                        <h2><?php echo secure($user['prenom'] . ' ' . $user['nom']); ?></h2>
                        <p style="color: #777; margin-bottom: 16px;">
                            <?php echo $user['type_utilisateur'] === 'proprietaire' ? 'Propriétaire' : 'Locataire'; ?>
                        </p>
                        
                        <?php if ($user['statut_verification'] === 'verifie'): ?>
                            <span class="badge badge-success">✓ Compte vérifié</span>
                        <?php else: ?>
                            <span class="badge badge-warning">En attente de vérification</span>
                        <?php endif; ?>
                        
                        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color); text-align: left;">
                            <p style="margin-bottom: 8px; font-size: 14px;"><strong>Email:</strong><br><?php echo secure($user['email']); ?></p>
                            <p style="margin-bottom: 8px; font-size: 14px;"><strong>Téléphone:</strong><br><?php echo secure($user['telephone']); ?></p>
                            <?php if ($user['ville']): ?>
                                <p style="font-size: 14px;"><strong>Ville:</strong><br><?php echo secure($user['ville']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Formulaire de modification et réservations -->
            <div>
                <!-- Formulaire de modification -->
                <div class="card mb-lg">
                    <div class="card-content">
                        <h2 class="mb-md">Modifier mes Informations</h2>
                        
                        <form method="POST" action="">
                            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="form-group">
                                    <label for="nom">Nom *</label>
                                    <input type="text" id="nom" name="nom" 
                                           value="<?php echo secure($user['nom']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="prenom">Prénom *</label>
                                    <input type="text" id="prenom" name="prenom" 
                                           value="<?php echo secure($user['prenom']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="telephone">Téléphone *</label>
                                <input type="tel" id="telephone" name="telephone" 
                                       value="<?php echo secure($user['telephone']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="ville">Ville</label>
                                <select id="ville" name="ville">
                                    <option value="">Sélectionnez une ville</option>
                                    <?php foreach (getVillesSenegal() as $ville): ?>
                                        <option value="<?php echo secure($ville); ?>"
                                                <?php echo $user['ville'] === $ville ? 'selected' : ''; ?>>
                                            <?php echo secure($ville); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="adresse">Adresse</label>
                                <input type="text" id="adresse" name="adresse" 
                                       value="<?php echo secure($user['adresse']); ?>">
                            </div>
                            
                            <button type="submit" name="modifier_profil" class="btn btn-primary">
                                Enregistrer les Modifications
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Réservations (pour locataires) -->
                <?php if (!isProprietaire()): ?>
                    <div class="card">
                        <div class="card-content">
                            <h2 class="mb-md">Mes Réservations</h2>
                            
                            <?php if (!empty($reservations)): ?>
                                <div style="display: flex; flex-direction: column; gap: 16px;">
                                    <?php foreach ($reservations as $reservation): ?>
                                        <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 16px;">
                                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                                <div>
                                                    <h3 style="margin-bottom: 4px;"><?php echo secure($reservation['titre']); ?></h3>
                                                    <p style="color: #777; font-size: 14px;">
                                                        📍 <?php echo secure($reservation['quartier']); ?>, <?php echo secure($reservation['ville']); ?>
                                                    </p>
                                                </div>
                                                <?php
                                                $badge_class = [
                                                    'en_attente' => 'badge-warning',
                                                    'confirmee' => 'badge-success',
                                                    'annulee' => 'badge-danger',
                                                    'terminee' => 'badge-info'
                                                ];
                                                $statut_text = [
                                                    'en_attente' => 'En attente',
                                                    'confirmee' => 'Confirmée',
                                                    'annulee' => 'Annulée',
                                                    'terminee' => 'Terminée'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $badge_class[$reservation['statut']]; ?>">
                                                    <?php echo $statut_text[$reservation['statut']]; ?>
                                                </span>
                                            </div>
                                            
                                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 12px; font-size: 14px;">
                                                <div>
                                                    <strong>Arrivée:</strong><br>
                                                    <?php echo formatDate($reservation['date_debut']); ?>
                                                </div>
                                                <div>
                                                    <strong>Départ:</strong><br>
                                                    <?php echo formatDate($reservation['date_fin']); ?>
                                                </div>
                                                <div>
                                                    <strong>Total:</strong><br>
                                                    <?php echo formatPrice($reservation['prix_total']); ?>
                                                </div>
                                            </div>
                                            
                                            <div style="display: flex; gap: 8px;">
                                                <a href="logement.php?id=<?php echo $reservation['logement_id']; ?>" 
                                                   class="btn btn-sm btn-outline">
                                                    Voir le logement
                                                </a>
                                                <?php if ($reservation['statut'] === 'terminee'): ?>
                                                    <a href="#" class="btn btn-sm btn-primary">
                                                        Laisser un avis
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div style="text-align: center; padding: 40px; color: #777;">
                                    <div style="font-size: 64px; margin-bottom: 16px;">📅</div>
                                    <h3>Aucune réservation</h3>
                                    <p style="margin-bottom: 24px;">Vous n'avez pas encore effectué de réservation</p>
                                    <a href="recherche.php" class="btn btn-primary">
                                        Rechercher un logement
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>