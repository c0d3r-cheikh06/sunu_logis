<?php
/**
 * MES LOGEMENTS - SUNU-LOGIS
 * Liste et gestion de tous les logements du propriétaire
 */

$page_title = "Mes Logements";
$extra_css = '<link rel="stylesheet" href="/css/proprietaire.css">';
include '../includes/header.php';

// Vérification de la connexion et du type d'utilisateur
if (!isLoggedIn() || !isProprietaire()) {
    redirect('../index.php', 'Accès non autorisé', 'error');
}

$proprietaire_id = $_SESSION['user_id'];

// Gestion de la suppression d'un logement
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    $logement_id = (int)$_GET['id'];
    
    // Vérifier que le logement appartient bien au propriétaire
    $sql_check = "SELECT id FROM logements WHERE id = ? AND proprietaire_id = ?";
    $logement = fetchOne($sql_check, [$logement_id, $proprietaire_id]);
    
    if ($logement) {
        // Soft delete - on marque comme inactif
        $sql_delete = "UPDATE logements SET actif = 0 WHERE id = ?";
        if (executeUpdate($sql_delete, [$logement_id])) {
            redirect('mes-logements.php', 'Logement supprimé avec succès', 'success');
        }
    }
}

// Gestion du changement de statut
if (isset($_GET['action']) && $_GET['action'] === 'changer_statut' && isset($_GET['id']) && isset($_GET['statut'])) {
    $logement_id = (int)$_GET['id'];
    $nouveau_statut = $_GET['statut'];
    
    $statuts_valides = ['disponible', 'loue', 'maintenance', 'inactif'];
    
    if (in_array($nouveau_statut, $statuts_valides)) {
        $sql_check = "SELECT id FROM logements WHERE id = ? AND proprietaire_id = ?";
        $logement = fetchOne($sql_check, [$logement_id, $proprietaire_id]);
        
        if ($logement) {
            $sql_update = "UPDATE logements SET statut = ? WHERE id = ?";
            if (executeUpdate($sql_update, [$nouveau_statut, $logement_id])) {
                redirect('mes-logements.php', 'Statut mis à jour', 'success');
            }
        }
    }
}

// Récupération de tous les logements
$sql_logements = "SELECT l.*, 
                  (SELECT COUNT(*) FROM reservations WHERE logement_id = l.id AND statut IN ('confirmee', 'en_attente')) as nombre_reservations,
                  (SELECT chemin_photo FROM photos_logements WHERE logement_id = l.id ORDER BY ordre_affichage ASC LIMIT 1) as photo_principale
                  FROM logements l
                  WHERE l.proprietaire_id = ?
                  ORDER BY l.actif DESC, l.date_creation DESC";
$logements = executeQuery($sql_logements, [$proprietaire_id]);

// Filtrage
$filtre_statut = $_GET['filtre_statut'] ?? 'tous';
$filtre_type = $_GET['filtre_type'] ?? 'tous';

if ($filtre_statut !== 'tous') {
    $logements = array_filter($logements, function($l) use ($filtre_statut) {
        return $l['statut'] === $filtre_statut;
    });
}

if ($filtre_type !== 'tous') {
    $logements = array_filter($logements, function($l) use ($filtre_type) {
        return $l['type_logement'] === $filtre_type;
    });
}
?>

