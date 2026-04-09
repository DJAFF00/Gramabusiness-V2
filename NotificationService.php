<?php
// ============================================
// GRÂMASÉDUCTION — NotificationService
// Telegram Bot + Email via Brevo (SMTP/API)
// ============================================

class NotificationService {

    // ── Ces valeurs sont lues depuis config.php ────────────────────────
    private string $telegramToken  = '';
    private string $telegramChatId = '';
    private string $brevoApiKey    = '';
    private string $adminEmail     = '';
    private string $fromEmail      = '';
    private string $fromName       = 'GRÂMABUSINESS'; // Nom expéditeur pour les emails

    public function __construct() {
        $this->telegramToken  = defined('NOTIF_TELEGRAM_TOKEN')   ? NOTIF_TELEGRAM_TOKEN  : '';
        $this->telegramChatId = defined('NOTIF_TELEGRAM_CHAT_ID') ? NOTIF_TELEGRAM_CHAT_ID: '';
        $this->brevoApiKey    = defined('NOTIF_BREVO_API_KEY')     ? NOTIF_BREVO_API_KEY   : '';
        $this->adminEmail     = defined('NOTIF_EMAIL_ADMIN')       ? NOTIF_EMAIL_ADMIN     : '';
        $this->fromEmail      = defined('NOTIF_EMAIL_FROM')        ? NOTIF_EMAIL_FROM      : '';
    }

    // ── POINT D'ENTRÉE ─────────────────────────────────────────────────
    public function nouvelleCommande(array $cmd, array $items, float $total): void {
        $this->sendTelegram($cmd, $items, $total);
        $this->sendEmailAdmin($cmd, $items, $total);
        $this->sendEmailClient($cmd, $items, $total);
    }

    // ══════════════════════════════════════════════════════════════════
    // TELEGRAM
    // ══════════════════════════════════════════════════════════════════
    private function sendTelegram(array $cmd, array $items, float $total): void {
        if (!$this->telegramToken || !$this->telegramChatId) return;

        $lignes = '';
        foreach ($items as $i) {
            $sous    = number_format($i['prix'] * $i['qty'], 0, ',', ' ');
            $lignes .= "\n   • {$i['nom']} ×{$i['qty']} — {$sous} FCFA";
        }

        $totalFmt = number_format($total, 0, ',', ' ');

        // Markdown Telegram
        $msg = "🛍 *Nouvelle commande GRÂMABUSINESS*\n"
             . "━━━━━━━━━━━━━━━━━━━━\n"
             . "👤 *Cliente :* {$cmd['prenom']} {$cmd['nom']}\n"
             . "📞 *Tél :* {$cmd['telephone']}\n"
             . "📍 *Ville :* {$cmd['ville']}\n"
             . "━━━━━━━━━━━━━━━━━━━━\n"
             . "🛒 *Articles :*{$lignes}\n"
             . "━━━━━━━━━━━━━━━━━━━━\n"
             . "💰 *Total : {$totalFmt} FCFA*\n"
             . "━━━━━━━━━━━━━━━━━━━━\n"
             . "⏳ Statut : EN ATTENTE\n"
             . "👉 Connecte-toi au dashboard pour valider.";

        $payload = json_encode([
            'chat_id'    => $this->telegramChatId,
            'text'       => $msg,
            'parse_mode' => 'Markdown',
        ]);

        $url = "https://api.telegram.org/bot{$this->telegramToken}/sendMessage";
        $this->httpPost($url, $payload, 'application/json');
    }

