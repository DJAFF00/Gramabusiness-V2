<?php
/**
 * GRÂMASÉDUCTION — Backend PHP (MVC structuré)
 * Point d'entrée : index.php
 * 
 * Structure recommandée :
 * /
 * ├── index.html           (Frontend)
 * ├── style.css
 * ├── app.js
 * ├── admin/
 * │   ├── login.html
 * │   └── dashboard.html
 * ├── database/
 * │   └── schema.sql
 * └── api/
 *     ├── config.php       (Configuration DB)
 *     ├── index.php      (Router)
 *     ├── controllers/
 *     │   ├── AdminController.php
 *     │   ├── ProduitController.php
 *     │   ├── CommandeController.php
 *     │   └── CategorieController.php
 *     └── models/
 *         ├── Produit.php
 *         ├── Commande.php
 *         └── Categorie.php
 */

// ==========================================
// api/config.php
// ==========================================
/*
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gramasedution');
define('DB_USER', 'root');
define('DB_PASS', 'votre_mot_de_passe');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Connexion base de données impossible']));
        }
    }
    return $pdo;
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function authAdmin() {
    session_start();
    if (empty($_SESSION['admin_id'])) {
        jsonResponse(['error' => 'Non autorisé'], 401);
    }
}
?>
*/


// ==========================================
// api/index.php — Router
// ==========================================
/*
<?php
require_once 'config.php';
require_once 'controllers/ProduitController.php';
require_once 'controllers/CommandeController.php';
require_once 'controllers/AdminController.php';
require_once 'controllers/CategorieController.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/api', '', $uri);
$method = $_SERVER['REQUEST_METHOD'];
$body = json_decode(file_get_contents('php://input'), true) ?? [];
$parts = explode('/', trim($uri, '/'));

switch ($parts[0]) {
    case 'produits':    (new ProduitController())->handle($method, $parts, $body); break;
    case 'categories':  (new CategorieController())->handle($method, $parts, $body); break;
    case 'commandes':   (new CommandeController())->handle($method, $parts, $body); break;
    case 'admin':       (new AdminController())->handle($method, $parts, $body); break;
    default: jsonResponse(['error' => 'Route introuvable'], 404);
}
?>
*/


// ==========================================
// controllers/ProduitController.php
// ==========================================
/*
<?php
class ProduitController {
    public function handle($method, $parts, $body) {
        $id = $parts[1] ?? null;
        switch ($method) {
            case 'GET':    $id ? $this->getOne($id) : $this->getAll(); break;
            case 'POST':   authAdmin(); $this->create($body); break;
            case 'PUT':    authAdmin(); $this->update($id, $body); break;
            case 'DELETE': authAdmin(); $this->delete($id); break;
        }
    }

    private function getAll() {
        $pdo = getDB();
        $cat = $_GET['cat'] ?? null;
        $search = $_GET['q'] ?? null;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 8;
        $offset = ($page - 1) * $limit;

        $where = ['p.is_active = 1'];
        $params = [];
        if ($cat) { $where[] = 'cat.slug = ?'; $params[] = $cat; }
        if ($search) { $where[] = 'p.nom LIKE ?'; $params[] = "%$search%"; }

        $whereStr = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT p.*, cat.nom AS categorie FROM produits p 
                JOIN categories cat ON p.categorie_id = cat.id 
                $whereStr ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $produits = $stmt->fetchAll();

        $total = $pdo->prepare("SELECT COUNT(*) FROM produits p JOIN categories cat ON p.categorie_id = cat.id $whereStr");
        $total->execute($params);

        jsonResponse([
            'data' => $produits,
            'total' => (int)$total->fetchColumn(),
            'page' => $page,
            'pages' => ceil($total->fetchColumn() / $limit)
        ]);
    }

    private function getOne($id) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT p.*, cat.nom AS categorie FROM produits p 
                                JOIN categories cat ON p.categorie_id = cat.id WHERE p.id = ?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if (!$p) jsonResponse(['error' => 'Produit introuvable'], 404);

        // Images galerie
        $imgs = $pdo->prepare("SELECT image FROM produit_images WHERE produit_id = ? ORDER BY ordre");
        $imgs->execute([$id]);
        $p['images'] = $imgs->fetchAll(PDO::FETCH_COLUMN);

        jsonResponse($p);
    }

    private function create($body) {
        $pdo = getDB();
        // Handle image upload
        $image = null;
        if (!empty($_FILES['image'])) {
            $image = $this->uploadImage($_FILES['image']);
        }
        $stmt = $pdo->prepare("INSERT INTO produits (categorie_id, nom, description, prix, stock, image_principale, badge) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$body['categorie_id'], $body['nom'], $body['description'], $body['prix'], $body['stock'], $image, $body['badge'] ?? null]);
        jsonResponse(['success' => true, 'id' => $pdo->lastInsertId()], 201);
    }

    private function update($id, $body) {
        $pdo = getDB();
        $stmt = $pdo->prepare("UPDATE produits SET categorie_id=?, nom=?, description=?, prix=?, stock=?, badge=? WHERE id=?");
        $stmt->execute([$body['categorie_id'], $body['nom'], $body['description'], $body['prix'], $body['stock'], $body['badge'] ?? null, $id]);
        jsonResponse(['success' => true]);
    }

    private function delete($id) {
        $pdo = getDB();
        $pdo->prepare("UPDATE produits SET is_active = 0 WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true]);
    }

    private function uploadImage($file) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($file['type'], $allowed)) return null;
        if ($file['size'] > 5 * 1024 * 1024) return null;

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $name = uniqid('img_') . '.' . $ext;
        $dest = __DIR__ . '/../uploads/' . $name;
        move_uploaded_file($file['tmp_name'], $dest);
        return '/uploads/' . $name;
    }
}
?>
*/


