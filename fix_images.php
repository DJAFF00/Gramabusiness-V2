<?php
/**
 * GRÂMASÉDUCTION — fix_images.php
 * Corrige automatiquement les chemins d'images en base de données
 *
 * UTILISATION : http://localhost/gramasedution/fix_images.php
 * SUPPRIMER après utilisation.
 */
require_once __DIR__ . '/api/config.php';

$pdo = getDB();

// 1. Lire tous les produits avec image
$stmt = $pdo->query("SELECT id, nom, image_principale FROM produits WHERE image_principale IS NOT NULL AND image_principale != ''");
$produits = $stmt->fetchAll();

$fixes = [];

foreach ($produits as $p) {
    $path    = $p['image_principale'];
    $newPath = null;

    // Cas 1 : chemin commence par /uploads/ → il manque /gramasedution devant
    if (str_starts_with($path, '/uploads/')) {
        $newPath = '/gramasedution' . $path;
    }
    // Cas 2 : chemin est juste le nom de fichier sans /
    elseif (!str_starts_with($path, '/')) {
        $newPath = '/gramasedution/uploads/produits/' . $path;
    }
    // Cas 3 : chemin correct déjà (/gramasedution/uploads/...)
    // → rien à faire

    if ($newPath) {
        $fixes[] = ['id' => $p['id'], 'nom' => $p['nom'], 'old' => $path, 'new' => $newPath];
    }
}

// 2. Appliquer les corrections si on a cliqué sur le bouton
$applied = false;
if ($_POST['fix'] ?? false) {
    foreach ($fixes as $fix) {
        $pdo->prepare("UPDATE produits SET image_principale = ? WHERE id = ?")
            ->execute([$fix['new'], $fix['id']]);
    }
    $applied = true;
    // Recharger
    $stmt    = $pdo->query("SELECT id, nom, image_principale FROM produits WHERE image_principale IS NOT NULL AND image_principale != ''");
    $produits = $stmt->fetchAll();
}

?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Fix Images — GRÂMASÉDUCTION</title>
<style>
  body{font-family:monospace;background:#0d0618;color:#e2d9f3;padding:32px;max-width:960px;margin:0 auto}
  h1{color:#a78bfa;font-size:1.3rem;margin-bottom:8px}
  h2{color:#7c3aed;font-size:1rem;margin:24px 0 12px}
  table{width:100%;border-collapse:collapse;font-size:0.82rem}
  th{background:#1a0d2e;color:#6b6280;padding:8px 12px;text-align:left;font-weight:normal}
  td{padding:8px 12px;border-bottom:1px solid #1a0d2e;vertical-align:middle}
  .ok{color:#10b981}.ko{color:#ef4444}.warn{color:#f59e0b}
  img.th{width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #3d1f6e}
  img.th.err{border-color:#ef4444;opacity:0.4}
  .btn{background:#7c3aed;color:#fff;border:none;padding:12px 28px;border-radius:50px;font-family:monospace;font-size:0.9rem;cursor:pointer;margin-top:20px}
  .btn:hover{background:#5b21b6}
  .alert-ok{background:#064e3b;border-left:3px solid #10b981;padding:14px 18px;border-radius:6px;color:#6ee7b7;margin-bottom:20px}
  .alert-warn{background:#451a03;border-left:3px solid #f59e0b;padding:14px 18px;border-radius:6px;color:#fcd34d;margin-bottom:20px}
  code{background:#1a0d2e;padding:2px 6px;border-radius:3px;color:#c4b5fd;word-break:break-all}
</style>
</head>
<body>

<h1>🔧 Correction des chemins d'images</h1>
<p style="color:#6b6280;font-size:0.85rem">BASE_URL détecté : <strong style="color:#a78bfa"><?= htmlspecialchars(BASE_URL) ?></strong></p>

<?php if ($applied): ?>
  <div class="alert-ok">✓ Corrections appliquées avec succès !</div>
<?php endif; ?>

<?php if (!empty($fixes) && !$applied): ?>
  <div class="alert-warn">
    ⚠️ <?= count($fixes) ?> chemin(s) incorrect(s) détecté(s). Clique sur "Corriger" pour les mettre à jour.
  </div>
  <h2>Chemins à corriger</h2>
  <table>
    <tr><th>ID</th><th>Produit</th><th>Chemin actuel (incorrect)</th><th>Nouveau chemin</th></tr>
    <?php foreach ($fixes as $f): ?>
    <tr>
      <td><?= $f['id'] ?></td>
      <td><?= htmlspecialchars($f['nom']) ?></td>
      <td><code class="ko"><?= htmlspecialchars($f['old']) ?></code></td>
      <td><code class="ok"><?= htmlspecialchars($f['new']) ?></code></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <form method="POST">
    <button class="btn" name="fix" value="1">🔧 Corriger les <?= count($fixes) ?> chemin(s)</button>
  </form>
<?php elseif (empty($fixes)): ?>
  <div class="alert-ok">✓ Tous les chemins semblent corrects.</div>
<?php endif; ?>

<h2>État actuel de tous les produits</h2>
<table>
  <tr><th>Aperçu</th><th>ID</th><th>Nom</th><th>Chemin en base</th><th>Fichier physique</th></tr>
  <?php foreach ($produits as $p): ?>
    <?php
      $path     = $p['image_principale'];
      $webUrl   = 'http://' . $_SERVER['HTTP_HOST'] . $path;
      // Chemin physique = DOCUMENT_ROOT + chemin web
      $physical = $_SERVER['DOCUMENT_ROOT'] . str_replace('/', DIRECTORY_SEPARATOR, $path);
      $exists   = $path && file_exists($physical);
    ?>
    <tr>
      <td>
        <img src="<?= htmlspecialchars($path) ?>" class="th <?= $exists ? '' : 'err' ?>"
             onerror="this.classList.add('err')" alt="">
      </td>
      <td><?= $p['id'] ?></td>
      <td><?= htmlspecialchars($p['nom']) ?></td>
      <td><code><?= htmlspecialchars($path ?: '—') ?></code></td>
      <td>
        <?php if (!$path): ?>
          <span style="color:#6b6280">Pas d'image</span>
        <?php elseif ($exists): ?>
          <span class="ok">✓ Fichier présent</span>
        <?php else: ?>
          <span class="ko">✗ Fichier introuvable<br>
          <small><?= htmlspecialchars($physical) ?></small></span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

<p style="margin-top:32px;color:#3d1f6e;font-size:0.78rem">⚠️ Supprimer ce fichier après utilisation.</p>
</body>
</html>