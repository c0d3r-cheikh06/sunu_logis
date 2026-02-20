<?php
/**
 * HEADER GLOBAL - SUNU-LOGIS
 * En-tête commun à toutes les pages du site
 */

// Inclusion des fonctions et configuration
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Récupération du chemin actuel pour marquer la page active
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SUNU-LOGIS - Plateforme sénégalaise de réservation de logements fiables pour courte, moyenne et longue durée">
    <meta name="keywords" content="logement Sénégal, location Dakar, appartement, maison, réservation">
    <meta name="author" content="SUNU-LOGIS">
    
    <title><?php echo isset($page_title) ? $page_title . ' - SUNU-LOGIS' : 'SUNU-LOGIS - Trouvez votre logement au Sénégal'; ?></title>
    <link rel="icon" type="image/png" href="/sunu_logis/images/logo.png">
    <!-- Favicon -->
    <!-- <link rel="icon" type="image/png" href="/images/favicon.png"> -->
    
    <!-- Styles CSS -->
    <link rel="stylesheet" href="/sunu_logis/css/style.css">
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <!-- Logo -->
                <a href="/sunu_logis/index.php" class="logo">
                    <div class="logo-icon">SL</div>
                    <span>SUNU-LOGIS</span>
                </a>
                
                <!-- Navigation principale -->
                <nav class="main-nav">
                    <a href="/sunu_logis/index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">
                        Accueil
                    </a>
                    <a href="/sunu_logis/recherche.php" class="<?php echo $current_page === 'recherche.php' ? 'active' : ''; ?>">
                        Rechercher
                    </a>
                    
                    <?php if (isLoggedIn()): ?>
                        <!-- Menu pour utilisateurs connectés -->
                        
                        <?php if (isProprietaire()): ?>
                            <!-- Menu propriétaire -->
                            <a href="/sunu_logis/proprietaire/tableau-bord.php" class="<?php echo strpos($current_page, 'proprietaire') !== false ? 'active' : ''; ?>">
                                Mon Espace
                            </a>
                        <?php else: ?>
                            <!-- Menu locataire -->
                            <a href="/sunu_logis/profil.php" class="<?php echo $current_page === 'profil.php' ? 'active' : ''; ?>">
                                Mes Réservations
                            </a>
                        <?php endif; ?>
                        
                        <a href="/sunu_logis/profil.php" class="<?php echo $current_page === 'profil.php' ? 'active' : ''; ?>">
                            Profil
                        </a>
                        <a href="/sunu_logis/deconnexion.php" class="btn btn-outline btn-sm">
                            Déconnexion
                        </a>
                    <?php else: ?>
                        <!-- Menu pour visiteurs non connectés -->
                        <a href="/sunu_logis/connexion.php" class="<?php echo $current_page === 'connexion.php' ? 'active' : ''; ?>">
                            Connexion
                        </a>
                        <a href="/sunu_logis/inscription.php" class="btn btn-primary btn-sm">
                            Inscription
                        </a>
                    <?php endif; ?>
                    

                </nav>
            </div>
        </div>
    </header>
    
    <!-- Affichage des messages flash -->
    <div class="container">
        <?php displayFlashMessage(); ?>
    </div>
    
    <!-- Contenu principal de la page -->
    <main>