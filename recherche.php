<?php
/**
 * PAGE DE RECHERCHE - SUNU-LOGIS
 * Recherche de logements avec filtres avancés
 */

$page_title = "Rechercher un logement";
$extra_css = '<link rel="stylesheet" href="/sunu_logis/css/recherche.css">';
include 'includes/header.php';

// Récupération des paramètres de recherche
$ville = $_GET['ville'] ?? '';
$quartier = $_GET['quartier'] ?? '';
$type_logement = $_GET['type_logement'] ?? '';
$budget_min = $_GET['budget_min'] ?? '';
$budget_max = $_GET['budget_max'] ?? '';
$nombre_chambres = $_GET['nombre_chambres'] ?? '';
$duree_sejour = $_GET['duree_sejour'] ?? '';
$equipements = $_GET['equipements'] ?? [];

// Construction de la requête SQL
$sql = "SELECT l.*, u.nom, u.prenom,
        (SELECT chemin_photo FROM photos_logements WHERE logement_id = l.id ORDER BY ordre_affichage ASC LIMIT 1) as photo
        FROM logements l
        JOIN users u ON l.proprietaire_id = u.id
        WHERE l.statut = 'disponible' AND l.actif = 1";

$params = [];

// Application des filtres
if (!empty($ville)) {
    $sql .= " AND l.ville = ?";
    $params[] = $ville;
}

if (!empty($quartier)) {
    $sql .= " AND l.quartier = ?";
    $params[] = $quartier;
}

if (!empty($type_logement)) {
    $sql .= " AND l.type_logement = ?";
    $params[] = $type_logement;
}

if (!empty($budget_min)) {
    $sql .= " AND l.prix_journalier >= ?";
    $params[] = $budget_min;
}

if (!empty($budget_max)) {
    $sql .= " AND l.prix_journalier <= ?";
    $params[] = $budget_max;
}

if (!empty($nombre_chambres)) {
    $sql .= " AND l.nombre_chambres >= ?";
    $params[] = $nombre_chambres;
}

if (!empty($duree_sejour) && $duree_sejour !== 'tous') {
    $sql .= " AND (l.duree_sejour_min = ? OR l.duree_sejour_min = 'tous')";
    $params[] = $duree_sejour;
}

// Filtrage par équipements
if (!empty($equipements) && is_array($equipements)) {
    foreach ($equipements as $equipement) {
        $sql .= " AND l.equipements LIKE ?";
        $params[] = '%"' . $equipement . '"%';
    }
}

// Tri par défaut
$sql .= " ORDER BY l.note_moyenne DESC, l.date_creation DESC";

// Exécution de la requête
$logements = executeQuery($sql, $params);
$nombre_resultats = count($logements);
?>

