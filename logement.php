<?php
/**
 * PAGE DÉTAIL D'UN LOGEMENT - SUNU-LOGIS
 * Affiche toutes les informations d'un logement spécifique
 */

$page_title = "Détails du logement";
include 'includes/header.php';

// Récupération de l'ID du logement
$logement_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($logement_id <= 0) {
    redirect('recherche.php', 'Logement non trouvé', 'error');
}

// Récupération des informations du logement
$sql = "SELECT l.*, u.nom, u.prenom, u.email, u.telephone, u.photo_profil
        FROM logements l
        JOIN users u ON l.proprietaire_id = u.id
        WHERE l.id = ? AND l.actif = 1";
$logement = fetchOne($sql, [$logement_id]);

if (!$logement) {
    redirect('recherche.php', 'Logement non trouvé', 'error');
}

// Incrémentation du nombre de vues
$sql_update_vues = "UPDATE logements SET nombre_vues = nombre_vues + 1 WHERE id = ?";
executeUpdate($sql_update_vues, [$logement_id]);

// Récupération des photos du logement
$sql_photos = "SELECT * FROM photos_logements WHERE logement_id = ? ORDER BY ordre_affichage ASC";
$photos = executeQuery($sql_photos, [$logement_id]);

// Récupération des avis
$sql_avis = "SELECT a.*, u.nom, u.prenom, u.photo_profil
             FROM avis a
             JOIN users u ON a.locataire_id = u.id
             WHERE a.logement_id = ? AND a.statut = 'publie'
             ORDER BY a.date_avis DESC
             LIMIT 10";
$avis = executeQuery($sql_avis, [$logement_id]);

// Décodage des équipements JSON
$equipements = json_decode($logement['equipements'], true) ?? [];
$equipements_disponibles = getEquipements();

$page_title = $logement['titre'];
?>

