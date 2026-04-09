<?php
// ============================================
// GRÂMASÉDUCTION — AdminController
// ============================================

class AdminController {

    public function handle(string $method, array $parts, array $body): void {
        $action = $parts[1] ?? '';

        switch ($action) {
            case 'login':
                if ($method === 'POST') $this->login($body);
                break;
            case 'logout':
                $this->logout();
                break;
            case 'stats':
                authAdmin();
                $this->stats();
                break;
            case 'check':
                $this->checkSession();
                break;
            default:
                jsonResponse(['error' => 'Action introuvable'], 404);
        }
    }

    // ── POST /api/admin/login ──────────────────────────────────────────
    private function login(array $body): void {
        $email    = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if (!$email || !$password) {
            jsonResponse(['error' => 'Email et mot de passe requis'], 422);
        }

        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password'])) {
            // Attendre 1 seconde pour limiter les attaques par force brute
            sleep(1);
            jsonResponse(['error' => 'Email ou mot de passe incorrect'], 401);
        }

        if (session_status() === PHP_SESSION_NONE) session_start();
        session_regenerate_id(true);
        $_SESSION['admin_id']  = $admin['id'];
        $_SESSION['admin_nom'] = $admin['nom'];

        jsonResponse([
            'success' => true,
            'nom'     => $admin['nom'],
            'message' => 'Connexion réussie',
        ]);
    }

    // ── GET /api/admin/logout ──────────────────────────────────────────
    private function logout(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        session_destroy();
        jsonResponse(['success' => true, 'message' => 'Déconnecté']);
    }

    // ── GET /api/admin/check ───────────────────────────────────────────
    private function checkSession(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!empty($_SESSION['admin_id'])) {
            jsonResponse(['logged' => true, 'nom' => $_SESSION['admin_nom']]);
        } else {
            jsonResponse(['logged' => false], 401);
        }
    }

    // ── GET /api/admin/stats ───────────────────────────────────────────
    private function stats(): void {
        $pdo = getDB();

        $stats = [
            'produits'   => (int)$pdo->query("SELECT COUNT(*) FROM produits WHERE is_active = 1")->fetchColumn(),
            'categories' => (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
            'commandes'  => (int)$pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
            'clients'    => (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn(),

            // Revenu RÉEL : uniquement commandes validées + livrées
            'revenu' => (float)$pdo->query(
                "SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut IN ('validee', 'livree')"
            )->fetchColumn(),

            // Revenu EN ATTENTE : commandes pas encore confirmées
            'revenu_en_attente' => (float)$pdo->query(
                "SELECT COALESCE(SUM(total), 0) FROM commandes WHERE statut = 'en_attente'"
            )->fetchColumn(),

            'commandes_en_attente' => (int)$pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'")->fetchColumn(),
            'commandes_validees'   => (int)$pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'validee'")->fetchColumn(),
            'commandes_livrees'    => (int)$pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'livree'")->fetchColumn(),

            // 5 dernières commandes
            'recentes' => $pdo->query(
                "SELECT id, nom, prenom, ville, total, statut, created_at FROM vue_commandes LIMIT 5"
            )->fetchAll(),

            // Ventes par catégorie — seulement commandes validées/livrées
            'par_categorie' => $pdo->query(
                "SELECT c.nom AS categorie,
                        COUNT(DISTINCT co.id) AS nb_ventes,
                        COALESCE(SUM(cd.quantite * cd.prix), 0) AS revenu
                 FROM categories c
                 LEFT JOIN produits p ON c.id = p.categorie_id
                 LEFT JOIN commande_details cd ON p.id = cd.produit_id
                 LEFT JOIN commandes co ON cd.commande_id = co.id
                    AND co.statut IN ('validee', 'livree')
                 GROUP BY c.id ORDER BY revenu DESC"
            )->fetchAll(),

            // Produits avec stock faible (< 5)
            'stock_faible' => $pdo->query(
                "SELECT p.id, p.nom, p.stock, c.nom AS categorie
                 FROM produits p JOIN categories c ON p.categorie_id = c.id
                 WHERE p.is_active = 1 AND p.stock < 5
                 ORDER BY p.stock ASC LIMIT 10"
            )->fetchAll(),
        ];

        jsonResponse($stats);
    }
}