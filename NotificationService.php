<?php
// ============================================
// GRÂMASÉDUCTION — NotificationService
// WhatsApp (UltraMsg) + Email (Brevo)
// ============================================

class NotificationService {

    private string $ultraMsgToken    = '';
    private string $ultraMsgInstance = '';
    private string $adminWhatsApp    = '';
    private string $brevoApiKey      = '';
    private string $adminEmail       = '';
    private string $fromEmail        = '';
    private string $fromName         = 'GRÂMASÉDUCTION';

    public function __construct() {
        $this->ultraMsgToken    = defined('NOTIF_ULTRAMSG_TOKEN')    ? NOTIF_ULTRAMSG_TOKEN    : '';
        $this->ultraMsgInstance = defined('NOTIF_ULTRAMSG_INSTANCE') ? NOTIF_ULTRAMSG_INSTANCE : '';
        $this->adminWhatsApp    = defined('NOTIF_WHATSAPP_ADMIN')     ? NOTIF_WHATSAPP_ADMIN    : '';
        $this->brevoApiKey      = defined('NOTIF_BREVO_API_KEY')      ? NOTIF_BREVO_API_KEY     : '';
        $this->adminEmail       = defined('NOTIF_EMAIL_ADMIN')        ? NOTIF_EMAIL_ADMIN       : '';
        $this->fromEmail        = defined('NOTIF_EMAIL_FROM')         ? NOTIF_EMAIL_FROM        : '';
    }

    // ── POINT D'ENTRÉE ─────────────────────────────────────────────────
    public function nouvelleCommande(array $cmd, array $items, float $total): void {
        $this->sendWhatsApp($cmd, $items, $total);
        $this->sendEmailAdmin($cmd, $items, $total);
        $this->sendEmailClient($cmd, $items, $total);
    }

    // ══════════════════════════════════════════════════════════════════
    // WHATSAPP via UltraMsg
    // ══════════════════════════════════════════════════════════════════
    private function sendWhatsApp(array $cmd, array $items, float $total): void {
        if (!$this->ultraMsgToken || !$this->ultraMsgInstance || !$this->adminWhatsApp) return;

        $lignes = '';
        foreach ($items as $i) {
            $sous    = number_format($i['prix'] * $i['qty'], 0, ',', ' ');
            $lignes .= "\n   • {$i['nom']} ×{$i['qty']} — {$sous} FCFA";
        }
        $totalFmt = number_format($total, 0, ',', ' ');

        $message = "🛍 *Nouvelle commande GRÂMASÉDUCTION*\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "👤 *Cliente :* {$cmd['prenom']} {$cmd['nom']}\n"
                 . "📞 *Tél :* {$cmd['telephone']}\n"
                 . "📍 *Ville :* {$cmd['ville']}\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "🛒 *Articles :*{$lignes}\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "💰 *Total : {$totalFmt} FCFA*\n"
                 . "━━━━━━━━━━━━━━━━━━\n"
                 . "⏳ Statut : EN ATTENTE\n"
                 . "👉 Connecte-toi au dashboard pour valider.";

        // Numéro au format international sans + ni espaces : 22997112233
        $phone = preg_replace('/[^0-9]/', '', $this->adminWhatsApp);

        $url  = "https://api.ultramsg.com/{$this->ultraMsgInstance}/messages/chat";
        $data = http_build_query([
            'token'   => $this->ultraMsgToken,
            'to'      => $phone,
            'body'    => $message,
        ]);

        $this->httpPost($url, $data, 'application/x-www-form-urlencoded');
    }

