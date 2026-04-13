<?php
/**
 * GRÂMASÉDUCTION — test_notif.php
 * Teste WhatsApp + Email sans passer une vraie commande
 * ⚠️ SUPPRIMER après utilisation
 */
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/NotificationService.php';

$result = ['whatsapp' => '⏳', 'email_admin' => '⏳', 'email_client' => '⏳'];

if ($_POST['test'] ?? false) {
    $cmd = [
        'nom'       => 'Kossou',
        'prenom'    => 'Aïcha',
        'telephone' => '+229 97 11 22 33',
        'adresse'   => 'Quartier Gbèdjromèdé',
        'ville'     => 'Cotonou',
        'email'     => $_POST['test_email'] ?? '',
        'message'   => 'Test de notification commande',
    ];
    $items = [
        ['nom' => 'Sac blanc-noir', 'qty' => 1, 'prix' => 14500],
        ['nom' => 'Savon Rose & Argan', 'qty' => 2, 'prix' => 1800],
    ];
    $total = 18100.0;

    try {
        $notif = new NotificationService();
        $notif->nouvelleCommande($cmd, $items, $total);
        $result = ['status' => 'Envoyé — vérifie ton WhatsApp et ta boîte mail.'];
    } catch (Throwable $e) {
        $result = ['error' => $e->getMessage()];
    }
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Test Notifications — GRÂMASÉDUCTION</title>
<style>
  body{font-family:monospace;background:#0d0618;color:#e2d9f3;padding:32px;max-width:700px;margin:0 auto}
  h1{color:#a78bfa;margin-bottom:24px}
  .card{background:#1a0d2e;border-radius:10px;padding:20px 24px;margin-bottom:20px}
  .card h2{color:#7c3aed;font-size:0.95rem;margin:0 0 14px}
  .row{display:flex;justify-content:space-between;padding:6px 0;font-size:0.85rem;border-bottom:1px solid #2d1b4e}
  .val{color:#fff}
  .ok{color:#10b981} .ko{color:#ef4444} .warn{color:#f59e0b}
  input,button{font-family:monospace;font-size:0.9rem}
  input[type=email]{background:#0d0618;border:1px solid #3d1f6e;color:#fff;padding:10px 14px;
                    border-radius:8px;width:100%;box-sizing:border-box;margin-bottom:16px}
  .btn{background:#7c3aed;color:#fff;border:none;padding:12px 28px;border-radius:50px;cursor:pointer}
  .btn:hover{background:#5b21b6}
  .alert{padding:14px 18px;border-radius:8px;margin-bottom:20px;font-size:0.88rem}
  .alert-ok{background:#064e3b;color:#6ee7b7;border-left:3px solid #10b981}
  .alert-err{background:#450a0a;color:#fca5a5;border-left:3px solid #ef4444}
  code{background:#0d0618;padding:2px 8px;border-radius:4px;color:#c4b5fd}
</style>
</head>
<body>
<h1>🔔 Test Notifications</h1>

<!-- Config actuelle -->
<div class="card">
  <h2>Configuration actuelle</h2>
  <div class="row"><span>UltraMsg Instance</span>
    <span class="val <?= NOTIF_ULTRAMSG_INSTANCE ? 'ok' : 'ko' ?>">
      <?= NOTIF_ULTRAMSG_INSTANCE ? '✓ ' . htmlspecialchars(NOTIF_ULTRAMSG_INSTANCE) : '✗ Non configuré' ?>
    </span></div>
  <div class="row"><span>UltraMsg Token</span>
    <span class="val <?= NOTIF_ULTRAMSG_TOKEN ? 'ok' : 'ko' ?>">
      <?= NOTIF_ULTRAMSG_TOKEN ? '✓ Défini (' . strlen(NOTIF_ULTRAMSG_TOKEN) . ' chars)' : '✗ Non configuré' ?>
    </span></div>
  <div class="row"><span>WhatsApp Admin</span>
    <span class="val <?= NOTIF_WHATSAPP_ADMIN ? 'ok' : 'ko' ?>">
      <?= NOTIF_WHATSAPP_ADMIN ? '✓ ' . htmlspecialchars(NOTIF_WHATSAPP_ADMIN) : '✗ Non configuré' ?>
    </span></div>
  <div class="row"><span>Brevo API Key</span>
    <span class="val <?= NOTIF_BREVO_API_KEY ? 'ok' : 'ko' ?>">
      <?= NOTIF_BREVO_API_KEY ? '✓ Définie' : '✗ Non configuré' ?>
    </span></div>
  <div class="row"><span>Email Admin</span>
    <span class="val <?= NOTIF_EMAIL_ADMIN ? 'ok' : 'ko' ?>">
      <?= NOTIF_EMAIL_ADMIN ? '✓ ' . htmlspecialchars(NOTIF_EMAIL_ADMIN) : '✗ Non configuré' ?>
    </span></div>
  <div class="row"><span>NOTIF_ENABLED</span>
    <span class="val <?= NOTIF_ENABLED ? 'ok' : 'warn' ?>">
      <?= NOTIF_ENABLED ? '✓ Activé' : '⚠ Désactivé' ?>
    </span></div>
  <div class="row"><span>cURL disponible</span>
    <span class="val <?= function_exists('curl_init') ? 'ok' : 'ko' ?>">
      <?= function_exists('curl_init') ? '✓ Oui' : '✗ Non — activer extension=curl dans php.ini' ?>
    </span></div>
</div>

<!-- Résultat du test -->
<?php if (!empty($result['status'])): ?>
  <div class="alert alert-ok">✅ <?= htmlspecialchars($result['status']) ?></div>
<?php elseif (!empty($result['error'])): ?>
  <div class="alert alert-err">❌ <?= htmlspecialchars($result['error']) ?></div>
<?php endif; ?>

<!-- Formulaire de test -->
<div class="card">
  <h2>Envoyer une commande de test</h2>
  <form method="POST">
    <label style="font-size:0.8rem;color:#6b6280;display:block;margin-bottom:6px">
      Email pour tester la confirmation client (optionnel)
    </label>
    <input type="email" name="test_email" placeholder="test@email.com"
           value="<?= htmlspecialchars($_POST['test_email'] ?? '') ?>">
    <button class="btn" name="test" value="1">
      🚀 Envoyer une notification de test
    </button>
  </form>
  <p style="margin-top:14px;font-size:0.78rem;color:#4b2e78">
    Cela simule une commande de <strong style="color:#a78bfa">18 100 FCFA</strong>
    (Sac blanc-noir ×1 + Savon Rose ×2) passée par Aïcha Kossou.
  </p>
</div>

<!-- Guide UltraMsg -->
<div class="card">
  <h2>📱 Configurer UltraMsg (WhatsApp)</h2>
  <ol style="font-size:0.85rem;line-height:2;padding-left:20px;color:#c4b5fd">
    <li>Va sur <strong style="color:#fff">ultramsg.com</strong> → créer un compte gratuit</li>
    <li>Clique <strong style="color:#fff">Create Instance</strong></li>
    <li>Scanne le QR code avec ton <strong style="color:#fff">WhatsApp Business</strong></li>
    <li>Copie <code>Instance ID</code> → coller dans <code>NOTIF_ULTRAMSG_INSTANCE</code></li>
    <li>Copie <code>Token</code> → coller dans <code>NOTIF_ULTRAMSG_TOKEN</code></li>
    <li>Mets ton numéro WhatsApp dans <code>NOTIF_WHATSAPP_ADMIN</code> (ex: <code>22997112233</code>)</li>
  </ol>
</div>

<!-- Guide Brevo anti-spam -->
<div class="card">
  <h2>📧 Éviter les spams avec Brevo</h2>
  <ol style="font-size:0.85rem;line-height:2;padding-left:20px;color:#c4b5fd">
    <li>Dans Brevo → <strong style="color:#fff">Paramètres → Expéditeurs et IP</strong></li>
    <li>Clique <strong style="color:#fff">Ajouter un expéditeur</strong></li>
    <li>Entre ton adresse Gmail et clique <strong style="color:#fff">Vérifier</strong></li>
    <li>Brevo envoie un email de confirmation → clique le lien</li>
    <li>Reviens ici et reteste → les emails arrivent en boîte principale ✓</li>
  </ol>
</div>

<p style="color:#2d1b4e;font-size:0.75rem;margin-top:24px">⚠️ Supprimer ce fichier après configuration.</p>
</body>
</html>