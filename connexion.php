<?php
/**
 * PAGE DE CONNEXION - SUNU-LOGIS
 * Authentification des utilisateurs
 */

$page_title = "Connexion";
include 'includes/header.php';

// Redirection si déjà connecté
if (isLoggedIn()) {
    if (isProprietaire()) {
        redirect('proprietaire/tableau-bord.php');
    } else {
        redirect('profil.php');
    }
}

$error = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    
    // Validation basique
    if (empty($email) || empty($mot_de_passe)) {
        $error = "Veuillez remplir tous les champs";
    } else {
        // Recherche de l'utilisateur
        $sql = "SELECT * FROM users WHERE email = ? AND actif = 1";
        $user = fetchOne($sql, [$email]);
        
        if ($user && verifyPassword($mot_de_passe, $user['mot_de_passe'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['type_utilisateur'] = $user['type_utilisateur'];
            
            // Mise à jour de la dernière connexion
            $sql_update = "UPDATE users SET derniere_connexion = NOW() WHERE id = ?";
            executeUpdate($sql_update, [$user['id']]);
            
            // Redirection selon le type d'utilisateur
            if ($user['type_utilisateur'] === 'proprietaire') {
                redirect('proprietaire/tableau-bord.php', 'Bienvenue ' . $user['prenom'] . ' !', 'success');
            } else {
                redirect('index.php', 'Connexion réussie ! Bienvenue ' . $user['prenom'], 'success');
            }
        } else {
            $error = "Email ou mot de passe incorrect";
        }
    }
}
?>

<section class="p-lg">
    <div class="container">
        <div style="max-width: 500px; margin: 0 auto;">
            <!-- Titre -->
            <div class="text-center mb-lg">
                <h1>Se Connecter</h1>
                <p style="color: #777;">
                    Accédez à votre compte SUNU-LOGIS
                </p>
            </div>
            
            <!-- Affichage de l'erreur -->
            <?php if ($error): ?>
                <div class="message-error mb-md">
                    <?php echo secure($error); ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulaire de connexion -->
            <div class="card">
                <div class="card-content">
                    <form method="POST" action="">
                        <!-- Email -->
                        <div class="form-group">
                            <label for="email">Adresse Email</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo secure($_POST['email'] ?? ''); ?>" 
                                   placeholder="exemple@email.com"
                                   required
                                   autofocus>
                        </div>
                        
                        <!-- Mot de passe -->
                        <div class="form-group">
                            <label for="mot_de_passe">Mot de Passe</label>
                            <input type="password" id="mot_de_passe" name="mot_de_passe" 
                                   required
                                   placeholder="Votre mot de passe">
                        </div>
                        
                        <!-- Se souvenir de moi et mot de passe oublié -->
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; font-size: 14px;">
                            <label style="display: flex; align-items: center; cursor: pointer;">
                                <input type="checkbox" name="se_souvenir" style="margin-right: 8px;">
                                <span>Se souvenir de moi</span>
                            </label>
                            <a href="#" style="color: var(--primary-color);">
                                Mot de passe oublié ?
                            </a>
                        </div>
                        
                        <!-- Bouton de connexion -->
                        <button type="submit" class="btn btn-primary btn-lg btn-block">
                            Se Connecter
                        </button>
                        
                        <!-- Lien vers inscription -->
                        <p class="text-center" style="margin-top: 24px; font-size: 14px;">
                            Vous n'avez pas de compte ? 
                            <a href="inscription.php" style="color: var(--primary-color); font-weight: 600;">
                                Inscrivez-vous gratuitement
                            </a>
                        </p>
                    </form>
                </div>
            </div>
            
            <!-- Informations de démonstration -->
            <div class="card mt-md" style="background-color: #F0F8FF; border: 1px solid #B0D4FF;">
                <div class="card-content">
                    <h3 style="margin-bottom: 12px; color: #0066CC;">Comptes de démonstration</h3>
                    <p style="font-size: 14px; margin-bottom: 12px;">
                        Pour tester le site, vous pouvez utiliser les comptes suivants :
                    </p>
                    <div style="font-size: 14px; line-height: 1.8;">
                        <strong>Compte Locataire :</strong><br>
                        Email: amadou.diop@gmail.com<br>
                        Mot de passe: test123<br>
                        <br>
                        <strong>Compte Propriétaire :</strong><br>
                        Email: fatou.ndiaye@gmail.com<br>
                        Mot de passe: test123
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>