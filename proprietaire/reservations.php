<?php
/**
 * GESTION DES RÉSERVATIONS - SUNU-LOGIS
 * Vue et gestion de toutes les réservations pour le propriétaire
 */

$page_title = "Mes Réservations";
$extra_css = '<link rel="stylesheet" href="/css/proprietaire.css">';
include '../includes/header.php';

// Vérification de la connexion et du type d'utilisateur
if (!isLoggedIn() || !isProprietaire()) {
    redirect('../index.php', 'Accès non autorisé', 'error');
}

$proprietaire_id = $_SESSION['user_id'];

// Gestion de l'action de confirmation/annulation
if (isset($_GET['action']) && isset($_GET['id'])) {
    $reservation_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    // Vérifier que la réservation concerne un logement du propriétaire
    $sql_check = "SELECT r.* FROM reservations r
                  JOIN logements l ON r.logement_id = l.id
                  WHERE r.id = ? AND l.proprietaire_id = ?";
    $reservation = fetchOne($sql_check, [$reservation_id, $proprietaire_id]);
    
    if ($reservation) {
        if ($action === 'confirmer' && $reservation['statut'] === 'en_attente') {
            $sql_update = "UPDATE reservations SET statut = 'confirmee' WHERE id = ?";
            if (executeUpdate($sql_update, [$reservation_id])) {
                redirect('reservations.php', 'Réservation confirmée avec succès', 'success');
            }
        } elseif ($action === 'annuler' && in_array($reservation['statut'], ['en_attente', 'confirmee'])) {
            $sql_update = "UPDATE reservations SET statut = 'annulee' WHERE id = ?";
            if (executeUpdate($sql_update, [$reservation_id])) {
                redirect('reservations.php', 'Réservation annulée', 'success');
            }
        }
    }
}

// Récupération de toutes les réservations
$sql_reservations = "SELECT r.*, 
                     l.titre as logement_titre, l.ville, l.quartier,
                     u.nom as locataire_nom, u.prenom as locataire_prenom, 
                     u.email as locataire_email, u.telephone as locataire_telephone
                     FROM reservations r
                     JOIN logements l ON r.logement_id = l.id
                     JOIN users u ON r.locataire_id = u.id
                     WHERE l.proprietaire_id = ?
                     ORDER BY 
                        CASE r.statut
                            WHEN 'en_attente' THEN 1
                            WHEN 'confirmee' THEN 2
                            WHEN 'terminee' THEN 3
                            WHEN 'annulee' THEN 4
                        END,
                        r.date_debut DESC";
$reservations = executeQuery($sql_reservations, [$proprietaire_id]);

// Filtrage
$filtre_statut = $_GET['filtre_statut'] ?? 'tous';
if ($filtre_statut !== 'tous') {
    $reservations = array_filter($reservations, function($r) use ($filtre_statut) {
        return $r['statut'] === $filtre_statut;
    });
}

// Statistiques
$stats = [
    'en_attente' => 0,
    'confirmee' => 0,
    'terminee' => 0,
    'annulee' => 0
];

foreach ($reservations as $reservation) {
    $stats[$reservation['statut']]++;
}
?>

