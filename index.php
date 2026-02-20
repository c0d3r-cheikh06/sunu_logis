<?php
/**
 * PAGE D'ACCUEIL - SUNU-LOGIS
 * Présentation du concept et recherche de logements
 */

$page_title = "Accueil";
include 'includes/header.php';
// Récupération des logements les mieux notés (limite 6)
$sql_featured = "SELECT l.*, u.nom, u.prenom, u.ville as ville_proprio,
                 (SELECT chemin_photo FROM photos_logements WHERE logement_id = l.id ORDER BY ordre_affichage ASC LIMIT 1) as photo
                 FROM logements l
                 JOIN users u ON l.proprietaire_id = u.id
                 WHERE l.statut = 'disponible' AND l.actif = 1
                 ORDER BY l.note_moyenne DESC, l.nombre_vues DESC
                 LIMIT 6";
$logements_featured = executeQuery($sql_featured);
?>

<!-- Hero Section -->
<section class="hero" >
    <div class="hero-content">
        <h1>Trouvez Votre Logement Idéal au Sénégal</h1>
        <p>
            La plateforme de confiance pour louer des appartements, studios, 
            maisons et villas vérifiés partout au Sénégal
        </p>
        
        <!-- Barre de recherche rapide -->
        <form action="/sunu_logis/recherche.php" method="GET" class="search-bar">
            <div class="search-field">
                <label for="ville">Ville</label>
                <select name="ville" id="ville">
                    <option value="">Toutes les villes</option>
                    <?php foreach (getVillesSenegal() as $ville): ?>
                        <option value="<?php echo secure($ville); ?>">
                            <?php echo secure($ville); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="search-field">
                <label for="type_logement">Type de logement</label>
                <select name="type_logement" id="type_logement">
                    <option value="">Tous les types</option>
                    <option value="studio">Studio</option>
                    <option value="appartement">Appartement</option>
                    <option value="maison">Maison</option>
                    <option value="villa">Villa</option>
                    <option value="chambre">Chambre</option>
                </select>
            </div>
            
            <div class="search-field">
                <label for="budget_max">Budget max (FCFA)</label>
                <input type="number" name="budget_max" id="budget_max" 
                       placeholder="Ex: 500000" min="0" step="10000">
            </div>
            
            <div class="search-field">
                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    ⌕ Rechercher
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Section: Pourquoi SUNU-LOGIS -->
<section>
    <div class="container">
        <div class="section-title">
            <h2>Pourquoi Choisir SUNU-LOGIS ?</h2>
            <p>La confiance et la transparence au cœur de chaque réservation</p>
        </div>
        
        <div class="grid grid-3">
            <!-- Avantage 1 -->
            <div class="card">
                <div class="card-content" style="text-align: center;background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                url('/sunu_logis/images/back2.png') center/cover no-repeat;">
                    <div style="font-size: 48px; margin-bottom: 16px;">✓</div>
                    <h3>Logements Vérifiés</h3>
                    <p>
                        Tous nos logements sont vérifiés et validés par notre équipe. 
                        Fini les arnaques et les mauvaises surprises.
                    </p>
                </div>
            </div>
            
            <!-- Avantage 2 -->
            <div class="card">
                <div class="card-content" style="text-align: center;background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                url('/sunu_logis/images/back2.png') center/cover no-repeat;">
                    <div style="font-size: 48px; margin-bottom: 16px;">⚒</div>
                    <h3>Paiement Sécurisé</h3>
                    <p>
                        Système de paiement sécurisé avec protection de vos données. 
                        Wave, Orange Money et cartes bancaires acceptées.
                    </p>
                </div>
            </div>
            
            <!-- Avantage 3 -->
            <div class="card">
                <div class="card-content" style="text-align: center;background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                url('/sunu_logis/images/back2.png') center/cover no-repeat;">
                    <div style="font-size: 48px; margin-bottom: 16px;">✰</div>
                    <h3>Avis Authentiques</h3>
                    <p>
                        Consultez les avis vérifiés d'anciens locataires pour 
                        faire votre choix en toute confiance.
                    </p>
                </div>
            </div>
            
            <!-- Avantage 4 -->
            <div class="card">
                <div class="card-content" style="text-align: center;background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                url('/sunu_logis/images/back2.png') center/cover no-repeat;">
                    <div style="font-size: 48px; margin-bottom: 16px;">🗨</div>
                    <h3>Support Client</h3>
                    <p>
                        Notre équipe est disponible pour vous accompagner 
                        du lundi au samedi de 8h à 20h.
                    </p>
                </div>
            </div>
            
            <!-- Avantage 5 -->
            <div class="card">
                <div class="card-content" style="text-align: center;background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                url('/sunu_logis/images/back2.png') center/cover no-repeat;">
                    <div style="font-size: 48px; margin-bottom: 16px;">☎</div>
                    <h3>Réservation Facile</h3>
                    <p>
                        Réservez en quelques clics depuis votre ordinateur 
                        ou votre smartphone. Simple et rapide.
                    </p>
                </div>
            </div>
            
            <!-- Avantage 6 -->
            <div class="card">
                <div class="card-content" style="text-align: center;background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                url('/sunu_logis/images/back2.png') center/cover no-repeat;">
                    <div style="font-size: 48px; margin-bottom: 16px;">🏠︎</div>
                    <h3>Large Choix</h3>
                    <p>
                        Des centaines de logements dans toutes les villes du Sénégal. 
                        Studio, appartement, maison ou villa.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Logements Vedettes -->