    // ══════════════════════════════════════════════════════════════════
    // EMAIL ADMIN via Brevo API
    // ══════════════════════════════════════════════════════════════════
    private function sendEmailAdmin(array $cmd, array $items, float $total): void {
        if (!$this->brevoApiKey || !$this->adminEmail) return;

        $lignesHtml = '';
        foreach ($items as $i) {
            $sous        = number_format($i['prix'] * $i['qty'], 0, ',', ' ');
            $lignesHtml .= "<tr>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8'>{$i['nom']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:center'>{$i['qty']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:right;font-weight:500'>{$sous} FCFA</td>
            </tr>";
        }

        $totalFmt = number_format($total, 0, ',', ' ');
        $message  = $cmd['message'] ? "<p style='margin:0;font-style:italic;color:#6b6280'>💬 {$cmd['message']}</p>" : '';

        $html = $this->emailTemplate(
            "🛍 Nouvelle commande reçue",
            "
            <h2 style='margin:0 0 20px;font-family:Georgia,serif;font-weight:300;font-size:1.5rem;color:#5b21b6'>
                Nouvelle commande reçue
            </h2>
            <table style='width:100%;font-size:0.9rem;margin-bottom:20px;border-collapse:collapse'>
                <tr>
                    <td style='padding:6px 0;color:#9ca3af;width:100px'>Cliente</td>
                    <td><strong>{$cmd['prenom']} {$cmd['nom']}</strong></td>
                </tr>
                <tr>
                    <td style='padding:6px 0;color:#9ca3af'>Téléphone</td>
                    <td><a href='tel:{$cmd['telephone']}' style='color:#7c3aed'>{$cmd['telephone']}</a></td>
                </tr>
                <tr>
                    <td style='padding:6px 0;color:#9ca3af'>Ville</td>
                    <td>{$cmd['ville']}</td>
                </tr>
                <tr>
                    <td style='padding:6px 0;color:#9ca3af'>Adresse</td>
                    <td>{$cmd['adresse']}</td>
                </tr>
            </table>
            {$message}
            <h3 style='margin:24px 0 10px;font-size:0.75rem;letter-spacing:0.12em;
                       text-transform:uppercase;color:#9ca3af'>Articles commandés</h3>
            <table style='width:100%;border-collapse:collapse;font-size:0.88rem'>
                <thead>
                    <tr style='background:#f9f7ff'>
                        <th style='padding:8px 14px;text-align:left;font-weight:500;color:#6b6280'>Produit</th>
                        <th style='padding:8px 14px;text-align:center;font-weight:500;color:#6b6280'>Qté</th>
                        <th style='padding:8px 14px;text-align:right;font-weight:500;color:#6b6280'>Sous-total</th>
                    </tr>
                </thead>
                <tbody>{$lignesHtml}</tbody>
                <tfoot>
                    <tr style='background:#f9f7ff'>
                        <td colspan='2' style='padding:12px 14px;font-weight:600'>Total commande</td>
                        <td style='padding:12px 14px;text-align:right;font-weight:700;
                                   color:#5b21b6;font-size:1.1rem'>{$totalFmt} FCFA</td>
                    </tr>
                </tfoot>
            </table>
            <div style='margin-top:20px;padding:14px 16px;background:#fef9c3;border-radius:8px;
                        font-size:0.85rem;color:#854d0e;border-left:3px solid #eab308'>
                ⏳ Cette commande est <strong>en attente</strong>.
                Connecte-toi au dashboard pour la valider.
            </div>
            "
        );

        $sujet = "🛍 Nouvelle commande — {$cmd['prenom']} {$cmd['nom']} ({$totalFmt} FCFA)";
        $this->sendBrevo($this->adminEmail, 'Admin', $sujet, $html);
    }

    // ══════════════════════════════════════════════════════════════════
    // EMAIL CLIENT via Brevo API
    // ══════════════════════════════════════════════════════════════════
    private function sendEmailClient(array $cmd, array $items, float $total): void {
        if (!$this->brevoApiKey || empty($cmd['email'])) return;

        $lignesHtml = '';
        foreach ($items as $i) {
            $sous        = number_format($i['prix'] * $i['qty'], 0, ',', ' ');
            $lignesHtml .= "<tr>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8'>{$i['nom']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:center'>{$i['qty']}</td>
                <td style='padding:8px 14px;border-bottom:1px solid #f0ebf8;text-align:right;font-weight:500'>{$sous} FCFA</td>
            </tr>";
        }

        $totalFmt = number_format($total, 0, ',', ' ');

        $html = $this->emailTemplate(
            "Votre commande est confirmée 💜",
            "
            <h2 style='margin:0 0 8px;font-family:Georgia,serif;font-weight:300;
                       font-size:1.5rem;color:#5b21b6'>
                Merci {$cmd['prenom']} ! 💜
            </h2>
            <p style='margin:0 0 24px;color:#6b6280;line-height:1.7'>
                Votre commande a bien été reçue. Notre équipe vous contactera
                au <strong style='color:#1a0d2e'>{$cmd['telephone']}</strong>
                pour confirmer et organiser la livraison.
            </p>
            <h3 style='margin:0 0 10px;font-size:0.75rem;letter-spacing:0.12em;
                       text-transform:uppercase;color:#9ca3af'>Récapitulatif de votre commande</h3>
            <table style='width:100%;border-collapse:collapse;font-size:0.88rem'>
                <thead>
                    <tr style='background:#f9f7ff'>
                        <th style='padding:8px 14px;text-align:left;font-weight:500;color:#6b6280'>Produit</th>
                        <th style='padding:8px 14px;text-align:center;font-weight:500;color:#6b6280'>Qté</th>
                        <th style='padding:8px 14px;text-align:right;font-weight:500;color:#6b6280'>Sous-total</th>
                    </tr>
                </thead>
                <tbody>{$lignesHtml}</tbody>
                <tfoot>
                    <tr style='background:#f9f7ff'>
                        <td colspan='2' style='padding:12px 14px;font-weight:600'>Total</td>
                        <td style='padding:12px 14px;text-align:right;font-weight:700;
                                   color:#5b21b6;font-size:1.1rem'>{$totalFmt} FCFA</td>
                    </tr>
                </tfoot>
            </table>
            <div style='margin-top:20px;padding:16px;background:#f3e8ff;border-radius:8px;
                        font-size:0.85rem;color:#5b21b6;line-height:1.8'>
                📦 <strong>Livraison :</strong> Nous vous contacterons sous 24h<br>
                📞 <strong>Questions :</strong> Répondez à cet email ou contactez-nous
            </div>
            "
        );

        $sujet = "✅ Commande confirmée — GRÂMABUSINESS";
        $this->sendBrevo($cmd['email'], "{$cmd['prenom']} {$cmd['nom']}", $sujet, $html);
    }