<section class="p-lg" style="background-color: var(--bg-light);">
    <div class="container">
        <h1 class="mb-lg">Gestion des Réservations</h1>
        
        <!-- Statistiques -->
        <div class="stats-grid mb-lg">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #FFC107, #FF9800);">⏳</div>
                <div class="stat-content">
                    <div class="stat-label">En Attente</div>
                    <div class="stat-value"><?php echo $stats['en_attente']; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #28A745, #1E7E34);">✓</div>
                <div class="stat-content">
                    <div class="stat-label">Confirmées</div>
                    <div class="stat-value"><?php echo $stats['confirmee']; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #17A2B8, #117A8B);">📅</div>
                <div class="stat-content">
                    <div class="stat-label">Terminées</div>
                    <div class="stat-value"><?php echo $stats['terminee']; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #DC3545, #C82333);">✕</div>
                <div class="stat-content">
                    <div class="stat-label">Annulées</div>
                    <div class="stat-value"><?php echo $stats['annulee']; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Filtres -->
        <div class="card mb-md">
            <div class="card-content">
                <form method="GET" action="" style="display: flex; gap: 16px; align-items: end;">
                    <div class="form-group" style="flex: 1; margin: 0;">
                        <label>Filtrer par statut</label>
                        <select name="filtre_statut" onchange="this.form.submit()">
                            <option value="tous" <?php echo $filtre_statut === 'tous' ? 'selected' : ''; ?>>Toutes les réservations</option>
                            <option value="en_attente" <?php echo $filtre_statut === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                            <option value="confirmee" <?php echo $filtre_statut === 'confirmee' ? 'selected' : ''; ?>>Confirmées</option>
                            <option value="terminee" <?php echo $filtre_statut === 'terminee' ? 'selected' : ''; ?>>Terminées</option>
                            <option value="annulee" <?php echo $filtre_statut === 'annulee' ? 'selected' : ''; ?>>Annulées</option>
                        </select>
                    </div>
                    
                    <?php if ($filtre_statut !== 'tous'): ?>
                        <a href="reservations.php" class="btn btn-outline">Réinitialiser</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <!-- Liste des réservations -->
        <?php if (!empty($reservations)): ?>
            <div class="card">
                <div class="card-content">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Logement</th>
                                    <th>Locataire</th>
                                    <th>Dates</th>
                                    <th>Personnes</th>
                                    <th>Prix Total</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo secure($reservation['logement_titre']); ?></strong><br>
                                            <small style="color: #777;">
                                                <?php echo secure($reservation['quartier']); ?>, <?php echo secure($reservation['ville']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <strong><?php echo secure($reservation['locataire_prenom'] . ' ' . $reservation['locataire_nom']); ?></strong><br>
                                            <small style="color: #777;">
                                                📧 <?php echo secure($reservation['locataire_email']); ?><br>
                                                📱 <?php echo secure($reservation['locataire_telephone']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <strong>Du:</strong> <?php echo formatDate($reservation['date_debut']); ?><br>
                                            <strong>Au:</strong> <?php echo formatDate($reservation['date_fin']); ?><br>
                                            <small style="color: #777;">
                                                (<?php echo calculateDays($reservation['date_debut'], $reservation['date_fin']); ?> jours)
                                            </small>
                                        </td>
                                        <td style="text-align: center;">
                                            👥 <?php echo $reservation['nombre_personnes']; ?>
                                        </td>
                                        <td>
                                            <strong style="color: var(--primary-color);">
                                                <?php echo formatPrice($reservation['prix_total']); ?>
                                            </strong>
                                        </td>
                                        <td>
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
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 4px; flex-direction: column;">
                                                <?php if ($reservation['statut'] === 'en_attente'): ?>
                                                    <a href="reservations.php?action=confirmer&id=<?php echo $reservation['id']; ?>" 
                                                       class="btn btn-sm btn-success"
                                                       onclick="return confirm('Confirmer cette réservation ?')">
                                                        ✓ Confirmer
                                                    </a>
                                                    <a href="reservations.php?action=annuler&id=<?php echo $reservation['id']; ?>" 
                                                       class="btn btn-sm btn-danger"
                                                       onclick="return confirm('Annuler cette réservation ?')">
                                                        ✕ Refuser
                                                    </a>
                                                <?php elseif ($reservation['statut'] === 'confirmee'): ?>
                                                    <a href="reservations.php?action=annuler&id=<?php echo $reservation['id']; ?>" 
                                                       class="btn btn-sm btn-outline"
                                                       onclick="return confirm('Annuler cette réservation ?')">
                                                        Annuler
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="../logement.php?id=<?php echo $reservation['logement_id']; ?>" 
                                                   class="btn btn-sm btn-outline" target="_blank">
                                                    Voir logement
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Message du locataire -->
                                    <?php if (!empty($reservation['message_locataire'])): ?>
                                        <tr style="background-color: var(--bg-light);">
                                            <td colspan="7" style="padding: 12px;">
                                                <strong>Message du locataire:</strong><br>
                                                <em style="color: #555;"><?php echo nl2br(secure($reservation['message_locataire'])); ?></em>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-content" style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 80px; margin-bottom: 20px;">🗓</div>
                    <h2>Aucune réservation</h2>
                    <p style="color: #777; margin: 16px 0;">
                        <?php if ($filtre_statut !== 'tous'): ?>
                            Aucune réservation avec ce statut.
                        <?php else: ?>
                            Vous n'avez pas encore reçu de réservations pour vos logements.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>