<?php if ($logements_featured && count($logements_featured) > 0): ?>
<section style="background-color: white;">
    <div class="container">
        <div class="section-title">
            <h2>Logements les Mieux Notés</h2>
            <p>Découvrez nos logements les plus populaires et les mieux évalués</p>
        </div>
        
        <div class="grid grid-3">
            <?php foreach ($logements_featured as $logement): ?>
                <div class="card">
                    <!-- Image du logement -->
                    <?php if ($logement['photo']): ?>
                        <img src="<?php echo secure($logement['photo']); ?>" 
                             alt="<?php echo secure($logement['titre']); ?>" 
                             class="card-image">
                    <?php else: ?>
                        <div class="card-image" style="background: linear-gradient(135deg, #00A551, #007A3D); display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                            🏠︎
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-content">
                        <!-- Titre -->
                        <h3 class="card-title">
                            <a href="logement.php?id=<?php echo $logement['id']; ?>">
                                <?php echo secure($logement['titre']); ?>
                            </a>
                        </h3>
                        
                        <!-- Localisation -->
                        <p style="color: #777; font-size: 14px; margin-bottom: 12px;">
                            ⚲ <?php echo secure($logement['quartier']); ?>, 
                            <?php echo secure($logement['ville']); ?>
                        </p>
                        
                        <!-- Description courte -->
                        <p class="card-description">
                            <?php echo truncate(secure($logement['description']), 100); ?>
                        </p>
                        
                        <!-- Caractéristiques -->
                        <div style="display: flex; gap: 16px; margin: 12px 0; font-size: 14px; color: #555;">
                            <span>🛏 <?php echo $logement['nombre_chambres']; ?> ch.</span>
                            <span>⋆˙⟡ <?php echo $logement['nombre_salles_bain']; ?> sdb</span>
                            <span>☻☻<?php echo $logement['capacite_personnes']; ?> pers.</span>
                        </div>
                        
                        <!-- Note et avis -->
                        <?php if ($logement['nombre_avis'] > 0): ?>
                            <div class="rating">
                                <?php
                                $note = $logement['note_moyenne'];
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $note) {
                                        echo '<span class="star filled">★</span>';
                                    } else {
                                        echo '<span class="star empty">★</span>';
                                    }
                                }
                                ?>
                                <span class="rating-text">
                                    <?php echo number_format($note, 1); ?> 
                                    (<?php echo $logement['nombre_avis']; ?> avis)
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Prix et bouton -->
                        <div class="card-footer" style="margin-top: 16px;">
                            <div class="card-price">
                                <?php echo formatPrice($logement['prix_journalier']); ?>/jour
                            </div>
                            <a href="logement.php?id=<?php echo $logement['id']; ?>" 
                               class="btn btn-primary btn-sm">
                                Voir
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Bouton voir plus -->
        <div class="text-center mt-lg">
            <a href="recherche.php" class="btn btn-outline btn-lg">
                Voir tous les logements
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Section: Comment ça marche -->
<section>
    <div class="container">
        <div class="section-title">
            <h2>Comment Ça Marche ?</h2>
            <p>Louez un logement en 3 étapes simples</p>
        </div>
        
        <div class="grid grid-3">
            <!-- Étape 1 -->
            <div class="card">
                <div class="card-content" style="text-align: center;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #00A551, #007A3D); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 28px; font-weight: bold; margin: 0 auto 20px;">
                        1
                    </div>
                    <h3>Recherchez</h3>
                    <p>
                        Utilisez nos filtres pour trouver le logement qui correspond 
                        à vos besoins : ville, budget, type, durée de séjour.
                    </p>
                </div>
            </div>
            
            <!-- Étape 2 -->
            <div class="card">
                <div class="card-content" style="text-align: center;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #00A551, #007A3D); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 28px; font-weight: bold; margin: 0 auto 20px;">
                        2
                    </div>
                    <h3>Réservez</h3>
                    <p>
                        Consultez les détails, photos et avis. Choisissez vos dates 
                        et effectuez votre réservation en toute sécurité.
                    </p>
                </div>
            </div>
            
            <!-- Étape 3 -->
            <div class="card">
                <div class="card-content" style="text-align: center;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #00A551, #007A3D); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 28px; font-weight: bold; margin: 0 auto 20px;">
                        3
                    </div>
                    <h3>Profitez</h3>
                    <p>
                        Recevez les instructions d'arrivée, récupérez les clés 
                        et profitez de votre séjour dans votre nouveau logement.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Appel à l'action Propriétaires -->
<section class="perso" >
    <div class="container" style="text-align: center; padding: 60px 20px;">
        <h2 style="font-size: 36px; margin-bottom: 20px;">
            Vous êtes propriétaire ?
        </h2>
        <p style="font-size: 20px; margin-bottom: 32px; max-width: 700px; margin-left: auto; margin-right: auto;">
            Rejoignez SUNU-LOGIS et mettez votre bien en location. 
            Des milliers de locataires potentiels vous attendent.
        </p>
        <a href="inscription.php" class="btn btn-secondary btn-lg">
            Mettre mon bien en location
        </a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>