<section class="search-section">
    <div class="container-wide">
        <div class="search-layout">
            <!-- Sidebar des filtres -->
            <aside class="filters-sidebar">
                <div class="filters-header">
                    <h2>Filtres de Recherche</h2>
                </div>
                
                <form method="GET" action="recherche.php" class="filters-form">
                    <!-- Ville -->
                    <div class="filter-group">
                        <label>Ville</label>
                        <select name="ville" id="filter-ville">
                            <option value="">Toutes les villes</option>
                            <?php foreach (getVillesSenegal() as $v): ?>
                                <option value="<?php echo secure($v); ?>" 
                                        <?php echo $ville === $v ? 'selected' : ''; ?>>
                                    <?php echo secure($v); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Quartier (Dakar) -->
                    <?php if ($ville === 'Dakar'): ?>
                    <div class="filter-group">
                        <label>Quartier</label>
                        <select name="quartier">
                            <option value="">Tous les quartiers</option>
                            <?php foreach (getQuartiersDakar() as $q): ?>
                                <option value="<?php echo secure($q); ?>"
                                        <?php echo $quartier === $q ? 'selected' : ''; ?>>
                                    <?php echo secure($q); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Type de logement -->
                    <div class="filter-group">
                        <label>Type de logement</label>
                        <select name="type_logement">
                            <option value="">Tous les types</option>
                            <option value="studio" <?php echo $type_logement === 'studio' ? 'selected' : ''; ?>>Studio</option>
                            <option value="appartement" <?php echo $type_logement === 'appartement' ? 'selected' : ''; ?>>Appartement</option>
                            <option value="maison" <?php echo $type_logement === 'maison' ? 'selected' : ''; ?>>Maison</option>
                            <option value="villa" <?php echo $type_logement === 'villa' ? 'selected' : ''; ?>>Villa</option>
                            <option value="chambre" <?php echo $type_logement === 'chambre' ? 'selected' : ''; ?>>Chambre</option>
                        </select>
                    </div>
                    
                    <!-- Budget -->
                    <div class="filter-group">
                        <label>Budget (FCFA/jour)</label>
                        <div class="price-inputs">
                            <input type="number" name="budget_min" placeholder="Min" 
                                   value="<?php echo secure($budget_min); ?>" step="5000">
                            <span>-</span>
                            <input type="number" name="budget_max" placeholder="Max" 
                                   value="<?php echo secure($budget_max); ?>" step="5000">
                        </div>
                    </div>
                    
                    <!-- Nombre de chambres -->
                    <div class="filter-group">
                        <label>Nombre de chambres min.</label>
                        <select name="nombre_chambres">
                            <option value="">Peu importe</option>
                            <option value="1" <?php echo $nombre_chambres === '1' ? 'selected' : ''; ?>>1+</option>
                            <option value="2" <?php echo $nombre_chambres === '2' ? 'selected' : ''; ?>>2+</option>
                            <option value="3" <?php echo $nombre_chambres === '3' ? 'selected' : ''; ?>>3+</option>
                            <option value="4" <?php echo $nombre_chambres === '4' ? 'selected' : ''; ?>>4+</option>
                        </select>
                    </div>
                    
                    <!-- Durée de séjour -->
                    <div class="filter-group">
                        <label>Durée de séjour</label>
                        <select name="duree_sejour">
                            <option value="tous">Toutes durées</option>
                            <option value="court" <?php echo $duree_sejour === 'court' ? 'selected' : ''; ?>>Court séjour (- 1 semaine)</option>
                            <option value="moyen" <?php echo $duree_sejour === 'moyen' ? 'selected' : ''; ?>>Moyen séjour (1 sem. - 1 mois)</option>
                            <option value="long" <?php echo $duree_sejour === 'long' ? 'selected' : ''; ?>>Long séjour (+ 1 mois)</option>
                        </select>
                    </div>
                    
                    <!-- Équipements -->
                    <div class="filter-group">
                        <label>Équipements</label>
                        <div class="checkbox-group">
                            <?php 
                            $equipements_list = ['wifi' => 'Wi-Fi', 'climatisation' => 'Climatisation', 
                                               'parking' => 'Parking', 'cuisine_equipee' => 'Cuisine équipée',
                                               'piscine' => 'Piscine', 'securite_24h' => 'Sécurité 24h/24'];
                            foreach ($equipements_list as $key => $label): 
                            ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="equipements[]" value="<?php echo $key; ?>"
                                           <?php echo in_array($key, $equipements) ? 'checked' : ''; ?>>
                                    <span><?php echo $label; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Boutons -->
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary btn-block">
                            Appliquer les filtres
                        </button>
                        <a href="recherche.php" class="btn btn-outline btn-block">
                            Réinitialiser
                        </a>
                    </div>
                </form>
            </aside>
            
            <!-- Résultats de recherche -->
            <main class="search-results">
                <!-- En-tête des résultats -->
                <div class="results-header">
                    <h1>
                        <?php echo $nombre_resultats; ?> logement<?php echo $nombre_resultats > 1 ? 's' : ''; ?> 
                        disponible<?php echo $nombre_resultats > 1 ? 's' : ''; ?>
                    </h1>
                    <?php if (!empty($ville)): ?>
                        <p>à <?php echo secure($ville); ?></p>
                    <?php endif; ?>
                </div>
                
                <!-- Liste des logements -->
                <?php if ($nombre_resultats > 0): ?>
                    <div class="logements-grid">
                        <?php foreach ($logements as $logement): ?>
                            <div class="logement-card">
                                <a href="logement.php?id=<?php echo $logement['id']; ?>" class="card-link">
                                    <!-- Image -->
                                    <div class="card-image-container">
                                        <?php if ($logement['photo']): ?>
                                            <img src="<?php echo secure($logement['photo']); ?>" 
                                                 alt="<?php echo secure($logement['titre']); ?>" 
                                                 class="card-image">
                                        <?php else: ?>
                                            <div class="card-image-placeholder">🏠︎</div>
                                        <?php endif; ?>
                                        
                                        <!-- Badge type -->
                                        <div class="card-badge">
                                            <?php echo ucfirst($logement['type_logement']); ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Contenu -->
                                    <div class="card-content">
                                        <h3 class="card-title">
                                            <?php echo secure($logement['titre']); ?>
                                        </h3>
                                        
                                        <p class="card-location">
                                            ⚲ <?php echo secure($logement['quartier']); ?>, 
                                            <?php echo secure($logement['ville']); ?>
                                        </p>
                                        
                                        <p class="card-description">
                                            <?php echo truncate(secure($logement['description']), 120); ?>
                                        </p>
                                        
                                        <!-- Caractéristiques -->
                                        <div class="card-features">
                                            <span>🛏 <?php echo $logement['nombre_chambres']; ?> ch.</span>
                                            <span>⋆˙⟡ <?php echo $logement['nombre_salles_bain']; ?> sdb</span>
                                            <span>☻☻ <?php echo $logement['capacite_personnes']; ?> pers.</span>
                                        </div>
                                        
                                        <!-- Note -->
                                        <?php if ($logement['nombre_avis'] > 0): ?>
                                            <div class="card-rating">
                                                <span class="rating-stars">★ <?php echo number_format($logement['note_moyenne'], 1); ?></span>
                                                <span class="rating-count">(<?php echo $logement['nombre_avis']; ?> avis)</span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Prix -->
                                        <div class="card-price">
                                            <strong><?php echo formatPrice($logement['prix_journalier']); ?></strong>
                                            <span>/jour</span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Aucun résultat -->
                    <div class="no-results">
                        <div class="no-results-icon">🔍</div>
                        <h2>Aucun logement trouvé</h2>
                        <p>
                            Essayez de modifier vos critères de recherche pour obtenir plus de résultats.
                        </p>
                        <a href="recherche.php" class="btn btn-primary">
                            Réinitialiser la recherche
                        </a>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>