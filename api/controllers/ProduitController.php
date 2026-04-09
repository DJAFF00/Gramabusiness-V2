<?php
// ============================================
// GRÂMASÉDUCTION — ProduitController
// ============================================

class ProduitController {

    public function handle(string $method, array $parts, array $body): void {
        $id = isset($parts[1]) && is_numeric($parts[1]) ? (int)$parts[1] : null;

        // PHP ne peuple pas $_FILES sur PUT.
        // Le dashboard envoie toujours POST + _method=PUT pour les mises à jour.
        $realMethod = strtoupper($_POST['_method'] ?? $method);

        switch ($realMethod) {
            case 'GET':
                $id ? $this->getOne($id) : $this->getAll();
                break;
            case 'POST':
                authAdmin();
                $this->create();
                break;
            case 'PUT':
            case 'PATCH':
                authAdmin();
                $updateId = $id ?? (int)($_POST['_id'] ?? 0);
                $this->update($updateId);
                break;
            case 'DELETE':
                authAdmin();
                $this->delete($id);
                break;
            default:
                jsonResponse(['error' => 'Méthode non supportée'], 405);
        }
    }

    // ── GET /api/produits ──────────────────────────────────────────────
    private function getAll(): void {
        $pdo    = getDB();
        $cat    = $_GET['cat']  ?? null;
        $search = $_GET['q']    ?? null;
        $sort   = $_GET['sort'] ?? 'recent';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = (int)($_GET['limit'] ?? 8);
        $offset = ($page - 1) * $limit;

        $where  = ['p.is_active = 1'];
        $params = [];

        if ($cat) { $where[] = 'c.slug = ?'; $params[] = $cat; }
        if ($search) {
            $where[] = '(p.nom LIKE ? OR p.description LIKE ?)';
            $params[] = "%$search%"; $params[] = "%$search%";
        }
        // Filtre par badge (ex: ?badge=New,Promo)
        $badges = $_GET['badge'] ?? null;
        if ($badges) {
            $badgeList = array_map('trim', explode(',', $badges));
            $placeholders = implode(',', array_fill(0, count($badgeList), '?'));
            $where[] = "p.badge IN ($placeholders)";
            $params = array_merge($params, $badgeList);
        }

        $whereStr = 'WHERE ' . implode(' AND ', $where);
        $orderBy  = match ($sort) {
            'price_asc'  => 'p.prix ASC',
            'price_desc' => 'p.prix DESC',
            'name'       => 'p.nom ASC',
            default      => 'p.created_at DESC',
        };

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM produits p JOIN categories c ON p.categorie_id = c.id $whereStr");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT p.id, p.nom, p.description, p.prix, p.stock,
                    p.image_principale, p.badge, p.created_at,
                    c.nom AS categorie, c.slug AS categorie_slug
             FROM produits p JOIN categories c ON p.categorie_id = c.id
             $whereStr ORDER BY $orderBy LIMIT $limit OFFSET $offset"
        );
        $stmt->execute($params);
        $produits = $stmt->fetchAll();

        foreach ($produits as &$p) {
            $p['prix']  = (float)$p['prix'];
            $p['stock'] = (int)$p['stock'];
        }