// ==========================================
// controllers/CommandeController.php
// ==========================================
/*
<?php
class CommandeController {
    public function handle($method, $parts, $body) {
        $id = $parts[1] ?? null;
        switch ($method) {
            case 'GET':  authAdmin(); $id ? $this->getOne($id) : $this->getAll(); break;
            case 'POST': $this->create($body); break;
            case 'PUT':  authAdmin(); $this->updateStatut($id, $body); break;
        }
    }

    private function getAll() {
        $pdo = getDB();
        $statut = $_GET['statut'] ?? null;
        $sql = "SELECT * FROM vue_commandes";
        $params = [];
        if ($statut) { $sql .= " WHERE statut = ?"; $params[] = $statut; }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse($stmt->fetchAll());
    }

    private function getOne($id) {
        $pdo = getDB();
        $cmd = $pdo->prepare("SELECT * FROM vue_commandes WHERE id = ?")->execute([$id]);
        $commande = $cmd->fetch();
        if (!$commande) jsonResponse(['error' => 'Commande introuvable'], 404);

        $det = $pdo->prepare("SELECT cd.*, p.nom FROM commande_details cd JOIN produits p ON cd.produit_id = p.id WHERE cd.commande_id = ?");
        $det->execute([$id]);
        $commande['details'] = $det->fetchAll();
        jsonResponse($commande);
    }

    private function create($body) {
        $pdo = getDB();
        // Validate
        $required = ['nom', 'prenom', 'telephone', 'adresse', 'ville', 'items'];
        foreach ($required as $f) {
            if (empty($body[$f])) jsonResponse(['error' => "Champ requis: $f"], 422);
        }

        $pdo->beginTransaction();
        try {
            // Créer client
            $stmt = $pdo->prepare("INSERT INTO clients (nom, prenom, telephone, adresse, ville) VALUES (?,?,?,?,?)");
            $stmt->execute([$body['nom'], $body['prenom'], $body['telephone'], $body['adresse'], $body['ville']]);
            $clientId = $pdo->lastInsertId();

            // Calculer total
            $total = 0;
            foreach ($body['items'] as $item) {
                $prod = $pdo->prepare("SELECT prix, stock FROM produits WHERE id = ? AND is_active = 1");
                $prod->execute([$item['id']]);
                $p = $prod->fetch();
                if (!$p) throw new Exception("Produit introuvable: " . $item['id']);
                if ($p['stock'] < $item['qty']) throw new Exception("Stock insuffisant: " . $item['id']);
                $total += $p['prix'] * $item['qty'];
            }

            // Créer commande
            $cmd = $pdo->prepare("INSERT INTO commandes (client_id, total, message) VALUES (?,?,?)");
            $cmd->execute([$clientId, $total, $body['message'] ?? null]);
            $commandeId = $pdo->lastInsertId();

            // Créer détails + baisser stock
            foreach ($body['items'] as $item) {
                $prod = $pdo->prepare("SELECT prix FROM produits WHERE id = ?")->execute([$item['id']]);
                $det = $pdo->prepare("INSERT INTO commande_details (commande_id, produit_id, quantite, prix) VALUES (?,?,?,?)");
                $det->execute([$commandeId, $item['id'], $item['qty'], $item['price']]);
                $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?")->execute([$item['qty'], $item['id']]);
            }

            $pdo->commit();
            jsonResponse(['success' => true, 'commande_id' => $commandeId], 201);
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['error' => $e->getMessage()], 400);
        }
    }

    private function updateStatut($id, $body) {
        $allowed = ['en_attente', 'validee', 'livree'];
        if (!in_array($body['statut'], $allowed)) jsonResponse(['error' => 'Statut invalide'], 422);
        getDB()->prepare("UPDATE commandes SET statut = ? WHERE id = ?")->execute([$body['statut'], $id]);
        jsonResponse(['success' => true]);
    }
}
?>
*/