<section class="p-lg" style="background-color: var(--bg-light);">
    <div class="container">
        <!-- En-tête -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-lg);">
            <div>
                <h1>Mes Logements</h1>
                <p style="color: #777; margin-top: 8px;">
                    <?php echo count($logements); ?> logement<?php echo count($logements) > 1 ? 's' : ''; ?> au total
                </p>
            </div>
            <a href="ajouter-logement.php" class="btn btn-primary btn-lg">
                + Ajouter un Logement
            </a>
        </div>
        
        <!-- Filtres -->
        <div class="card mb-md">
            <div class="card-content">
                <form method="GET" action="" style="display: flex; gap: 16px; align-items: end;">
                    <div class="form-group" style="flex: 1; margin: 0;">
                        <label>Filtrer par statut</label>
                        <select name="filtre_statut" onchange="this.form.submit()">
                            <option value="tous" <?php echo $filtre_statut === 'tous' ? 'selected' : ''; ?>>Tous les statuts</option>
                            <option value="disponible" <?php echo $filtre_statut === 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                            <option value="loue" <?php echo $filtre_statut === 'loue' ? 'selected' : ''; ?>>Loué</option>
                            <option value="maintenance" <?php echo $filtre_statut === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="inactif" <?php echo $filtre_statut === 'inactif' ? 'selected' : ''; ?>>Inactif</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="flex: 1; margin: 0;">
                        <label>Filtrer par type</label>
                        <select name="filtre_type" onchange="this.form.submit()">
                            <option value="tous" <?php echo $filtre_type === 'tous' ? 'selected' : ''; ?>>Tous les types</option>
                            <option value="studio" <?php echo $filtre_type === 'studio' ? 'selected' : ''; ?>>Studio</option>
                            <option value="appartement" <?php echo $filtre_type === 'appartement' ? 'selected' : ''; ?>>Appartement</option>
                            <option value="maison" <?php echo $filtre_type === 'maison' ? 'selected' : ''; ?>>Maison</option>
                            <option value="villa" <?php echo $filtre_type === 'villa' ? 'selected' : ''; ?>>Villa</option>
                            <option value="chambre" <?php echo $filtre_type === 'chambre' ? 'selected' : ''; ?>>Chambre</option>
                        </select>
                    </div>
                    
                    <?php if ($filtre_statut !== 'tous' || $filtre_type !== 'tous'): ?>
                        <a href="mes-logements.php" class="btn btn-outline">Réinitialiser</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <!-- Liste des logements -->
        <?php if (!empty($logements)): ?>
            <div style="display: grid; gap: var(--spacing-md);">
                <?php foreach ($logements as $logement): ?>
                    <div class="card" style="opacity: <?php echo $logement['actif'] ? '1' : '0.6'; ?>">
                        <div class="card-content">
                            <div style="display: grid; grid-template-columns: 200px 1fr auto; gap: var(--spacing-md); align-items: center;">
                                <!-- Image -->
                                <div style="width: 200px; height: 150px; border-radius: var(--radius-md); overflow: hidden; background-color: var(--bg-light);">
                                    <?php if ($logement['photo_principale']): ?>
                                        <img src="<?php echo secure($logement['photo_principale']); ?>" 
                                             alt="<?php echo secure($logement['titre']); ?>"
                                             style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 100%; height: 100%; background: linear-gradient(135deg, var(--primary-color), var(--dark-green)); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                                            🏠
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Informations -->
                                <div>
                                    <h3 style="margin-bottom: 8px;">
                                        <?php echo secure($logement['titre']); ?>
                                        <?php if (!$logement['actif']): ?>
                                            <span class="badge badge-danger" style="margin-left: 8px;">Supprimé</span>
                                        <?php endif; ?>
                                    </h3>
                                    
                                    <p style="color: #777; font-size: 14px; margin-bottom: 8px;">
                                        📍 <?php echo secure($logement['quartier']); ?>, <?php echo secure($logement['ville']); ?>
                                    </p>
                                    
                                    <div style="display: flex; gap: 16px; margin-bottom: 8px; font-size: 14px; color: #555;">
                                        <span><?php echo ucfirst($logement['type_logement']); ?></span>
                                        <span>•</span>
                                        <span>🛏️ <?php echo $logement['nombre_chambres']; ?> ch.</span>
                                        <span>•</span>
                                        <span>👥 <?php echo $logement['capacite_personnes']; ?> pers.</span>
                                    </div>
                                    
                                    <div style="display: flex; gap: 24px; margin-top: 12px;">
                                        <div>
                                            <span style="font-weight: 600; color: var(--primary-color); font-size: 18px;">
                                                <?php echo formatPrice($logement['prix_journalier']); ?>
                                            </span>
                                            <span style="font-size: 14px; color: #777;">/jour</span>
                                        </div>
                                        
                                        <div style="font-size: 14px; color: #777;">
                                            <strong>Vues:</strong> <?php echo number_format($logement['nombre_vues']); ?>
                                        </div>
                                        
                                        <div style="font-size: 14px; color: #777;">
                                            <strong>Réservations:</strong> <?php echo $logement['nombre_reservations']; ?>
                                        </div>
                                        
                                        <?php if ($logement['nombre_avis'] > 0): ?>
                                            <div style="font-size: 14px; color: #777;">
                                                <strong>Note:</strong> ⭐ <?php echo number_format($logement['note_moyenne'], 1); ?> (<?php echo $logement['nombre_avis']; ?>)
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div style="margin-top: 12px;">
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
                                </div>
                                
                                <!-- Actions -->
                                <div style="display: flex; flex-direction: column; gap: 8px; min-width: 150px;">
                                    <a href="../logement.php?id=<?php echo $logement['id']; ?>" 
                                       class="btn btn-sm btn-outline" target="_blank">
                                        👁️ Voir
                                    </a>
                                    
                                    <a href="modifier-logement.php?id=<?php echo $logement['id']; ?>" 
                                       class="btn btn-sm btn-primary">
                                        ✏️ Modifier
                                    </a>
                                    
                                    <!-- Menu déroulant pour changer le statut -->
                                    <select onchange="if(this.value) window.location.href='mes-logements.php?action=changer_statut&id=<?php echo $logement['id']; ?>&statut=' + this.value" 
                                            class="btn btn-sm" style="padding: 8px; cursor: pointer;">
                                        <option value="">Changer statut</option>
                                        <option value="disponible">Disponible</option>
                                        <option value="loue">Loué</option>
                                        <option value="maintenance">Maintenance</option>
                                        <option value="inactif">Inactif</option>
                                    </select>
                                    
                                    <?php if ($logement['actif']): ?>
                                        <a href="mes-logements.php?action=supprimer&id=<?php echo $logement['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce logement ?')">
                                            🗑️ Supprimer
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-content" style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 80px; margin-bottom: 20px;">🏠</div>
                    <h2>Aucun logement trouvé</h2>
                    <p style="color: #777; margin: 16px 0 32px;">
                        <?php if ($filtre_statut !== 'tous' || $filtre_type !== 'tous'): ?>
                            Aucun logement ne correspond à ces filtres.
                        <?php else: ?>
                            Vous n'avez pas encore ajouté de logement.
                        <?php endif; ?>
                    </p>
                    <a href="ajouter-logement.php" class="btn btn-primary btn-lg">
                        + Ajouter mon Premier Logement
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '/sunu_logis/includes/footer.php'; ?>