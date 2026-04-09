<?php
// ============================================
// GRÂMASÉDUCTION — CommandeController
require_once __DIR__ . '/../../NotificationService.php';
// ============================================

class CommandeController {

    public function handle(string $method, array $parts, array $body): void {
        $id = isset($parts[1]) && is_numeric($parts[1]) ? (int)$parts[1] : null;

        switch ($method) {
            case 'GET':
                authAdmin();
                $id ? $this->getOne($id) : $this->getAll();
                break;
            case 'POST':
                $this->create($body);
                break;
            case 'PUT':
                authAdmin();
                $this->updateStatut($id, $body);
                break;
            default:
                jsonResponse(['error' => 'Méthode non supportée'], 405);
        }
    }

    // ── GET /api/commandes ─────────────────────────────────────────────
    private function getAll(): void {
        $pdo    = getDB();
        $statut = $_GET['statut'] ?? null;
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $where  = [];
        $params = [];

        if ($statut && in_array($statut, ['en_attente', 'validee', 'livree'])) {
            $where[]  = 'v.statut = ?';
            $params[] = $statut;
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $pdo->prepare("SELECT COUNT(*) FROM vue_commandes v $whereStr");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM vue_commandes v $whereStr ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);

        jsonResponse([
            'data'  => $stmt->fetchAll(),
            'total' => $total,
            'page'  => $page,
            'pages' => (int)ceil($total / $limit),
        ]);
    }

    // ── GET /api/commandes/{id} ────────────────────────────────────────
    private function getOne(int $id): void {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM vue_commandes WHERE id = ?");
        $stmt->execute([$id]);
        $commande = $stmt->fetch();

        if (!$commande) {
            jsonResponse(['error' => 'Commande introuvable'], 404);
        }

        // Détails des articles commandés
        $det = $pdo->prepare(
            "SELECT cd.quantite, cd.prix AS prix_unitaire,
                    (cd.quantite * cd.prix) AS sous_total,
                    p.nom, p.image_principale
             FROM commande_details cd
             JOIN produits p ON cd.produit_id = p.id
             WHERE cd.commande_id = ?"
        );
        $det->execute([$id]);
        $commande['details'] = $det->fetchAll();

        jsonResponse($commande);
    }

    // ── POST /api/commandes ────────────────────────────────────────────
    private function create(array $body): void {
        // Validation des champs obligatoires
        $required = ['nom', 'prenom', 'telephone', 'adresse', 'ville', 'items'];
        foreach ($required as $field) {
            if (empty($body[$field])) {
                jsonResponse(['error' => "Le champ '$field' est requis"], 422);
            }
        }

        if (!is_array($body['items']) || count($body['items']) === 0) {
            jsonResponse(['error' => 'Le panier est vide'], 422);
        }

        $pdo = getDB();
        $pdo->beginTransaction();

        try {
            // 1. Créer le client
            $clientStmt = $pdo->prepare(
                "INSERT INTO clients (nom, prenom, telephone, adresse, ville, email) VALUES (?,?,?,?,?,?)"
            );
            $clientStmt->execute([
                trim($body['nom']),
                trim($body['prenom']),
                trim($body['telephone']),
                trim($body['adresse']),
                trim($body['ville']),
                trim($body['email'] ?? ''),
            ]);
            $clientId = (int)$pdo->lastInsertId();

            // 2. Vérifier le stock et calculer le total réel (depuis la DB, pas depuis le client)
            $total = 0.0;
            $items = [];

            foreach ($body['items'] as $item) {
                $prodId  = (int)($item['id'] ?? 0);
                $qty     = (int)($item['qty'] ?? 1);

                if ($prodId <= 0 || $qty <= 0) {
                    throw new Exception("Article invalide dans le panier");
                }

                $prodStmt = $pdo->prepare("SELECT id, nom, prix, stock FROM produits WHERE id = ? AND is_active = 1");
                $prodStmt->execute([$prodId]);
                $prod = $prodStmt->fetch();

                if (!$prod) {
                    throw new Exception("Produit #$prodId introuvable ou indisponible");
                }
                if ($prod['stock'] < $qty) {
                    throw new Exception("Stock insuffisant pour '{$prod['nom']}' (disponible : {$prod['stock']})");
                }

                $items[] = [
                    'id'    => $prodId,
                    'qty'   => $qty,
                    'prix'  => (float)$prod['prix'],
                    'nom'   => $prod['nom'],
                ];
                $total += (float)$prod['prix'] * $qty;
            }

            // 3. Créer la commande
            $cmdStmt = $pdo->prepare(
                "INSERT INTO commandes (client_id, total, message) VALUES (?,?,?)"
            );
            $cmdStmt->execute([$clientId, $total, trim($body['message'] ?? '')]);
            $commandeId = (int)$pdo->lastInsertId();

            // 4. Insérer les détails + décrémenter les stocks
            foreach ($items as $item) {
                $pdo->prepare(
                    "INSERT INTO commande_details (commande_id, produit_id, quantite, prix) VALUES (?,?,?,?)"
                )->execute([$commandeId, $item['id'], $item['qty'], $item['prix']]);

                $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?")
                    ->execute([$item['qty'], $item['id']]);
            }

            $pdo->commit();

            // ── Notifications WhatsApp + Email ─────────────────────
            if (defined('NOTIF_ENABLED') && NOTIF_ENABLED) {
                try {
                    $notif = new NotificationService();
                    $notif->nouvelleCommande([
                        'nom'       => trim($body['nom']),
                        'prenom'    => trim($body['prenom']),
                        'telephone' => trim($body['telephone']),
                        'adresse'   => trim($body['adresse']),
                        'ville'     => trim($body['ville']),
                        'email'     => trim($body['email'] ?? ''),
                        'message'   => trim($body['message'] ?? ''),
                    ], $items, $total);
                } catch (\Throwable $e) {
                    // Ne jamais bloquer la commande à cause d'une notif
                    error_log('[GRAMAS] Notification error: ' . $e->getMessage());
                }
            }

            jsonResponse([
                'success'     => true,
                'commande_id' => $commandeId,
                'total'       => $total,
                'message'     => 'Commande enregistrée avec succès ! Nous vous contacterons bientôt.',
            ], 201);

        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['error' => $e->getMessage()], 400);
        }
    }

    // ── PUT /api/commandes/{id} ────────────────────────────────────────
    private function updateStatut(?int $id, array $body): void {
        if (!$id) jsonResponse(['error' => 'ID requis'], 422);

        $statut = $body['statut'] ?? '';
        $allowed = ['en_attente', 'validee', 'livree'];

        if (!in_array($statut, $allowed)) {
            jsonResponse(['error' => "Statut invalide. Valeurs acceptées : " . implode(', ', $allowed)], 422);
        }

        getDB()->prepare("UPDATE commandes SET statut = ? WHERE id = ?")->execute([$statut, $id]);
        jsonResponse(['success' => true, 'message' => 'Statut mis à jour']);
    }
}