<?php
/**
 * MODIFIER UN LOGEMENT - SUNU-LOGIS
 * Formulaire de modification d'un logement existant
 */

$page_title = "Modifier un Logement";
$extra_css = '<link rel="stylesheet" href="/css/proprietaire.css">';
include '../includes/header.php';

// Vérification de la connexion et du type d'utilisateur
if (!isLoggedIn() || !isProprietaire()) {
    redirect('../index.php', 'Accès non autorisé', 'error');
}

$proprietaire_id = $_SESSION['user_id'];
$logement_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupération du logement
$sql_logement = "SELECT * FROM logements WHERE id = ? AND proprietaire_id = ?";
$logement = fetchOne($sql_logement, [$logement_id, $proprietaire_id]);

if (!$logement) {
    redirect('mes-logements.php', 'Logement non trouvé', 'error');
}

// Décodage des équipements
$equipements_actuels = json_decode($logement['equipements'], true) ?? [];

$errors = [];
$success = false;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type_logement = $_POST['type_logement'] ?? '';
    $adresse = trim($_POST['adresse'] ?? '');
    $ville = $_POST['ville'] ?? '';
    $quartier = trim($_POST['quartier'] ?? '');
    $prix_journalier = (float)($_POST['prix_journalier'] ?? 0);
    $prix_mensuel = !empty($_POST['prix_mensuel']) ? (float)$_POST['prix_mensuel'] : null;
    $surface_m2 = !empty($_POST['surface_m2']) ? (int)$_POST['surface_m2'] : null;
    $nombre_chambres = (int)($_POST['nombre_chambres'] ?? 1);
    $nombre_salles_bain = (int)($_POST['nombre_salles_bain'] ?? 1);
    $capacite_personnes = (int)($_POST['capacite_personnes'] ?? 1);
    $equipements = $_POST['equipements'] ?? [];
    $regles_logement = trim($_POST['regles_logement'] ?? '');
    $duree_sejour_min = $_POST['duree_sejour_min'] ?? 'tous';
    
    // Validation
    if (empty($titre)) $errors[] = "Le titre est obligatoire";
    if (empty($description)) $errors[] = "La description est obligatoire";
    if (empty($type_logement)) $errors[] = "Le type de logement est obligatoire";
    if (empty($adresse)) $errors[] = "L'adresse est obligatoire";
    if (empty($ville)) $errors[] = "La ville est obligatoire";
    if (empty($quartier)) $errors[] = "Le quartier est obligatoire";
    if ($prix_journalier <= 0) $errors[] = "Le prix journalier doit être supérieur à 0";
    
    // Si pas d'erreurs, mise à jour
    if (empty($errors)) {
        $equipements_json = json_encode($equipements);
        
        $sql = "UPDATE logements SET 
                titre = ?, description = ?, type_logement = ?, adresse = ?, ville = ?, quartier = ?,
                prix_journalier = ?, prix_mensuel = ?, surface_m2 = ?, nombre_chambres = ?,
                nombre_salles_bain = ?, capacite_personnes = ?, equipements = ?, regles_logement = ?,
                duree_sejour_min = ?
                WHERE id = ? AND proprietaire_id = ?";
        
        $result = executeUpdate($sql, [
            $titre, $description, $type_logement, $adresse, $ville, $quartier,
            $prix_journalier, $prix_mensuel, $surface_m2, $nombre_chambres,
            $nombre_salles_bain, $capacite_personnes, $equipements_json, $regles_logement,
            $duree_sejour_min, $logement_id, $proprietaire_id
        ]);
        
        if ($result) {
            $success = true;
            // Rafraîchir les données
            $logement = fetchOne($sql_logement, [$logement_id, $proprietaire_id]);
            $equipements_actuels = json_decode($logement['equipements'], true) ?? [];
        } else {
            $errors[] = "Une erreur est survenue lors de la modification";
        }
    }
}
?>