<section style="padding: var(--spacing-lg) 0;">
    <div class="container">
        <!-- Titre et localisation -->
        <div class="mb-md">
            <h1><?php echo secure($logement['titre']); ?></h1>
            <p style="color: #777; font-size: 18px; display: flex; align-items: center; gap: 12px; margin-top: 8px;">
                <span>📍 <?php echo secure($logement['quartier']); ?>, <?php echo secure($logement['ville']); ?></span>
                <?php if ($logement['nombre_avis'] > 0): ?>
                    <span>⭐ <?php echo number_format($logement['note_moyenne'], 1); ?> (<?php echo $logement['nombre_avis']; ?> avis)</span>
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Galerie photos -->
        <?php if (!empty($photos)): ?>
            <div class="photos-gallery mb-lg">
                <div class="main-photo">
                    <img src="<?php echo secure($photos[0]['chemin_photo']); ?>" 
                         alt="<?php echo secure($logement['titre']); ?>"
                         id="main-image">
                </div>
                <?php if (count($photos) > 1): ?>
                    <div class="thumbnails">
                        <?php foreach ($photos as $index => $photo): ?>
                            <img src="<?php echo secure($photo['chemin_photo']); ?>" 
                                 alt="Photo <?php echo $index + 1; ?>"
                                 class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                                 onclick="changeMainImage('<?php echo secure($photo['chemin_photo']); ?>', this)">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="mb-lg" style="background: linear-gradient(135deg, var(--primary-color), var(--dark-green)); height: 400px; border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; color: white; font-size: 80px;">
                🏠
            </div>
        <?php endif; ?>
        
        <!-- Contenu principal en 2 colonnes -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: var(--spacing-lg); align-items: start;">
            <!-- Colonne de gauche: Informations détaillées -->
            <div>
                <!-- Type et caractéristiques -->
                <div class="card mb-md">
                    <div class="card-content">
                        <h2 style="margin-bottom: 20px;">Caractéristiques</h2>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px;">
                            <div>
                                <div style="font-weight: 600; margin-bottom: 4px;">Type</div>
                                <div style="color: #777;"><?php echo ucfirst($logement['type_logement']); ?></div>
                            </div>
                            <div>
                                <div style="font-weight: 600; margin-bottom: 4px;">Chambres</div>
                                <div style="color: #777;">🛏️ <?php echo $logement['nombre_chambres']; ?></div>
                            </div>
                            <div>
                                <div style="font-weight: 600; margin-bottom: 4px;">Salles de bain</div>
                                <div style="color: #777;">🚿 <?php echo $logement['nombre_salles_bain']; ?></div>
                            </div>
                            <div>
                                <div style="font-weight: 600; margin-bottom: 4px;">Capacité</div>
                                <div style="color: #777;">👥 <?php echo $logement['capacite_personnes']; ?> personnes</div>
                            </div>
                            <?php if ($logement['surface_m2']): ?>
                                <div>
                                    <div style="font-weight: 600; margin-bottom: 4px;">Surface</div>
                                    <div style="color: #777;">📐 <?php echo $logement['surface_m2']; ?> m²</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Description -->
                <div class="card mb-md">
                    <div class="card-content">
                        <h2 style="margin-bottom: 16px;">Description</h2>
                        <p style="color: #555; line-height: 1.8; white-space: pre-line;">
                            <?php echo secure($logement['description']); ?>
                        </p>
                    </div>
                </div>
                
                <!-- Équipements -->
                <?php if (!empty($equipements)): ?>
                    <div class="card mb-md">
                        <div class="card-content">
                            <h2 style="margin-bottom: 16px;">Équipements et Services</h2>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px;">
                                <?php foreach ($equipements as $equipement): ?>
                                    <?php if (isset($equipements_disponibles[$equipement])): ?>
                                        <div style="display: flex; align-items: center; gap: 8px; padding: 8px; background-color: var(--light-green); border-radius: var(--radius-sm);">
                                            <span>✓</span>
                                            <span><?php echo $equipements_disponibles[$equipement]; ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Règles du logement -->
                <?php if ($logement['regles_logement']): ?>
                    <div class="card mb-md">
                        <div class="card-content">
                            <h2 style="margin-bottom: 16px;">Règles du Logement</h2>
                            <p style="color: #555; line-height: 1.8; white-space: pre-line;">
                                <?php echo secure($logement['regles_logement']); ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Localisation -->
                <div class="card mb-md">
                    <div class="card-content">
                        <h2 style="margin-bottom: 16px;">Localisation</h2>
                        <p style="font-size: 18px; color: #555;">
                            <strong>Adresse:</strong><br>
                            <?php echo secure($logement['adresse']); ?><br>
                            <?php echo secure($logement['quartier']); ?>, <?php echo secure($logement['ville']); ?>
                        </p>
                    </div>
                </div>
                
                <!-- Avis des locataires -->
                <?php if (!empty($avis)): ?>
                    <div class="card mb-md">
                        <div class="card-content">
                            <h2 style="margin-bottom: 20px;">
                                Avis des Locataires (<?php echo count($avis); ?>)
                            </h2>
                            
                            <?php foreach ($avis as $avis_item): ?>
                                <div style="padding: 16px; border-bottom: 1px solid var(--border-color); margin-bottom: 16px;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                        <div>
                                            <strong><?php echo secure($avis_item['prenom']) . ' ' . substr($avis_item['nom'], 0, 1); ?>.</strong>
                                            <div style="color: #777; font-size: 14px; margin-top: 4px;">
                                                <?php echo formatDate($avis_item['date_avis']); ?>
                                            </div>
                                        </div>
                                        <div class="rating">
                                            <?php 
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo $i <= $avis_item['note'] ? '⭐' : '☆';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($avis_item['commentaire']): ?>
                                        <p style="color: #555; line-height: 1.6;">
                                            <?php echo secure($avis_item['commentaire']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if ($avis_item['proprete'] || $avis_item['communication']): ?>
                                        <div style="display: flex; gap: 20px; margin-top: 12px; font-size: 14px; color: #777;">
                                            <?php if ($avis_item['proprete']): ?>
                                                <span>Propreté: <?php echo $avis_item['proprete']; ?>/5</span>
                                            <?php endif; ?>
                                            <?php if ($avis_item['communication']): ?>
                                                <span>Communication: <?php echo $avis_item['communication']; ?>/5</span>
                                            <?php endif; ?>
                                            <?php if ($avis_item['emplacement']): ?>
                                                <span>Emplacement: <?php echo $avis_item['emplacement']; ?>/5</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Colonne de droite: Réservation et propriétaire -->
            <div style="position: sticky; top: 100px;">
                <!-- Carte de réservation -->
                <div class="card mb-md">
                    <div class="card-content">
                        <div style="font-size: 28px; font-weight: 700; color: var(--primary-color); margin-bottom: 8px;">
                            <?php echo formatPrice($logement['prix_journalier']); ?>
                            <span style="font-size: 16px; font-weight: normal; color: #777;">/jour</span>
                        </div>
                        
                        <?php if ($logement['prix_mensuel']): ?>
                            <div style="font-size: 18px; color: #777; margin-bottom: 20px;">
                                <?php echo formatPrice($logement['prix_mensuel']); ?>/mois
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isLoggedIn() && !isProprietaire()): ?>
                            <a href="reservation.php?logement_id=<?php echo $logement['id']; ?>" 
                               class="btn btn-primary btn-lg btn-block">
                                Réserver Maintenant
                            </a>
                        <?php elseif (!isLoggedIn()): ?>
                            <a href="connexion.php" class="btn btn-primary btn-lg btn-block">
                                Connectez-vous pour réserver
                            </a>
                        <?php else: ?>
                            <p style="text-align: center; color: #777; padding: 20px;">
                                Vous ne pouvez pas réserver votre propre logement
                            </p>
                        <?php endif; ?>
                        
                        <p style="text-align: center; margin-top: 12px; font-size: 14px; color: #777;">
                            Paiement sécurisé · Annulation gratuite
                        </p>
                    </div>
                </div>
                
                <!-- Carte du propriétaire -->
                <div class="card">
                    <div class="card-content">
                        <h3 style="margin-bottom: 16px;">Propriétaire</h3>
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                            <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color), var(--dark-green)); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; font-weight: bold;">
                                <?php echo substr($logement['prenom'], 0, 1) . substr($logement['nom'], 0, 1); ?>
                            </div>
                            <div>
                                <div style="font-weight: 600; font-size: 18px;">
                                    <?php echo secure($logement['prenom'] . ' ' . $logement['nom']); ?>
                                </div>
                                <div style="color: #777; font-size: 14px;">
                                    <span class="badge badge-success">✓ Vérifié</span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (isLoggedIn()): ?>
                            <a href="#" class="btn btn-outline btn-block">
                                Contacter le Propriétaire
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Styles pour la galerie photos */
.photos-gallery {
    display: grid;
    gap: 12px;
}

.main-photo {
    width: 100%;
    height: 500px;
    border-radius: var(--radius-lg);
    overflow: hidden;
}

.main-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.thumbnails {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 12px;
}

.thumbnail {
    width: 100%;
    height: 100px;
    object-fit: cover;
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: all 0.3s ease;
    border: 3px solid transparent;
}

.thumbnail:hover {
    border-color: var(--primary-color);
    transform: scale(1.05);
}

.thumbnail.active {
    border-color: var(--primary-color);
}

@media (max-width: 968px) {
    .container > div {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
// Fonction pour changer l'image principale de la galerie
function changeMainImage(src, thumbnail) {
    document.getElementById('main-image').src = src;
    
    // Retirer la classe active de toutes les miniatures
    document.querySelectorAll('.thumbnail').forEach(function(thumb) {
        thumb.classList.remove('active');
    });
    
    // Ajouter la classe active à la miniature cliquée
    thumbnail.classList.add('active');
}
</script>

<?php include 'includes/footer.php'; ?>