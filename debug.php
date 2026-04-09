<?php
/**
 * GRÂMASÉDUCTION — debug.php
 * Outil de diagnostic pour les problèmes d'upload
 *
 * UTILISATION :
 *   Ouvrir http://localhost/gramasedution/debug.php
 *
 * ⚠️ SUPPRIMER CE FICHIER APRÈS DIAGNOSTIC
 */

// Charger la config pour tester BASE_URL
require_once __DIR__ . '/api/config.php';

$uploadDir   = __DIR__ . '/uploads/produits/';
$testFile    = $uploadDir . 'test_write_' . time() . '.txt';
$canWrite    = false;

// Tester l'écriture dans uploads/produits/
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}
if (is_dir($uploadDir) && is_writable($uploadDir)) {
    file_put_contents($testFile, 'test');
    $canWrite = file_exists($testFile);
    if ($canWrite) @unlink($testFile);
}

// Lister les images déjà uploadées
$images = glob($uploadDir . '*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE) ?: [];

?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Debug Upload — GRÂMASÉDUCTION</title>
<style>
  body{font-family:monospace;background:#0d0618;color:#e2d9f3;padding:32px;max-width:900px;margin:0 auto}
  h1{color:#a78bfa;font-size:1.3rem;margin-bottom:24px}
  .row{display:flex;gap:16px;align-items:center;padding:10px 0;border-bottom:1px solid #2d1b4e}
  .label{color:#6b6280;width:280px;flex-shrink:0}
  .ok{color:#10b981;font-weight:bold}
  .ko{color:#ef4444;font-weight:bold}
  .val{color:#fff}
  .warn{color:#f59e0b}
  .section{background:#1a0d2e;border-radius:8px;padding:16px 20px;margin-top:20px}
  .section h2{color:#7c3aed;font-size:1rem;margin-bottom:12px}
  img.thumb{width:60px;height:60px;object-fit:cover;border-radius:6px;border:1px solid #3d1f6e;vertical-align:middle;margin-right:8px}
  .fix{background:#1e0a35;border-left:3px solid #ef4444;padding:12px 16px;margin-top:8px;font-size:0.85rem;line-height:1.7}
  .fix code{background:#2d1b4e;padding:2px 6px;border-radius:3px;color:#c4b5fd}
</style>
</head>
<body>

<h1>🔍 Diagnostic Upload — GRÂMASÉDUCTION</h1>

<div class="section">
  <h2>Chemins</h2>

  <div class="row">
    <span class="label">DOCUMENT_ROOT</span>
    <span class="val"><?= htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') ?></span>
  </div>
  <div class="row">
    <span class="label">Racine projet (__DIR__)</span>
    <span class="val"><?= htmlspecialchars(__DIR__) ?></span>
  </div>
  <div class="row">
    <span class="label">BASE_URL détecté</span>
    <span class="val"><?= BASE_URL !== '' ? htmlspecialchars(BASE_URL) : '<em style="color:#6b6280">(vide — site à la racine)</em>' ?></span>
  </div>
  <div class="row">
    <span class="label">Dossier uploads/produits/</span>
    <span class="val"><?= htmlspecialchars($uploadDir) ?></span>
  </div>
</div>

<div class="section">
  <h2>Vérifications</h2>

  <div class="row">
    <span class="label">PHP version</span>
    <span class="<?= version_compare(PHP_VERSION,'8.0','>=') ? 'ok' : 'ko' ?>">
      <?= PHP_VERSION ?> <?= version_compare(PHP_VERSION,'8.0','>=') ? '✓' : '✗ (PHP 8.0+ requis)' ?>
    </span>
  </div>

  <div class="row">
    <span class="label">Dossier uploads/ existe</span>
    <?php if (is_dir($uploadDir)): ?>
      <span class="ok">✓ Oui</span>
    <?php else: ?>
      <span class="ko">✗ Non — sera créé automatiquement au premier upload</span>
    <?php endif; ?>
  </div>

  <div class="row">
    <span class="label">Dossier uploads/ accessible en écriture</span>
    <?php if ($canWrite): ?>
      <span class="ok">✓ Oui</span>
    <?php else: ?>
      <span class="ko">✗ Non
        <div class="fix">
          Exécuter dans le terminal (Linux/Mac) :<br>
          <code>chmod -R 755 uploads/</code><br><br>
          Sous Windows avec XAMPP : clic droit sur le dossier uploads → Propriétés → décocher "Lecture seule"
        </div>
      </span>
    <?php endif; ?>
  </div>

  <div class="row">
    <span class="label">upload_max_filesize</span>
    <span class="<?= (int)ini_get('upload_max_filesize') >= 5 ? 'ok' : 'warn' ?>">
      <?= ini_get('upload_max_filesize') ?>
      <?= (int)ini_get('upload_max_filesize') < 5 ? ' ⚠️ trop petit (min 5M)' : ' ✓' ?>
    </span>
  </div>

  <div class="row">
    <span class="label">post_max_size</span>
    <span class="<?= (int)ini_get('post_max_size') >= 8 ? 'ok' : 'warn' ?>">
      <?= ini_get('post_max_size') ?>
    </span>
  </div>

  <div class="row">
    <span class="label">Extension fileinfo (finfo)</span>
    <?php if (extension_loaded('fileinfo')): ?>
      <span class="ok">✓ Activée</span>
    <?php else: ?>
      <span class="ko">✗ Désactivée
        <div class="fix">
          Dans <code>php.ini</code>, décommenter : <code>extension=fileinfo</code><br>
          Puis redémarrer Apache.
        </div>
      </span>
    <?php endif; ?>
  </div>

  <div class="row">
    <span class="label">mod_rewrite Apache</span>
    <?php if (function_exists('apache_get_modules') && in_array('mod_rewrite', apache_get_modules())): ?>
      <span class="ok">✓ Activé</span>
    <?php else: ?>
      <span class="warn">? Impossible à vérifier (normal sous Nginx ou CLI)</span>
    <?php endif; ?>
  </div>
</div>

<?php if ($images): ?>
<div class="section">
  <h2>Images déjà uploadées (<?= count($images) ?>)</h2>
  <?php foreach ($images as $img): ?>
    <?php
      $webPath = BASE_URL . '/uploads/produits/' . basename($img);
    ?>
    <div class="row">
      <img src="<?= htmlspecialchars($webPath) ?>" class="thumb" onerror="this.style.border='2px solid #ef4444';this.alt='❌ 404'">
      <span class="val"><?= htmlspecialchars(basename($img)) ?></span>
      <span style="color:#6b6280;font-size:0.8rem;margin-left:auto"><?= htmlspecialchars($webPath) ?></span>
    </div>
  <?php endforeach; ?>
  <?php if (count($images) > 0): ?>
  <p style="margin-top:12px;font-size:0.82rem;color:#6b6280">
    Si les images ont une bordure rouge → le chemin web est incorrect.<br>
    BASE_URL actuel : <strong style="color:#a78bfa">"<?= BASE_URL ?>"</strong>
    — si ton site est à <code>http://localhost/</code> sans sous-dossier,
    BASE_URL doit être vide.
  </p>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="section">
  <h2>Test d'upload rapide</h2>
  <form method="POST" enctype="multipart/form-data">
    <input type="file" name="test_image" accept="image/*" style="color:#fff;margin-right:10px">
    <button type="submit" name="do_test" style="background:#7c3aed;color:#fff;border:none;padding:8px 20px;border-radius:20px;cursor:pointer">
      Tester l'upload
    </button>
  </form>

  <?php if (isset($_POST['do_test']) && !empty($_FILES['test_image'])): ?>
    <?php
      $tf  = $_FILES['test_image'];
      $ok  = false;
      $msg = '';
      if ($tf['error'] !== UPLOAD_ERR_OK) {
          $msg = 'Erreur PHP upload code : ' . $tf['error'];
      } elseif (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
          $msg = 'Impossible de créer le dossier uploads/produits/';
      } elseif (!is_writable($uploadDir)) {
          $msg = 'Dossier non accessible en écriture : ' . $uploadDir;
      } else {
          $dest = $uploadDir . 'TEST_' . time() . '_' . basename($tf['name']);
          if (move_uploaded_file($tf['tmp_name'], $dest)) {
              $ok  = true;
              $webPath = BASE_URL . '/uploads/produits/' . basename($dest);
              $msg = 'Upload réussi !';
          } else {
              $msg = 'move_uploaded_file() a échoué.';
          }
      }
    ?>
    <div style="margin-top:14px">
      <?php if ($ok): ?>
        <p class="ok">✓ <?= $msg ?></p>
        <p style="color:#6b6280;font-size:0.85rem;margin-top:6px">Chemin web : <strong style="color:#a78bfa"><?= htmlspecialchars($webPath) ?></strong></p>
        <img src="<?= htmlspecialchars($webPath) ?>" style="max-width:200px;max-height:200px;border-radius:8px;margin-top:8px;border:2px solid #10b981"
             onerror="this.nextElementSibling.style.display='block'" >
        <p style="display:none;color:#ef4444;margin-top:6px">
          ❌ L'image est uploadée mais le chemin web ne fonctionne pas.<br>
          Chemin tenté : <code><?= htmlspecialchars($webPath) ?></code>
        </p>
        <p style="margin-top:8px;font-size:0.78rem;color:#6b6280">
          (Fichier test supprimé automatiquement dans 60s via le prochain appel)
        </p>
      <?php else: ?>
        <p class="ko">✗ <?= htmlspecialchars($msg) ?></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<p style="margin-top:32px;color:#3d1f6e;font-size:0.78rem">
  ⚠️ Supprimer ce fichier (debug.php) avant la mise en production.
</p>

</body>
</html>