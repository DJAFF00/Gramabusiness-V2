<?php
/**
 * GRÂMASÉDUCTION — Générateur de hash de mot de passe
 * 
 * UTILISATION :
 * 1. Ouvrir http://localhost/gramasedution/hash.php dans le navigateur
 * 2. Copier le hash généré
 * 3. Le coller dans la table `admins`, colonne `password`
 * 4. SUPPRIMER ce fichier immédiatement après utilisation
 */

// ← Changer ce mot de passe avant d'utiliser ce fichier
$mot_de_passe = 'admin123';

$hash = password_hash($mot_de_passe, PASSWORD_BCRYPT);

echo "<pre style='font-family:monospace;padding:20px;background:#1a0d2e;color:#a78bfa;font-size:1.1rem'>";
echo "Mot de passe : <strong style='color:#fff'>" . htmlspecialchars($mot_de_passe) . "</strong>\n\n";
echo "Hash bcrypt  : <strong style='color:#10b981'>" . $hash . "</strong>\n\n";
echo "<strong style='color:#ef4444'>⚠️  Supprimez ce fichier après utilisation !</strong>";
echo "</pre>";

echo "<hr>";
echo "<p style='padding:10px 20px;font-family:sans-serif'>SQL à exécuter dans phpMyAdmin :</p>";
echo "<pre style='padding:10px 20px;background:#f4f0f9;font-family:monospace'>";
echo "UPDATE admins SET password = '" . $hash . "' WHERE email = 'admin@gramasedution.com';";
echo "</pre>";
?>