// ==========================================
// controllers/AdminController.php
// ==========================================
/*
<?php
class AdminController {
    public function handle($method, $parts, $body) {
        $action = $parts[1] ?? null;
        if ($action === 'login' && $method === 'POST') $this->login($body);
        if ($action === 'logout') $this->logout();
        if ($action === 'stats') { authAdmin(); $this->stats(); }
    }

    private function login($body) {
        if (empty($body['email']) || empty($body['password'])) {
            jsonResponse(['error' => 'Email et mot de passe requis'], 422);
        }
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$body['email']]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($body['password'], $admin['password'])) {
            jsonResponse(['error' => 'Identifiants incorrects'], 401);
        }
        session_start();
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_nom'] = $admin['nom'];
        jsonResponse(['success' => true, 'nom' => $admin['nom']]);
    }

    private function logout() {
        session_start();
        session_destroy();
        jsonResponse(['success' => true]);
    }

    private function stats() {
        $pdo = getDB();
        $stats = [
            'produits' => $pdo->query("SELECT COUNT(*) FROM produits WHERE is_active=1")->fetchColumn(),
            'commandes' => $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
            'revenu' => $pdo->query("SELECT COALESCE(SUM(total),0) FROM commandes WHERE statut != 'en_attente'")->fetchColumn(),
            'clients' => $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn(),
            'recentes' => $pdo->query("SELECT * FROM vue_commandes LIMIT 5")->fetchAll(),
        ];
        jsonResponse($stats);
    }
}
?>
*/


// ==========================================
// controllers/CategorieController.php
// ==========================================
/*
<?php
class CategorieController {
    public function handle($method, $parts, $body) {
        $id = $parts[1] ?? null;
        switch ($method) {
            case 'GET':    $this->getAll(); break;
            case 'POST':   authAdmin(); $this->create($body); break;
            case 'PUT':    authAdmin(); $this->update($id, $body); break;
            case 'DELETE': authAdmin(); $this->delete($id); break;
        }
    }

    private function getAll() {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT c.*, COUNT(p.id) AS nb_produits FROM categories c LEFT JOIN produits p ON c.id = p.categorie_id AND p.is_active=1 GROUP BY c.id ORDER BY c.nom");
        jsonResponse($stmt->fetchAll());
    }

    private function create($body) {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $body['nom']));
        getDB()->prepare("INSERT INTO categories (nom, slug, description) VALUES (?,?,?)")->execute([$body['nom'], $slug, $body['description'] ?? null]);
        jsonResponse(['success' => true], 201);
    }

    private function update($id, $body) {
        getDB()->prepare("UPDATE categories SET nom=?, description=? WHERE id=?")->execute([$body['nom'], $body['description'] ?? null, $id]);
        jsonResponse(['success' => true]);
    }

    private function delete($id) {
        getDB()->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true]);
    }
}
?>
*/

echo "Backend PHP — Voir les commentaires pour le code complet.";
?>