<section class="p-lg" style="background-color: var(--bg-light);">
    <div class="container">
        <div style="display: flex; align-items: center; gap: 16px; margin-bottom: var(--spacing-lg);">
            <a href="mes-logements.php" class="btn btn-outline">← Retour</a>
            <h1>Modifier le Logement</h1>
        </div>
        
        <?php if ($success): ?>
            <div class="message-success mb-md">
                ✓ Les modifications ont été enregistrées avec succès !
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
        
        <form method="POST" action="">
            <!-- Informations générales -->
            <div class="form-section">
                <h3>Informations Générales</h3>
                
                <div class="form-group">
                    <label for="titre">Titre de l'annonce *</label>
                    <input type="text" id="titre" name="titre" 
                           value="<?php echo secure($logement['titre']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="6" required><?php echo secure($logement['description']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="type_logement">Type de logement *</label>
                        <select id="type_logement" name="type_logement" required>
                            <option value="">Sélectionnez...</option>
                            <option value="studio" <?php echo $logement['type_logement'] === 'studio' ? 'selected' : ''; ?>>Studio</option>
                            <option value="appartement" <?php echo $logement['type_logement'] === 'appartement' ? 'selected' : ''; ?>>Appartement</option>
                            <option value="maison" <?php echo $logement['type_logement'] === 'maison' ? 'selected' : ''; ?>>Maison</option>
                            <option value="villa" <?php echo $logement['type_logement'] === 'villa' ? 'selected' : ''; ?>>Villa</option>
                            <option value="chambre" <?php echo $logement['type_logement'] === 'chambre' ? 'selected' : ''; ?>>Chambre</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duree_sejour_min">Durée de séjour acceptée *</label>
                        <select id="duree_sejour_min" name="duree_sejour_min">
                            <option value="tous" <?php echo $logement['duree_sejour_min'] === 'tous' ? 'selected' : ''; ?>>Toutes durées</option>
                            <option value="court" <?php echo $logement['duree_sejour_min'] === 'court' ? 'selected' : ''; ?>>Court séjour uniquement</option>
                            <option value="moyen" <?php echo $logement['duree_sejour_min'] === 'moyen' ? 'selected' : ''; ?>>Moyen séjour uniquement</option>
                            <option value="long" <?php echo $logement['duree_sejour_min'] === 'long' ? 'selected' : ''; ?>>Long séjour uniquement</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Localisation -->
            <div class="form-section">
                <h3>Localisation</h3>
                
                <div class="form-group">
                    <label for="adresse">Adresse complète *</label>
                    <input type="text" id="adresse" name="adresse" 
                           value="<?php echo secure($logement['adresse']); ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ville">Ville *</label>
                        <select id="ville" name="ville" required>
                            <option value="">Sélectionnez une ville</option>
                            <?php foreach (getVillesSenegal() as $ville): ?>
                                <option value="<?php echo secure($ville); ?>"
                                        <?php echo $logement['ville'] === $ville ? 'selected' : ''; ?>>
                                    <?php echo secure($ville); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quartier">Quartier *</label>
                        <input type="text" id="quartier" name="quartier" 
                               value="<?php echo secure($logement['quartier']); ?>" required>
                    </div>
                </div>
            </div>
            
            <!-- Caractéristiques -->
            <div class="form-section">
                <h3>Caractéristiques</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre_chambres">Nombre de chambres *</label>
                        <input type="number" id="nombre_chambres" name="nombre_chambres" 
                               value="<?php echo $logement['nombre_chambres']; ?>"
                               min="0" max="20" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nombre_salles_bain">Nombre de salles de bain *</label>
                        <input type="number" id="nombre_salles_bain" name="nombre_salles_bain" 
                               value="<?php echo $logement['nombre_salles_bain']; ?>"
                               min="1" max="10" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacite_personnes">Capacité (personnes) *</label>
                        <input type="number" id="capacite_personnes" name="capacite_personnes" 
                               value="<?php echo $logement['capacite_personnes']; ?>"
                               min="1" max="20" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="surface_m2">Surface (m²)</label>
                        <input type="number" id="surface_m2" name="surface_m2" 
                               value="<?php echo $logement['surface_m2'] ?? ''; ?>"
                               min="10" max="1000">
                    </div>
                </div>
            </div>
            
            <!-- Prix -->
            <div class="form-section">
                <h3>Tarification</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="prix_journalier">Prix par jour (FCFA) *</label>
                        <input type="number" id="prix_journalier" name="prix_journalier" 
                               value="<?php echo $logement['prix_journalier']; ?>"
                               min="1000" step="1000" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="prix_mensuel">Prix par mois (FCFA)</label>
                        <input type="number" id="prix_mensuel" name="prix_mensuel" 
                               value="<?php echo $logement['prix_mensuel'] ?? ''; ?>"
                               min="10000" step="5000">
                    </div>
                </div>
            </div>
            
            <!-- Équipements -->
            <div class="form-section">
                <h3>Équipements et Services</h3>
                
                <div class="checkbox-grid">
                    <?php 
                    $equipements_list = getEquipements();
                    foreach ($equipements_list as $key => $label): 
                    ?>
                        <div class="checkbox-item">
                            <input type="checkbox" id="equip_<?php echo $key; ?>" 
                                   name="equipements[]" value="<?php echo $key; ?>"
                                   <?php echo in_array($key, $equipements_actuels) ? 'checked' : ''; ?>>
                            <label for="equip_<?php echo $key; ?>"><?php echo $label; ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Règles -->
            <div class="form-section">
                <h3>Règles du Logement</h3>
                
                <div class="form-group">
                    <label for="regles_logement">Règles et instructions</label>
                    <textarea id="regles_logement" name="regles_logement" rows="4"><?php echo secure($logement['regles_logement']); ?></textarea>
                </div>
            </div>
            
            <!-- Boutons -->
            <div style="display: flex; gap: 16px; justify-content: flex-end;">
                <a href="mes-logements.php" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary btn-lg">
                    Enregistrer les Modifications
                </button>
            </div>
        </form>
    </div>
</section>

<?php include '../includes/footer.php'; ?>