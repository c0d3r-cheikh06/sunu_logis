<?php
/**
 * TABLEAU DE BORD PROPRIÉTAIRE - SUNU-LOGIS
 * Vue d'ensemble pour les propriétaires
 */

$page_title = "Tableau de Bord Propriétaire";
$extra_css = '<link rel="stylesheet" href="/css/proprietaire.css">';
include '../includes/header.php';

// Vérification de la connexion et du type d'utilisateur
if (!isLoggedIn() || !isProprietaire()) {
    redirect('../index.php', 'Accès non autorisé', 'error');
}

$proprietaire_id = $_SESSION['user_id'];

// Récupération des statistiques
$sql_stats = "SELECT 
    COUNT(*) as total_logements,
    SUM(CASE WHEN statut = 'disponible' THEN 1 ELSE 0 END) as logements_disponibles,
    SUM(CASE WHEN statut = 'loue' THEN 1 ELSE 0 END) as logements_loues,
    SUM(nombre_vues) as total_vues,
    AVG(note_moyenne) as note_moyenne_globale
    FROM logements 
    WHERE proprietaire_id = ? AND actif = 1";
$stats = fetchOne($sql_stats, [$proprietaire_id]);

// Récupération des réservations récentes
$sql_reservations = "SELECT r.*, l.titre as logement_titre, u.nom, u.prenom, u.email, u.telephone
                      FROM reservations r
                      JOIN logements l ON r.logement_id = l.id
                      JOIN users u ON r.locataire_id = u.id
                      WHERE l.proprietaire_id = ?
                      ORDER BY r.date_reservation DESC
                      LIMIT 10";
$reservations_recentes = executeQuery($sql_reservations, [$proprietaire_id]);

// Récupération des logements
$sql_logements = "SELECT l.*, 
                  (SELECT COUNT(*) FROM reservations WHERE logement_id = l.id AND statut IN ('confirmee', 'en_attente')) as nombre_reservations
                  FROM logements l
                  WHERE l.proprietaire_id = ? AND l.actif = 1
                  ORDER BY l.date_creation DESC";
$logements = executeQuery($sql_logements, [$proprietaire_id]);
?>

<section class="p-lg" style="background-color: var(--bg-light);">
    <div class="container">
        <!-- En-tête -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-lg);">
            <div>
                <h1>Tableau de Bord</h1>
                <p style="color: #777; margin-top: 8px;">
                    Bienvenue <?php echo secure($_SESSION['prenom']); ?> !
                </p>
            </div>
            <a href="ajouter-logement.php" class="btn btn-primary btn-lg">
                + Ajouter un Logement
            </a>
        </div>
        
        <!-- Statistiques en cartes -->
        <div class="stats-grid mb-lg">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #00A551, #007A3D);">🏠</div>
                <div class="stat-content">
                    <div class="stat-label">Total Logements</div>
                    <div class="stat-value"><?php echo $stats['total_logements'] ?? 0; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #28A745, #1E7E34);">✓</div>
                <div class="stat-content">
                    <div class="stat-label">Disponibles</div>
                    <div class="stat-value"><?php echo $stats['logements_disponibles'] ?? 0; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #FFC107, #FF9800);">📅</div>
                <div class="stat-content">
                    <div class="stat-label">Loués</div>
                    <div class="stat-value"><?php echo $stats['logements_loues'] ?? 0; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #17A2B8, #117A8B);">👁️</div>
                <div class="stat-content">
                    <div class="stat-label">Vues Totales</div>
                    <div class="stat-value"><?php echo number_format($stats['total_vues'] ?? 0); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Section des réservations récentes -->
        <?php if (!empty($reservations_recentes)): ?>
        <div class="card mb-lg">
            <div class="card-content">
                <h2 class="mb-md">Réservations Récentes</h2>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Logement</th>
                                <th>Locataire</th>
                                <th>Dates</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations_recentes as $reservation): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo secure($reservation['logement_titre']); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo secure($reservation['prenom'] . ' ' . $reservation['nom']); ?><br>
                                        <small style="color: #777;"><?php echo secure($reservation['email']); ?></small>
                                    </td>
                                    <td>
                                        <?php echo formatDate($reservation['date_debut']); ?><br>
                                        au <?php echo formatDate($reservation['date_fin']); ?>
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
                                        <a href="reservations.php?id=<?php echo $reservation['id']; ?>" class="btn btn-sm btn-outline">
                                            Voir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="text-center mt-md">
                    <a href="reservations.php" class="btn btn-outline">
                        Voir toutes les réservations
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Section des logements -->
        <div class="card">
            <div class="card-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
                    <h2>Mes Logements</h2>
                    <a href="mes-logements.php" class="btn btn-outline">
                        Gérer mes logements
                    </a>
                </div>
                
                <?php if (!empty($logements)): ?>
                    <div class="logements-list">
                        <?php foreach ($logements as $logement): ?>
                            <div class="logement-item">
                                <div class="logement-icon">🏠</div>
                                <div class="logement-info">
                                    <h3><?php echo secure($logement['titre']); ?></h3>
                                    <p style="color: #777; font-size: 14px;">
                                        <?php echo secure($logement['quartier']); ?>, <?php echo secure($logement['ville']); ?>
                                    </p>
                                </div>
                                <div class="logement-stats">
                                    <div class="logement-stat">
                                        <span class="stat-value"><?php echo $logement['nombre_vues']; ?></span>
                                        <span class="stat-label">Vues</span>
                                    </div>
                                    <div class="logement-stat">
                                        <span class="stat-value"><?php echo $logement['nombre_reservations']; ?></span>
                                        <span class="stat-label">Réservations</span>
                                    </div>
                                </div>
                                <div class="logement-status">
                                    <?php
                                    $status_class = [
                                        'disponible' => 'badge-success',
                                        'loue' => 'badge-warning',
                                        'maintenance' => 'badge-info',
                                        'inactif' => 'badge-danger'
                                    ];
                                    $status_text = [
                                        'disponible' => 'Disponible',
                                        'loue' => 'Loué',
                                        'maintenance' => 'Maintenance',
                                        'inactif' => 'Inactif'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $status_class[$logement['statut']]; ?>">
                                        <?php echo $status_text[$logement['statut']]; ?>
                                    </span>
                                </div>
                                <div class="logement-actions">
                                    <a href="../logement.php?id=<?php echo $logement['id']; ?>" class="btn btn-sm btn-outline" target="_blank">
                                        Voir
                                    </a>
                                    <a href="modifier-logement.php?id=<?php echo $logement['id']; ?>" class="btn btn-sm btn-primary">
                                        Modifier
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #777;">
                        <div style="font-size: 64px; margin-bottom: 16px;">🏠</div>
                        <h3>Aucun logement ajouté</h3>
                        <p style="margin-bottom: 24px;">Commencez par ajouter votre premier logement</p>
                        <a href="ajouter-logement.php" class="btn btn-primary btn-lg">
                            + Ajouter un Logement
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>