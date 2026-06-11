<?php
// ============================================
// GRÂMASÉDUCTION — Configuration
// ============================================

define('DB_HOST',    'localhost');
define('DB_NAME',    'gramasedution');
define('DB_USER',    'root');
define('DB_PASS',    '');          // XAMPP : '' | Laragon : 'root'
define('DB_CHARSET', 'utf8mb4');

// ── Chemin web du projet détecté automatiquement ──────────────────────────
// Exemples :
//   http://localhost/gramasedution/  →  BASE_URL = '/gramasedution'
//   http://gramasedution.test/       →  BASE_URL = ''
//   http://localhost/                →  BASE_URL = ''
function getBaseUrl(): string {
    // DOCUMENT_ROOT  = /var/www/html  ou  C:/laragon/www
    // __FILE__ de config.php = …/gramasedution/api/config.php
    // On remonte de 2 niveaux (api/ puis gramasedution/) pour trouver la racine du projet
    $projectRoot = realpath(__DIR__ . '/../');          // = …/gramasedution
    $docRoot     = realpath($_SERVER['DOCUMENT_ROOT']); // = …/www

    if (!$projectRoot || !$docRoot) return '';

    // Chemin relatif du projet par rapport à DOCUMENT_ROOT
    $relative = str_replace($docRoot, '', $projectRoot);
    $relative = str_replace('\\', '/', $relative);     // Windows fix
    $relative = rtrim($relative, '/');

    return $relative; // ex: '/gramasedution' ou ''
}

define('BASE_URL', getBaseUrl());




// ============================================
// NOTIFICATIONS — WhatsApp (UltraMsg) + Email (Brevo)
// ============================================

// ── WHATSAPP via UltraMsg ─────────────────────────────────────────────
// Activation (5 minutes, essai gratuit 1 mois) :
//   1. Va sur https://ultramsg.com → créer un compte
//   2. Créer une instance → scanner le QR code avec ton WhatsApp Business
//   3. Copier l'Instance ID et le Token dans les champs ci-dessous
//   4. Le numéro admin est le numéro WhatsApp Business scanné
define('NOTIF_ULTRAMSG_TOKEN',    'uux8w71lmj9j2dr4');   // Ex: 'abcd1234xyz'
define('NOTIF_ULTRAMSG_INSTANCE', 'instance169311');   // Ex: 'instance12345'
define('NOTIF_WHATSAPP_ADMIN',    '22960585950');   // Ex: '22997112233' (sans + ni espaces)

// ── EMAIL via BREVO ───────────────────────────────────────────────────
// IMPORTANT pour éviter les spams :-
//   Dans Brevo → Expéditeurs → Ajouter un domaine → utiliser le domaine
//   gratuit fourni par Brevo (ex: smtp-relay.brevo.com)
//   OU vérifier ton adresse email dans Paramètres > Expéditeurs
define('NOTIF_BREVO_API_KEY', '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');
define('NOTIF_EMAIL_ADMIN',   'djaffmanakel259451@gmail.com');
define('NOTIF_EMAIL_FROM',    'djaffmanakel259451@gmail.com');

// false = désactiver sans effacer la config
define('NOTIF_ENABLED', true);

// ── Connexion PDO unique ───────────────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            jsonResponse(['error' => 'Connexion DB impossible : ' . $e->getMessage()], 500);
        }
    }
    return $pdo;
}

// ── Réponse JSON standardisée ─────────────────────────────────────────────
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Vérification session admin ────────────────────────────────────────────
function authAdmin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['admin_id'])) {
        jsonResponse(['error' => 'Accès non autorisé. Veuillez vous connecter.'], 401);
    }
}

// ── Récupérer le body JSON ────────────────────────────────────────────────
function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}