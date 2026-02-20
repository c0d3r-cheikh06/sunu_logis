<?php
/**
 * PAGE D'INSCRIPTION - SUNU-LOGIS
 * Inscription des utilisateurs (locataires et propriétaires)
 */

$page_title = "Inscription";
include 'includes/header.php';

$errors = [];
$success = false;

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmer_mot_de_passe = $_POST['confirmer_mot_de_passe'] ?? '';
    $type_utilisateur = $_POST['type_utilisateur'] ?? 'locataire';
    $ville = trim($_POST['ville'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $accepter_cgu = isset($_POST['accepter_cgu']);
    
    // Validation des champs
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire";
    }
    if (empty($prenom)) {
        $errors[] = "Le prénom est obligatoire";
    }
    if (empty($email)) {
        $errors[] = "L'email est obligatoire";
    } elseif (!isValidEmail($email)) {
        $errors[] = "L'adresse email n'est pas valide";
    }
    if (empty($telephone)) {
        $errors[] = "Le numéro de téléphone est obligatoire";
    } elseif (!isValidPhoneSN($telephone)) {
        $errors[] = "Le numéro de téléphone n'est pas valide (format: +221 XX XXX XX XX)";
    }
    if (empty($mot_de_passe)) {
        $errors[] = "Le mot de passe est obligatoire";
    } elseif (strlen($mot_de_passe) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères";
    }
    if ($mot_de_passe !== $confirmer_mot_de_passe) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    if (!$accepter_cgu) {
        $errors[] = "Vous devez accepter les conditions générales d'utilisation";
    }
    
    // Vérification si l'email existe déjà
    if (empty($errors)) {
        $sql_check = "SELECT id FROM users WHERE email = ?";
        $existing_user = fetchOne($sql_check, [$email]);
        
        if ($existing_user) {
            $errors[] = "Un compte existe déjà avec cet email";
        }
    }
    
    // Si pas d'erreurs, inscription
    if (empty($errors)) {
        $mot_de_passe_hash = hashPassword($mot_de_passe);
        
        $sql_insert = "INSERT INTO users (nom, prenom, email, telephone, mot_de_passe, type_utilisateur, ville, adresse) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $result = executeUpdate($sql_insert, [
            $nom,
            $prenom,
            $email,
            $telephone,
            $mot_de_passe_hash,
            $type_utilisateur,
            $ville,
            $adresse
        ]);
        
        if ($result) {
            $success = true;
            // Redirection après 3 secondes
            header("refresh:3;url=connexion.php");
        } else {
            $errors[] = "Une erreur est survenue lors de l'inscription. Veuillez réessayer.";
        }
    }
}
?>

