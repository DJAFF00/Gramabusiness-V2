<?php
// ============================================
// GRÂMASÉDUCTION — CategorieController
// ============================================

class CategorieController {

    public function handle(string $method, array $parts, array $body): void {
        $id = isset($parts[1]) && is_numeric($parts[1]) ? (int)$parts[1] : null;

        switch ($method) {
            case 'GET':
                $this->getAll();
                break;
            case 'POST':
                authAdmin();
                $this->create($body);
                break;
            case 'PUT':
                authAdmin();
                $this->update($id, $body);
                break;
            case 'DELETE':
                authAdmin();
                $this->delete($id);
                break;
            default:
                jsonResponse(['error' => 'Méthode non supportée'], 405);
        }
    }

    // ── GET /api/categories ────────────────────────────────────────────
    private function getAll(): void {
        $pdo  = getDB();
        $stmt = $pdo->query(
            "SELECT c.id, c.nom, c.slug, c.description,
                    COUNT(p.id) AS nb_produits
             FROM categories c
             LEFT JOIN produits p ON c.id = p.categorie_id AND p.is_active = 1
             GROUP BY c.id
             ORDER BY c.nom ASC"
        );
        jsonResponse($stmt->fetchAll());
    }

    // ── POST /api/categories ───────────────────────────────────────────
    private function create(array $body): void {
        $nom  = trim($body['nom'] ?? '');
        $desc = trim($body['description'] ?? '');

        if (!$nom) jsonResponse(['error' => 'Le nom est requis'], 422);

        // Générer le slug automatiquement
        $slug = $this->makeSlug($nom);

        // Vérifier l'unicité du slug
        $pdo   = getDB();
        $check = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
        $check->execute([$slug]);
        if ($check->fetch()) {
            $slug .= '-' . time(); // rendre unique si collision
        }

        $pdo->prepare("INSERT INTO categories (nom, slug, description) VALUES (?,?,?)")
            ->execute([$nom, $slug, $desc ?: null]);

        jsonResponse(['success' => true, 'message' => 'Catégorie créée', 'slug' => $slug], 201);
    }

    // ── PUT /api/categories/{id} ───────────────────────────────────────
    private function update(?int $id, array $body): void {
        if (!$id) jsonResponse(['error' => 'ID requis'], 422);

        $nom  = trim($body['nom'] ?? '');
        $desc = trim($body['description'] ?? '');

        if (!$nom) jsonResponse(['error' => 'Le nom est requis'], 422);

        getDB()->prepare("UPDATE categories SET nom=?, description=? WHERE id=?")
               ->execute([$nom, $desc ?: null, $id]);

        jsonResponse(['success' => true, 'message' => 'Catégorie mise à jour']);
    }

    // ── DELETE /api/categories/{id} ────────────────────────────────────
    private function delete(?int $id): void {
        if (!$id) jsonResponse(['error' => 'ID requis'], 422);

        $pdo = getDB();

        // Vérifier qu'aucun produit actif n'utilise cette catégorie
        $check = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE categorie_id = ? AND is_active = 1");
        $check->execute([$id]);
        if ((int)$check->fetchColumn() > 0) {
            jsonResponse(['error' => 'Impossible de supprimer : des produits utilisent cette catégorie'], 409);
        }

        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Catégorie supprimée']);
    }

    private function makeSlug(string $text): string {
        $text = mb_strtolower($text, 'UTF-8');
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim($text, '-');
    }
}