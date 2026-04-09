# GRÂMASÉDUCTION — E-commerce
## Guide d'installation & déploiement

---

## Structure du projet

```
gramasedution/
├── index.html          ← Page principale (frontend)
├── style.css           ← Styles complets
├── app.js              ← Logique JavaScript
├── admin/
│   ├── login.html      ← Page de connexion admin
│   └── dashboard.html  ← Tableau de bord admin
├── database/
│   └── schema.sql      ← Structure MySQL complète
├── api/
│   └── backend.php     ← Code PHP backend (controllers + models)
└── uploads/            ← Images produits (créer ce dossier)
```

---

## Prérequis

- PHP 8.0+
- MySQL 5.7+ / MariaDB 10+
- Serveur Apache / Nginx (ou XAMPP / Laragon en local)

---

## Installation

### 1. Base de données
```sql
-- Dans phpMyAdmin ou MySQL CLI :
source /chemin/vers/gramasedution/database/schema.sql
```

### 2. Configuration PHP
Créer `api/config.php` :
```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'gramasedution');
define('DB_USER', '');
define('DB_PASS', '');
```

### 3. Compte admin par défaut
```
Email    : admin@gramasedution.com
Password : admin123
```
**⚠️ Changer le mot de passe en production !**

### 4. Déploiement
Copier tous les fichiers dans votre dossier web (`/var/www/html/` ou `htdocs/`).

---

## Connexion admin (démo frontend)
```
URL      : /admin/login.html
Email    : admin@gramas.com
Password : admin123
```

---

## APIs disponibles (backend PHP)

| Méthode | Route | Description | Auth |
|---------|-------|-------------|------|
| GET | /api/produits | Liste produits | Non |
| GET | /api/produits?cat=lingerie | Filtrer par catégorie | Non |
| GET | /api/produits?q=brassiere | Recherche | Non |
| GET | /api/produits/{id} | Détail produit | Non |
| POST | /api/produits | Créer produit | Admin |
| PUT | /api/produits/{id} | Modifier produit | Admin |
| DELETE | /api/produits/{id} | Supprimer produit | Admin |
| GET | /api/categories | Liste catégories | Non |
| POST | /api/categories | Créer catégorie | Admin |
| GET | /api/commandes | Liste commandes | Admin |
| POST | /api/commandes | Passer une commande | Non |
| PUT | /api/commandes/{id} | Changer statut | Admin |
| POST | /api/admin/login | Connexion admin | Non |
| GET | /api/admin/stats | Statistiques | Admin |

---

## Fonctionnalités implémentées

### Frontend ✅
- Hero slider automatique (3 slides)
- 5 catégories de produits
- Grille produits avec filtres et pagination
- Panier persistant (localStorage)
- Recherche dynamique en temps réel
- Modal détail produit
- Formulaire de commande
- Section nouveautés
- Page À propos
- Formulaire de contact
- Responsive mobile / tablette / desktop
- Design violet élégant et féminin

### Backend PHP ✅ (prêt à connecter)
- Router REST complet
- Gestion produits CRUD
- Gestion catégories CRUD
- Commandes avec transaction MySQL
- Authentification admin (session + password_hash)
- Protection injection SQL (PDO + prepared statements)
- Upload images sécurisé
- Vérification stock lors de commande
- Vues MySQL pour les statistiques

### Admin Dashboard ✅
- Login sécurisé
- Statistiques (produits, commandes, revenu, clientes)
- Tableau produits avec CRUD
- Tableau commandes avec changement de statut
- Gestion catégories
- Graphique ventes par catégorie

---

## Connecter le frontend au backend

Dans `app.js`, remplacer la fonction `handleOrder` :
```javascript
async function handleOrder(e) {
  e.preventDefault();
  const response = await fetch('/api/commandes', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      nom: document.getElementById('cNom').value,
      prenom: document.getElementById('cPrenom').value,
      telephone: document.getElementById('cTel').value,
      adresse: document.getElementById('cAdresse').value,
      ville: document.getElementById('cVille').value,
      message: document.getElementById('cMessage').value,
      items: cart.map(i => ({ id: i.id, qty: i.qty, price: i.price }))
    })
  });
  const data = await response.json();
  if (data.success) {
    cart = [];
    saveCart();
    updateCartUI();
    document.getElementById('checkoutModal').style.display = 'none';
    showToast('🎉 Commande confirmée !', 4000);
  }
}
```

---

## Technologies utilisées

- **Frontend** : HTML5, CSS3 (variables CSS, Grid, Flexbox), JavaScript ES6+
- **Design** : Cormorant Garamond + Jost, palette violette élégante
- **Backend** : PHP 8 orienté objet (MVC), PDO MySQL
- **Base de données** : MySQL avec transactions, vues, index
- **Sécurité** : Sessions PHP, password_hash/verify, PDO prepared statements
