<?php
/**
 * PAGE AJOUTER UN LOGEMENT - SUNU-LOGIS
 * Formulaire pour que les propriétaires ajoutent leurs biens
 */

$page_title = "Ajouter un Logement";
$extra_css = '<link rel="stylesheet" href="/sunu_logis/css/proprietaire.css">';
include '../includes/header.php';

// Vérification de la connexion et du type d'utilisateur
if (!isLoggedIn() || !isProprietaire()) {
    redirect('../index.php', 'Accès non autorisé', 'error');
}

$errors = [];
$success = false;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données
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
    if ($nombre_chambres < 0) $errors[] = "Le nombre de chambres est invalide";
    if ($capacite_personnes < 1) $errors[] = "La capacité doit être d'au moins 1 personne";
    
    // Si pas d'erreurs, insertion
    if (empty($errors)) {
        $equipements_json = json_encode($equipements);
        
        $sql = "INSERT INTO logements 
                (proprietaire_id, titre, description, type_logement, adresse, ville, quartier, 
                 prix_journalier, prix_mensuel, surface_m2, nombre_chambres, nombre_salles_bain, 
                 capacite_personnes, equipements, regles_logement, duree_sejour_min)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $logement_id = executeUpdate($sql, [
            $_SESSION['user_id'],
            $titre,
            $description,
            $type_logement,
            $adresse,
            $ville,
            $quartier,
            $prix_journalier,
            $prix_mensuel,
            $surface_m2,
            $nombre_chambres,
            $nombre_salles_bain,
            $capacite_personnes,
            $equipements_json,
            $regles_logement,
            $duree_sejour_min
        ]);
        
        if ($logement_id) {
            redirect('mes-logements.php', 'Logement ajouté avec succès !', 'success');
        } else {
            $errors[] = "Une erreur est survenue lors de l'ajout";
        }
    }
}
?>

<section class="p-lg" style="background-color: var(--bg-light);">
    <div class="container">
        <h1 class="mb-md">Ajouter un Logement</h1>
        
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
        
        <form method="POST" action="" enctype="multipart/form-data">
            <!-- Informations générales -->
            <div class="form-section">
                <h3>Informations Générales</h3>
                
                <div class="form-group">
                    <label for="titre">Titre de l'annonce *</label>
                    <input type="text" id="titre" name="titre" 
                           value="<?php echo secure($_POST['titre'] ?? ''); ?>"
                           placeholder="Ex: Studio moderne à Almadies"
                           required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="6" 
                              placeholder="Décrivez votre logement en détail..."
                              required><?php echo secure($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="type_logement">Type de logement *</label>
                        <select id="type_logement" name="type_logement" required>
                            <option value="">Sélectionnez...</option>
                            <option value="studio" <?php echo (isset($_POST['type_logement']) && $_POST['type_logement'] === 'studio') ? 'selected' : ''; ?>>Studio</option>
                            <option value="appartement" <?php echo (isset($_POST['type_logement']) && $_POST['type_logement'] === 'appartement') ? 'selected' : ''; ?>>Appartement</option>
                            <option value="maison" <?php echo (isset($_POST['type_logement']) && $_POST['type_logement'] === 'maison') ? 'selected' : ''; ?>>Maison</option>
                            <option value="villa" <?php echo (isset($_POST['type_logement']) && $_POST['type_logement'] === 'villa') ? 'selected' : ''; ?>>Villa</option>
                            <option value="chambre" <?php echo (isset($_POST['type_logement']) && $_POST['type_logement'] === 'chambre') ? 'selected' : ''; ?>>Chambre</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duree_sejour_min">Durée de séjour acceptée *</label>
                        <select id="duree_sejour_min" name="duree_sejour_min">
                            <option value="tous">Toutes durées</option>
                            <option value="court">Court séjour uniquement</option>
                            <option value="moyen">Moyen séjour uniquement</option>
                            <option value="long">Long séjour uniquement</option>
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
                           value="<?php echo secure($_POST['adresse'] ?? ''); ?>"
                           placeholder="Ex: Route des Almadies, Immeuble Les Palmiers"
                           required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ville">Ville *</label>
                        <select id="ville" name="ville" required>
                            <option value="">Sélectionnez une ville</option>
                            <?php foreach (getVillesSenegal() as $ville): ?>
                                <option value="<?php echo secure($ville); ?>"
                                        <?php echo (isset($_POST['ville']) && $_POST['ville'] === $ville) ? 'selected' : ''; ?>>
                                    <?php echo secure($ville); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quartier">Quartier *</label>
                        <input type="text" id="quartier" name="quartier" 
                               value="<?php echo secure($_POST['quartier'] ?? ''); ?>"
                               placeholder="Ex: Almadies"
                               required>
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
                               value="<?php echo $_POST['nombre_chambres'] ?? 1; ?>"
                               min="0" max="20" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nombre_salles_bain">Nombre de salles de bain *</label>
                        <input type="number" id="nombre_salles_bain" name="nombre_salles_bain" 
                               value="<?php echo $_POST['nombre_salles_bain'] ?? 1; ?>"
                               min="1" max="10" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacite_personnes">Capacité (personnes) *</label>
                        <input type="number" id="capacite_personnes" name="capacite_personnes" 
                               value="<?php echo $_POST['capacite_personnes'] ?? 2; ?>"
                               min="1" max="20" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="surface_m2">Surface (m²)</label>
                        <input type="number" id="surface_m2" name="surface_m2" 
                               value="<?php echo $_POST['surface_m2'] ?? ''; ?>"
                               min="10" max="1000" placeholder="Optionnel">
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
                               value="<?php echo $_POST['prix_journalier'] ?? ''; ?>"
                               min="1000" step="1000" required
                               placeholder="Ex: 15000">
                    </div>
                    
                    <div class="form-group">
                        <label for="prix_mensuel">Prix par mois (FCFA)</label>
                        <input type="number" id="prix_mensuel" name="prix_mensuel" 
                               value="<?php echo $_POST['prix_mensuel'] ?? ''; ?>"
                               min="10000" step="5000" placeholder="Optionnel">
                    </div>
                </div>
            </div>
            
            <!-- Équipements -->
            <div class="form-section">
                <h3>Équipements et Services</h3>
                
                <div class="checkbox-grid">
                    <?php 
                    $equipements_list = getEquipements();
                    $selected_equipements = $_POST['equipements'] ?? [];
                    foreach ($equipements_list as $key => $label): 
                    ?>
                        <div class="checkbox-item">
                            <input type="checkbox" id="equip_<?php echo $key; ?>" 
                                   name="equipements[]" value="<?php echo $key; ?>"
                                   <?php echo in_array($key, $selected_equipements) ? 'checked' : ''; ?>>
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
                    <textarea id="regles_logement" name="regles_logement" rows="4"
                              placeholder="Ex: Non-fumeur, Pas d'animaux, Arrivée après 14h..."><?php echo secure($_POST['regles_logement'] ?? ''); ?></textarea>
                </div>
            </div>
            
            <!-- Boutons -->
            <div style="display: flex; gap: 16px; justify-content: flex-end;">
                <a href="tableau-bord.php" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary btn-lg">
                    Publier le Logement
                </button>
            </div>
        </form>
    </div>
</section>

<?php include '../includes/footer.php'; ?>