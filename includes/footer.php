</main>
    
    <!-- Pied de page -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <!-- Section À Propos -->
                <div class="footer-section">
                    <h3>À Propos</h3>
                    <p>
                        SUNU-LOGIS est la plateforme de confiance pour trouver 
                        votre logement idéal au Sénégal. Nous connectons 
                        propriétaires et locataires dans un environnement sécurisé 
                        et transparent.
                    </p>
                </div>
                
                <!-- Section Liens Rapides -->
                <div class="footer-section">
                    <h3>Liens Rapides</h3>
                    <ul>
                        <li><a href="/sunu_logis/index.php">Accueil</a></li>
                        <li><a href="/sunu_logis/recherche.php">Rechercher un logement</a></li>
                        <li><a href="/sunu_logis/inscription.php">Devenir propriétaire</a></li>
                        <li><a href="#">Comment ça marche</a></li>
                        <li><a href="#">FAQ</a></li>
                    </ul>
                </div>
                
                <!-- Section Support -->
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul>
                        <li><a href="#">Centre d'aide</a></li>
                        <li><a href="#">Conditions d'utilisation</a></li>
                        <li><a href="#">Politique de confidentialité</a></li>
                        <li><a href="#">Signaler un problème</a></li>
                        <li><a href="#">Nous contacter</a></li>
                    </ul>
                </div>
                
                <!-- Section Contact -->
                <div class="footer-section">
                    <h3>Contact</h3>
                    <ul>
                        <li>✉︎ Email: contact@sunu-logis.sn</li>
                        <li>☎ Téléphone: +221 33 123 45 67</li>
                        <li>⚲ Adresse: Dakar, Sénégal</li>
                        <li style="margin-top: 16px;">
                            <a href="#" style="margin-right: 12px;">ⓕFacebook</a>
                            <a href="#" style="margin-right: 12px;">𝕏Twitter</a>
                            <a href="#">🅾Instagram</a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> SUNU-LOGIS. Tous droits réservés. Fait avec ❤︎ au Sénégal</p>
            </div>
        </div>
    </footer>
    
    <!-- Scripts JavaScript -->
    <script src="/sunu_logis/js/main.js"></script>
    <?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>