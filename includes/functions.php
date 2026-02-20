<?php
/**
 * FONCTIONS UTILITAIRES
 * SUNU-LOGIS - Plateforme de réservation de logements
 * 
 * Ce fichier contient toutes les fonctions réutilisables du site
 */

// Démarrage de la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sécurise une chaîne de caractères pour l'affichage HTML
 * Prévient les attaques XSS (Cross-Site Scripting)
 */
function secure($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Vérifie si un utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Vérifie si l'utilisateur connecté est un propriétaire
 */
function isProprietaire() {
    return isset($_SESSION['type_utilisateur']) && $_SESSION['type_utilisateur'] === 'proprietaire';
}

/**
 * Redirige vers une page avec un message
 */
function redirect($page, $message = null, $type = 'info') {
    if ($message) {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    header("Location: $page");
    exit();
}

/**
 * Affiche un message flash (message temporaire)
 */
function displayFlashMessage() {
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message_type'] ?? 'info';
        $message = $_SESSION['message'];
        
        $class = 'message-' . $type;
        echo "<div class='flash-message $class'>" . secure($message) . "</div>";
        
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

/**
 * Formate un prix en FCFA
 */
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' FCFA';
}

/**
 * Formate une date en français
 */
function formatDate($date) {
    $mois = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
        5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
        9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre'
    ];
    
    $timestamp = strtotime($date);
    $jour = date('d', $timestamp);
    $mois_num = date('n', $timestamp);
    $annee = date('Y', $timestamp);
    
    return $jour . ' ' . $mois[$mois_num] . ' ' . $annee;
}

/**
 * Calcule le nombre de jours entre deux dates
 */
function calculateDays($date_debut, $date_fin) {
    $debut = new DateTime($date_debut);
    $fin = new DateTime($date_fin);
    $interval = $debut->diff($fin);
    return $interval->days;
}

/**
 * Upload d'une image avec validation
 */
function uploadImage($file, $destination_folder, $max_size = 5242880) {
    // Vérifie si un fichier a été uploadé
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Vérifie la taille du fichier (5 Mo par défaut)
    if ($file['size'] > $max_size) {
        return false;
    }
    
    // Vérifie le type MIME
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed_types)) {
        return false;
    }
    
    // Génère un nom de fichier unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $destination = $destination_folder . '/' . $filename;
    
    // Crée le dossier s'il n'existe pas
    if (!is_dir($destination_folder)) {
        mkdir($destination_folder, 0755, true);
    }
    
    // Déplace le fichier uploadé
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $filename;
    }
    
    return false;
}

/**
 * Valide un email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valide un numéro de téléphone sénégalais
 */
function isValidPhoneSN($phone) {
    // Format accepté: +221 XX XXX XX XX ou 77 XXX XX XX
    $pattern = '/^(\+221\s?)?[0-9]{2}\s?[0-9]{3}\s?[0-9]{2}\s?[0-9]{2}$/';
    return preg_match($pattern, $phone);
}

/**
 * Hash un mot de passe de manière sécurisée
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Vérifie un mot de passe hashé
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Génère un token aléatoire sécurisé
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Nettoie une chaîne pour créer un slug (URL-friendly)
 */
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    
    return empty($text) ? 'n-a' : $text;
}

/**
 * Récupère les équipements sous forme de tableau
 */
function getEquipements() {
    return [
        'wifi' => 'Wi-Fi',
        'climatisation' => 'Climatisation',
        'cuisine_equipee' => 'Cuisine équipée',
        'parking' => 'Parking',
        'piscine' => 'Piscine',
        'jardin' => 'Jardin',
        'balcon' => 'Balcon',
        'ascenseur' => 'Ascenseur',
        'securite_24h' => 'Sécurité 24h/24',
        'eau_chaude' => 'Eau chaude',
        'machine_laver' => 'Machine à laver',
        'television' => 'Télévision',
        'ventilateur' => 'Ventilateur',
        'barbecue' => 'Barbecue',
        'cuisine_partagee' => 'Cuisine partagée'
    ];
}

/**
 * Récupère les villes principales du Sénégal
 */
function getVillesSenegal() {
    return [
        'Dakar',
        'Thiès',
        'Saint-Louis',
        'Kaolack',
        'Ziguinchor',
        'Mbour',
        'Tambacounda',
        'Louga',
        'Diourbel',
        'Kolda',
        'Rufisque',
        'Fatick',
        'Touba',
        'Richard-Toll',
        'Matam'
    ];
}

/**
 * Récupère les quartiers de Dakar
 */
function getQuartiersDakar() {
    return [
        'Plateau',
        'Médina',
        'Almadies',
        'Mermoz',
        'Sacré-Cœur',
        'Ouakam',
        'Ngor',
        'Yoff',
        'Parcelles Assainies',
        'Grand Yoff',
        'HLM',
        'Fann',
        'Point E',
        'Liberté 6',
        'Dieuppeul',
        'Keur Massar',
        'Pikine',
        'Guédiawaye'
    ];
}

/**
 * Tronque un texte à une longueur donnée
 */
function truncate($text, $length = 150, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Calcule la note moyenne et met à jour le logement
 */
function updateLogementRating($logement_id) {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDatabase();
    
    // Calcule la moyenne des notes
    $sql = "SELECT AVG(note) as moyenne, COUNT(*) as total 
            FROM avis 
            WHERE logement_id = ? AND statut = 'publie'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$logement_id]);
    $result = $stmt->fetch();
    
    // Met à jour le logement
    $sql_update = "UPDATE logements 
                   SET note_moyenne = ?, nombre_avis = ? 
                   WHERE id = ?";
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->execute([
        round($result['moyenne'], 2),
        $result['total'],
        $logement_id
    ]);
}

/**
 * Vérifie si une période est disponible pour un logement
 */
function isDateRangeAvailable($logement_id, $date_debut, $date_fin, $exclude_reservation_id = null) {
    require_once __DIR__ . '/../config/database.php';
    $pdo = getDatabase();
    
    $sql = "SELECT COUNT(*) as count 
            FROM reservations 
            WHERE logement_id = ? 
            AND statut IN ('confirmee', 'en_attente')
            AND (
                (date_debut <= ? AND date_fin >= ?) OR
                (date_debut <= ? AND date_fin >= ?) OR
                (date_debut >= ? AND date_fin <= ?)
            )";
    
    $params = [$logement_id, $date_debut, $date_debut, $date_fin, $date_fin, $date_debut, $date_fin];
    
    if ($exclude_reservation_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_reservation_id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    
    return $result['count'] == 0;
}

/**
 * Génère une référence de transaction unique
 */
function generateTransactionReference() {
    return 'SL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
}
?>