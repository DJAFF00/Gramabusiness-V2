<?php
// ============================================
// GRÂMASÉDUCTION — Router API principal
// ============================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/CategorieController.php';
require_once __DIR__ . '/controllers/CommandeController.php';
require_once __DIR__ . '/controllers/AdminController.php';

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) session_start();

// Répondre aux requêtes OPTIONS (preflight CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

// Extraire l'URI et la méthode
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = preg_replace('#^/gramasedution/api#', '', $uri); // Adapter si sous-dossier différent
$uri    = trim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];
$parts  = $uri !== '' ? explode('/', $uri) : [];
$body   = getBody();

// Dispatcher
$resource = $parts[0] ?? '';

switch ($resource) {
    case 'produits':
        (new ProduitController())->handle($method, $parts, $body);
        break;

    case 'categories':
        (new CategorieController())->handle($method, $parts, $body);
        break;

    case 'commandes':
        (new CommandeController())->handle($method, $parts, $body);
        break;

    case 'admin':
        (new AdminController())->handle($method, $parts, $body);
        break;

    default:
        jsonResponse(['error' => 'Route introuvable', 'uri' => $uri], 404);
}