    // ══════════════════════════════════════════════════════════════════
    // ENVOI via API Brevo (ex-Sendinblue)
    // ══════════════════════════════════════════════════════════════════
    private function sendBrevo(string $toEmail, string $toName, string $subject, string $html): void {
        if (!$this->brevoApiKey || !$this->fromEmail) return;

        $payload = json_encode([
            'sender'     => ['name' => $this->fromName, 'email' => $this->fromEmail],
            'to'         => [['email' => $toEmail, 'name' => $toName]],
            'subject'    => $subject,
            'htmlContent'=> $html,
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
        return "<!DOCTYPE html><html><head><meta charset='UTF-8'>
        <title>{$titre}</title></head>
        <body style='margin:0;padding:0;background:#f4f0f9;font-family:Arial,sans-serif;color:#1a0d2e'>
          <table width='100%' cellpadding='0' cellspacing='0'>
            <tr><td align='center' style='padding:32px 16px'>
              <table width='580' cellpadding='0' cellspacing='0'
                style='background:#ffffff;border-radius:16px;overflow:hidden;
                       box-shadow:0 4px 24px rgba(124,58,237,0.1)'>

                <!-- Header violet -->
                <tr><td style='background:linear-gradient(135deg,#2d0a4e 0%,#7c3aed 100%);
                               padding:28px 32px;text-align:center'>
                  <p style='margin:0;font-family:Georgia,serif;font-size:1.3rem;
                             color:#fff;letter-spacing:0.08em'>
                    <span style='color:#c4b5fd'>G</span>RÂMASÉDUCTION
                  </p>
                </td></tr>

                <!-- Corps -->
                <tr><td style='padding:32px'>{$contenu}</td></tr>

                <!-- Footer -->
                <tr><td style='background:#f9f7ff;padding:20px 32px;
                               text-align:center;font-size:0.75rem;color:#9ca3af;
                               border-top:1px solid #f0ebf8'>
                  © " . date('Y') . " GRÂMABUSINESS &nbsp;·&nbsp; Cotonou, Bénin<br>
                  <span style='color:#c4b5fd'>L'élégance au quotidien</span>
                </td></tr>

              </table>
            </td></tr>
          </table>
        </body></html>";
    }

    // ══════════════════════════════════════════════════════════════════
    // HTTP POST via cURL
    // ══════════════════════════════════════════════════════════════════
    private function httpPost(string $url, string $payload, string $contentType, array $extraHeaders = []): void {
        if (!function_exists('curl_init')) {
            error_log('[GRAMAS] cURL non disponible');
            return;
        }

        $headers = array_merge(
            ["Content-Type: {$contentType}", "Content-Length: " . strlen($payload)],
            $extraHeaders
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => false,  // XAMPP localhost
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400) {
            error_log("[GRAMAS] Notification HTTP {$httpCode} — URL: {$url} — Response: {$response}");
        }
    }
}