    // ══════════════════════════════════════════════════════════════════
    // EMAIL ADMIN via Brevo
    // ══════════════════════════════════════════════════════════════════
    private function sendEmailAdmin(array $cmd, array $items, float $total): void {
        if (!$this->brevoApiKey || !$this->adminEmail) return;

        $lignesHtml = '';
        foreach ($items as $i) {
            $sous        = number_format($i['prix'] * $i['qty'], 0, ',', ' ');
            $lignesHtml .= "<tr>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8'>{$i['nom']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:center'>{$i['qty']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:right;
                           font-weight:500'>{$sous} FCFA</td>
            </tr>";
        }
        $totalFmt = number_format($total, 0, ',', ' ');
        $msg      = $cmd['message'] ? "<p style='margin:12px 0 0;padding:12px;background:#f9f7ff;
            border-radius:6px;font-style:italic;color:#6b6280;font-size:0.85rem'>
            💬 {$cmd['message']}</p>" : '';

        $html = $this->emailTemplate("🛍 Nouvelle commande reçue", "
            <h2 style='margin:0 0 20px;font-family:Georgia,serif;font-weight:300;
                       font-size:1.4rem;color:#5b21b6'>Nouvelle commande reçue</h2>
            <table style='width:100%;font-size:0.9rem;border-collapse:collapse;margin-bottom:4px'>
                <tr><td style='padding:6px 0;color:#9ca3af;width:110px'>Cliente</td>
                    <td><strong>{$cmd['prenom']} {$cmd['nom']}</strong></td></tr>
                <tr><td style='padding:6px 0;color:#9ca3af'>Téléphone</td>
                    <td><strong style='color:#7c3aed'>{$cmd['telephone']}</strong></td></tr>
                <tr><td style='padding:6px 0;color:#9ca3af'>Adresse</td>
                    <td>{$cmd['adresse']}, {$cmd['ville']}</td></tr>
            </table>
            {$msg}
            <h3 style='margin:24px 0 10px;font-size:0.72rem;letter-spacing:0.12em;
                       text-transform:uppercase;color:#9ca3af'>Articles commandés</h3>
            <table style='width:100%;border-collapse:collapse;font-size:0.88rem'>
                <thead><tr style='background:#f9f7ff'>
                    <th style='padding:8px 14px;text-align:left;font-weight:500;color:#6b6280'>Produit</th>
                    <th style='padding:8px 14px;text-align:center;font-weight:500;color:#6b6280'>Qté</th>
                    <th style='padding:8px 14px;text-align:right;font-weight:500;color:#6b6280'>Sous-total</th>
                </tr></thead>
                <tbody>{$lignesHtml}</tbody>
                <tfoot><tr style='background:#f9f7ff'>
                    <td colspan='2' style='padding:12px 14px;font-weight:600'>Total commande</td>
                    <td style='padding:12px 14px;text-align:right;font-weight:700;
                               color:#5b21b6;font-size:1.1rem'>{$totalFmt} FCFA</td>
                </tr></tfoot>
            </table>
            <div style='margin-top:20px;padding:14px 16px;background:#fef9c3;border-radius:8px;
                        font-size:0.85rem;color:#854d0e;border-left:3px solid #eab308'>
                ⏳ Cette commande est <strong>en attente</strong> de validation.
            </div>
        ");

        $sujet = "🛍 Nouvelle commande — {$cmd['prenom']} {$cmd['nom']} ({$totalFmt} FCFA)";
        $this->sendBrevo($this->adminEmail, 'Administrateur', $sujet, $html);
    }

    // ══════════════════════════════════════════════════════════════════
    // EMAIL CLIENT via Brevo
    // ══════════════════════════════════════════════════════════════════
    private function sendEmailClient(array $cmd, array $items, float $total): void {
        if (!$this->brevoApiKey || empty($cmd['email'])) return;

        $lignesHtml = '';
        foreach ($items as $i) {
            $sous        = number_format($i['prix'] * $i['qty'], 0, ',', ' ');
            $lignesHtml .= "<tr>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8'>{$i['nom']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:center'>{$i['qty']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:right;
                           font-weight:500'>{$sous} FCFA</td>
            </tr>";
        }
        $totalFmt = number_format($total, 0, ',', ' ');

        $html = $this->emailTemplate("Votre commande est confirmée 💜", "
            <h2 style='margin:0 0 8px;font-family:Georgia,serif;font-weight:300;
                       font-size:1.4rem;color:#5b21b6'>Merci {$cmd['prenom']} ! 💜</h2>
            <p style='margin:0 0 24px;color:#6b6280;line-height:1.7;font-size:0.92rem'>
                Votre commande a bien été reçue. Notre équipe vous contactera
                au <strong style='color:#1a0d2e'>{$cmd['telephone']}</strong>
                pour confirmer et organiser la livraison.
            </p>
            <h3 style='margin:0 0 10px;font-size:0.72rem;letter-spacing:0.12em;
                       text-transform:uppercase;color:#9ca3af'>Récapitulatif</h3>
            <table style='width:100%;border-collapse:collapse;font-size:0.88rem'>
                <thead><tr style='background:#f9f7ff'>
                    <th style='padding:8px 14px;text-align:left;font-weight:500;color:#6b6280'>Produit</th>
                    <th style='padding:8px 14px;text-align:center;font-weight:500;color:#6b6280'>Qté</th>
                    <th style='padding:8px 14px;text-align:right;font-weight:500;color:#6b6280'>Sous-total</th>
                </tr></thead>
                <tbody>{$lignesHtml}</tbody>
                <tfoot><tr style='background:#f9f7ff'>
                    <td colspan='2' style='padding:12px 14px;font-weight:600'>Total</td>
                    <td style='padding:12px 14px;text-align:right;font-weight:700;
                               color:#5b21b6;font-size:1.1rem'>{$totalFmt} FCFA</td>
                </tr></tfoot>
            </table>
            <div style='margin-top:20px;padding:16px;background:#f3e8ff;border-radius:8px;
                        font-size:0.85rem;color:#5b21b6;line-height:1.9'>
                📦 <strong>Délai :</strong> Nous vous contacterons sous 24h<br>
                📞 <strong>Contact :</strong> {$cmd['telephone']}
            </div>
        ");

        $this->sendBrevo($cmd['email'], "{$cmd['prenom']} {$cmd['nom']}",
                         "✅ Commande confirmée — GRÂMASÉDUCTION", $html);
    }

    // ══════════════════════════════════════════════════════════════════
    // BREVO — envoi email via API v3
    // ══════════════════════════════════════════════════════════════════
    private function sendBrevo(string $toEmail, string $toName,
                               string $subject, string $html): void {
        if (!$this->brevoApiKey || !$this->fromEmail) return;

        $payload = json_encode([
            'sender'      => ['name' => $this->fromName, 'email' => $this->fromEmail],
            'to'          => [['email' => $toEmail, 'name' => $toName]],
            'subject'     => $subject,
            'htmlContent' => $html,
            // Headers anti-spam
            'headers'     => [
                'X-Mailer'       => 'GRAMASEDUTION-Mailer',
                'X-Priority'     => '1',
            ],
        ]);

        $this->httpPost(
            'https://api.brevo.com/v3/smtp/email',
            $payload,
            'application/json',
            ["api-key: {$this->brevoApiKey}"]
        );
    }

    // ══════════════════════════════════════════════════════════════════
    // TEMPLATE EMAIL
    // ══════════════════════════════════════════════════════════════════
    private function emailTemplate(string $titre, string $contenu): string {
        return "<!DOCTYPE html>
<html lang='fr'>
<head>
  <meta charset='UTF-8'>
  <meta name='viewport' content='width=device-width,initial-scale=1'>
  <title>{$titre}</title>
</head>
<body style='margin:0;padding:0;background:#f4f0f9;
             font-family:Arial,Helvetica,sans-serif;color:#1a0d2e'>
  <table width='100%' cellpadding='0' cellspacing='0' role='presentation'>
    <tr><td align='center' style='padding:32px 16px'>
      <table width='580' cellpadding='0' cellspacing='0' role='presentation'
        style='background:#ffffff;border-radius:16px;overflow:hidden;
               box-shadow:0 4px 24px rgba(124,58,237,0.08)'>

        <tr><td style='background:linear-gradient(135deg,#2d0a4e 0%,#7c3aed 100%);
                       padding:26px 32px;text-align:center'>
          <p style='margin:0;font-family:Georgia,serif;font-size:1.3rem;
                     color:#ffffff;letter-spacing:0.08em'>
            <span style='color:#c4b5fd'>G</span>RÂMASÉDUCTION
          </p>
          <p style='margin:6px 0 0;font-size:0.72rem;color:rgba(255,255,255,0.5);
                    letter-spacing:0.18em;text-transform:uppercase'>
            Élégance &amp; Féminité
          </p>
        </td></tr>

        <tr><td style='padding:32px'>{$contenu}</td></tr>

        <tr><td style='background:#f9f7ff;padding:18px 32px;
                       text-align:center;font-size:0.72rem;color:#9ca3af;
                       border-top:1px solid #f0ebf8;line-height:1.8'>
          © " . date('Y') . " GRÂMASÉDUCTION &nbsp;·&nbsp; Cotonou, Bénin<br>
          <span style='color:#c4b5fd'>L'élégance au quotidien, la féminité sublimée</span>
        </td></tr>

      </table>
    </td></tr>
  </table>
</body>
</html>";
    }

    // ══════════════════════════════════════════════════════════════════
    // HTTP POST via cURL
    // ══════════════════════════════════════════════════════════════════
    private function httpPost(string $url, string $payload,
                              string $contentType,
                              array $extraHeaders = []): void {
        if (!function_exists('curl_init')) {
            error_log('[GRAMAS] cURL non disponible');
            return;
        }

        $headers = array_merge(
            ["Content-Type: {$contentType}"],
            $extraHeaders
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("[GRAMAS] cURL error: {$error}");
        } elseif ($httpCode >= 400) {
            error_log("[GRAMAS] HTTP {$httpCode} — {$url} — {$response}");
        }
    }
}