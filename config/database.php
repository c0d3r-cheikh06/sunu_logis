<?php
/**
 * CONFIGURATION DE LA BASE DE DONNÉES
 * SUNU-LOGIS - Plateforme de réservation de logements
 * 
 * Ce fichier contient les paramètres de connexion à la base de données MySQL
 */

// Paramètres de connexion à la base de données
define('DB_HOST', 'localhost');        // Hôte de la base de données
define('DB_NAME', 'sunu_logis');       // Nom de la base de données
define('DB_USER', 'root');             // Utilisateur de la base de données
define('DB_PASS', '');                 // Mot de passe (vide par défaut sur XAMPP/WAMP)
define('DB_CHARSET', 'utf8mb4');       // Encodage des caractères

/**
 * Fonction de connexion à la base de données
 * Retourne un objet PDO pour interagir avec MySQL
 */
function getDatabase() {
    static $pdo = null;
    
    // Si la connexion n'existe pas encore, on la crée
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,    // Active les exceptions
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,          // Récupération en tableau associatif
                PDO::ATTR_EMULATE_PREPARES   => false,                     // Désactive l'émulation (sécurité)
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            // En cas d'erreur, on affiche un message et on arrête le script
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }
    
    return $pdo;
}

/**
 * Fonction utilitaire pour exécuter une requête SELECT
 * 
 * @param string $sql La requête SQL
 * @param array $params Les paramètres de la requête (optionnel)
 * @return array|false Les résultats ou false en cas d'erreur
 */
function executeQuery($sql, $params = []) {
    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Erreur SQL : " . $e->getMessage());
        return false;
    }
}

/**
 * Fonction utilitaire pour exécuter une requête INSERT/UPDATE/DELETE
 * 
 * @param string $sql La requête SQL
 * @param array $params Les paramètres de la requête (optionnel)
 * @return bool|int True/ID inséré en cas de succès, false en cas d'erreur
 */
function executeUpdate($sql, $params = []) {
    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Si c'est un INSERT, on retourne le dernier ID inséré
        if (stripos($sql, 'INSERT') === 0) {
            return $pdo->lastInsertId();
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Erreur SQL : " . $e->getMessage());
        return false;
    }
}

/**
 * Fonction utilitaire pour récupérer une seule ligne
 * 
 * @param string $sql La requête SQL
 * @param array $params Les paramètres de la requête (optionnel)
 * @return array|false Le résultat ou false en cas d'erreur
 */
function fetchOne($sql, $params = []) {
    try {
        $pdo = getDatabase();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Erreur SQL : " . $e->getMessage());
        return false;
    }
}
?>