        jsonResponse(['data' => $produits, 'total' => $total, 'page' => $page,
                      'pages' => (int)ceil($total / $limit), 'limit' => $limit]);
    }

    // ── GET /api/produits/{id} ─────────────────────────────────────────
    private function getOne(int $id): void {
        $pdo  = getDB();
        $stmt = $pdo->prepare(
            "SELECT p.*, c.nom AS categorie, c.slug AS categorie_slug
             FROM produits p JOIN categories c ON p.categorie_id = c.id
             WHERE p.id = ? AND p.is_active = 1"
        );
        $stmt->execute([$id]);
        $produit = $stmt->fetch();
        if (!$produit) jsonResponse(['error' => 'Produit introuvable'], 404);

        $imgs = $pdo->prepare("SELECT image FROM produit_images WHERE produit_id = ? ORDER BY ordre");
        $imgs->execute([$id]);
        $produit['images'] = $imgs->fetchAll(PDO::FETCH_COLUMN);
        $produit['prix']   = (float)$produit['prix'];
        $produit['stock']  = (int)$produit['stock'];

        jsonResponse($produit);
    }

    // ── POST /api/produits  (CRÉATION) ────────────────────────────────
    private function create(): void {
        $nom          = trim($_POST['nom'] ?? '');
        $categorie_id = (int)($_POST['categorie_id'] ?? 0);
        $description  = trim($_POST['description'] ?? '');
        $prix         = (float)($_POST['prix'] ?? 0);
        $stock        = (int)($_POST['stock'] ?? 0);
        $badge        = trim($_POST['badge'] ?? '');

        if (!$nom)          jsonResponse(['error' => 'Le nom est requis'], 422);
        if (!$categorie_id) jsonResponse(['error' => 'La catégorie est requise'], 422);
        if ($prix <= 0)     jsonResponse(['error' => 'Le prix doit être supérieur à 0'], 422);

        $image = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image = $this->doUpload($_FILES['image']);
            if ($image === false) {
                jsonResponse(['error' => 'Image invalide (jpg/png/webp, max 5 MB)'], 422);
            }
        }

        $pdo  = getDB();
        $stmt = $pdo->prepare(
            "INSERT INTO produits (categorie_id, nom, description, prix, stock, image_principale, badge)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$categorie_id, $nom, $description, $prix, $stock, $image, $badge ?: null]);
        $newId = (int)$pdo->lastInsertId();

        jsonResponse(['success' => true, 'id' => $newId, 'image' => $image,
                      'message' => 'Produit créé avec succès'], 201);
    }

    // ── POST /api/produits/{id} + _method=PUT  (MODIFICATION) ─────────
    private function update(int $id): void {
        if (!$id) jsonResponse(['error' => 'ID requis'], 422);

        $pdo   = getDB();
        $check = $pdo->prepare("SELECT id, image_principale FROM produits WHERE id = ?");
        $check->execute([$id]);
        $existing = $check->fetch();
        if (!$existing) jsonResponse(['error' => 'Produit introuvable'], 404);

        $nom          = trim($_POST['nom']          ?? '');
        $categorie_id = (int)($_POST['categorie_id'] ?? 0);
        $description  = trim($_POST['description']  ?? '');
        $prix         = (float)($_POST['prix']      ?? 0);
        $stock        = (int)($_POST['stock']       ?? 0);
        $badge        = trim($_POST['badge']        ?? '');

        if (!$nom) jsonResponse(['error' => 'Le nom est requis'], 422);

        // Conserver l'image existante par défaut
        $image = $existing['image_principale'];

        if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploaded = $this->doUpload($_FILES['image']);
            if ($uploaded === false) jsonResponse(['error' => 'Image invalide (jpg/png/webp, max 5 MB)'], 422);
            $image = $uploaded;
        }

        $pdo->prepare(
            "UPDATE produits
             SET categorie_id=?, nom=?, description=?, prix=?, stock=?, badge=?, image_principale=?
             WHERE id=?"
        )->execute([$categorie_id, $nom, $description, $prix, $stock, $badge ?: null, $image, $id]);

        jsonResponse(['success' => true, 'image' => $image, 'message' => 'Produit mis à jour']);
    }

    // ── DELETE /api/produits/{id} ──────────────────────────────────────
    private function delete(?int $id): void {
        if (!$id) jsonResponse(['error' => 'ID requis'], 422);
        getDB()->prepare("UPDATE produits SET is_active = 0 WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Produit supprimé']);
    }

    // ── Upload image ───────────────────────────────────────────────────
    // Retourne le chemin web (ex: /gramasedution/uploads/produits/xx.jpg)
    // ou false si échec.
    // Le préfixe BASE_URL est calculé automatiquement dans config.php.
    private function doUpload(array $file): string|false {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $max_size      = 5 * 1024 * 1024; // 5 MB

        if ($file['error'] !== UPLOAD_ERR_OK) return false;
        if ($file['size'] > $max_size)        return false;

        // Vérifier le vrai type MIME via les octets du fichier
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed_types)) return false;

        // Extension depuis le MIME réel
        $extMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
        $ext    = $extMap[$mime] ?? 'jpg';

        // ── Chemin physique ───────────────────────────────────────────
        // __DIR__ = …/gramasedution/api/controllers
        // ../../   = …/gramasedution/
        $projectRoot = realpath(__DIR__ . '/../../');
        if (!$projectRoot) {
            error_log('[GRAMAS] realpath(__DIR__/../../) a retourné false');
            return false;
        }

        $uploadDir = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'produits' . DIRECTORY_SEPARATOR;

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                error_log('[GRAMAS] Impossible de créer le dossier : ' . $uploadDir);
                return false;
            }
        }

        if (!is_writable($uploadDir)) {
            error_log('[GRAMAS] Dossier non inscriptible : ' . $uploadDir);
            return false;
        }

        $filename = uniqid('prod_') . '_' . time() . '.' . $ext;
        $dest     = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            error_log('[GRAMAS] move_uploaded_file échoué — source: '
                . $file['tmp_name'] . ' — dest: ' . $dest);
            return false;
        }

        // ── Chemin web ────────────────────────────────────────────────
        // BASE_URL = '' ou '/gramasedution' (détecté automatiquement dans config.php)
        // Résultat : '/gramasedution/uploads/produits/prod_xxx.jpg'
        //         ou '/uploads/produits/prod_xxx.jpg' si à la racine
        return BASE_URL . '/uploads/produits/' . $filename;
    }
}