<section class="p-lg">
    <div class="container">
        <div style="max-width: 600px; margin: 0 auto;">
            <!-- Titre -->
            <div class="text-center mb-lg">
                <h1>Créer un Compte</h1>
                <p style="color: #777;">
                    Rejoignez SUNU-LOGIS et commencez votre recherche de logement
                </p>
            </div>
            
            <!-- Message de succès -->
            <?php if ($success): ?>
                <div class="message-success mb-md">
                    ✓ Votre compte a été créé avec succès ! Vous allez être redirigé vers la page de connexion...
                </div>
            <?php endif; ?>
            
            <!-- Affichage des erreurs -->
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
            
            <!-- Formulaire d'inscription -->
            <?php if (!$success): ?>
            <div class="card">
                <div class="card-content">
                    <form method="POST" action="">
                        <!-- Type d'utilisateur -->
                        <div class="form-group">
                            <label>Je suis *</label>
                            <div style="display: flex; gap: 20px; margin-top: 8px;">
                                <label style="display: flex; align-items: center; cursor: pointer;">
                                    <input type="radio" name="type_utilisateur" value="locataire" 
                                           <?php echo (!isset($_POST['type_utilisateur']) || $_POST['type_utilisateur'] === 'locataire') ? 'checked' : ''; ?>
                                           style="margin-right: 8px;">
                                    <span>Locataire</span>
                                </label>
                                <label style="display: flex; align-items: center; cursor: pointer;">
                                    <input type="radio" name="type_utilisateur" value="proprietaire" 
                                           <?php echo (isset($_POST['type_utilisateur']) && $_POST['type_utilisateur'] === 'proprietaire') ? 'checked' : ''; ?>
                                           style="margin-right: 8px;">
                                    <span>Propriétaire</span>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Nom et Prénom -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="form-group">
                                <label for="nom">Nom *</label>
                                <input type="text" id="nom" name="nom" 
                                       value="<?php echo secure($_POST['nom'] ?? ''); ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="prenom">Prénom *</label>
                                <input type="text" id="prenom" name="prenom" 
                                       value="<?php echo secure($_POST['prenom'] ?? ''); ?>" 
                                       required>
                            </div>
                        </div>
                        
                        <!-- Email -->
                        <div class="form-group">
                            <label for="email">Adresse Email *</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo secure($_POST['email'] ?? ''); ?>" 
                                   placeholder="exemple@email.com"
                                   required>
                        </div>
                        
                        <!-- Téléphone -->
                        <div class="form-group">
                            <label for="telephone">Numéro de Téléphone *</label>
                            <input type="tel" id="telephone" name="telephone" 
                                   value="<?php echo secure($_POST['telephone'] ?? ''); ?>" 
                                   placeholder="+221 77 123 45 67"
                                   required>
                        </div>
                        
                        <!-- Ville -->
                        <div class="form-group">
                            <label for="ville">Ville</label>
                            <select id="ville" name="ville">
                                <option value="">Sélectionnez une ville</option>
                                <?php foreach (getVillesSenegal() as $ville): ?>
                                    <option value="<?php echo secure($ville); ?>"
                                            <?php echo (isset($_POST['ville']) && $_POST['ville'] === $ville) ? 'selected' : ''; ?>>
                                        <?php echo secure($ville); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Adresse -->
                        <div class="form-group">
                            <label for="adresse">Adresse</label>
                            <input type="text" id="adresse" name="adresse" 
                                   value="<?php echo secure($_POST['adresse'] ?? ''); ?>" 
                                   placeholder="Votre adresse complète">
                        </div>
                        
                        <!-- Mot de passe -->
                        <div class="form-group">
                            <label for="mot_de_passe">Mot de Passe *</label>
                            <input type="password" id="mot_de_passe" name="mot_de_passe" 
                                   required
                                   minlength="6"
                                   placeholder="Au moins 6 caractères">
                        </div>
                        
                        <!-- Confirmation mot de passe -->
                        <div class="form-group">
                            <label for="confirmer_mot_de_passe">Confirmer le Mot de Passe *</label>
                            <input type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe" 
                                   required
                                   placeholder="Confirmez votre mot de passe">
                        </div>
                        
                        <!-- Acceptation CGU -->
                        <div class="form-group">
                            <label style="display: flex; align-items: start; cursor: pointer;">
                                <input type="checkbox" name="accepter_cgu" 
                                       <?php echo isset($_POST['accepter_cgu']) ? 'checked' : ''; ?>
                                       required
                                       style="margin-right: 8px; margin-top: 4px;">
                                <span style="font-size: 14px;">
                                    J'accepte les 
                                    <a href="#" style="color: var(--primary-color);">conditions générales d'utilisation</a> 
                                    et la 
                                    <a href="#" style="color: var(--primary-color);">politique de confidentialité</a>
                                </span>
                            </label>
                        </div>
                        
                        <!-- Bouton de soumission -->
                        <button type="submit" class="btn btn-primary btn-lg btn-block">
                            Créer mon Compte
                        </button>
                        
                        <!-- Lien vers connexion -->
                        <p class="text-center" style="margin-top: 20px; font-size: 14px;">
                            Vous avez déjà un compte ? 
                            <a href="connexion.php" style="color: var(--primary-color); font-weight: 600;">
                                Connectez-vous
                            </a>
                        </p>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>