# 🍽️ Plateforme de Restauration & Commandes en Ligne

Application web de commande en ligne pour un restaurant — **Phase 1 : PHP natif**
(3ème année IIR — Année universitaire 2026/2027).

> Objectif : gérer un catalogue de produits, un panier (session), le calcul des totaux
> TTC, et le suivi du statut d'une commande par l'équipe en cuisine.

---

## ✨ Fonctionnalités

### Espace Client
- **Inscription & connexion** (mots de passe hachés en **bcrypt** via `password_hash` / `password_verify`).
- **Espace client** : profil (nom, téléphone, changement de mot de passe) + **adresses de livraison** (ajout / suppression / adresse par défaut).
- **Menu** filtrable par **catégories** (Entrées, Plats, Desserts, Boissons) + **fiche produit** détaillée (description, ingrédients, prix).
- **Panier** (session) : ajout / modification de quantité / suppression, **calcul automatique du sous-total, de la TVA et du total TTC**.
- **Commande** : choix du mode **À emporter** ou **Livraison**, sélection ou saisie d'une adresse, notes pour la cuisine. Frais de livraison calculés automatiquement (gratuits au-delà d'un seuil).
- **Historique & suivi** des commandes avec **frise de progression en temps réel** :
  `Reçue → En préparation → Prête → En cours de livraison → Livrée` (ou `Annulée`).

### Espace Restaurant / Administration (Cuisine & Gérant)
- **Tableau de bord** : commandes du jour, chiffre d'affaires quotidien, commandes à traiter, nombre de clients, plats actifs.
- **Gestion de la carte (CRUD)** : ajout / modification / **masquage-désactivation** / suppression des plats + gestion des **catégories**.
- **Interface Cuisine** : visualisation des commandes arrivantes (filtrable par statut) et **changement de statut** en temps réel.
- **Sécurisation des accès** : seul le rôle `admin` peut accéder au tableau de bord et modifier la carte.

### Bonus
- **Simulation d'un e-mail de confirmation** de commande (journalisé dans `emails.log`).

---

## 📁 Structure du projet

```
examenphp/
├── config.php            # Connexion PDO + constantes + fonctions utilitaires
├── database.sql          # Schéma MySQL + données de démonstration
├── index.php             # Accueil : menu filtrable + fiche produit
├── register.php          # Inscription
├── login.php             # Connexion
├── logout.php            # Déconnexion
├── cart.php              # Panier
├── checkout.php          # Validation de la commande
├── orders.php            # Historique + suivi des commandes (client)
├── account.php           # Espace client : profil + adresses
├── include/
│   ├── header.php        # En-tête commun (navigation, flash)
│   └── footer.php        # Pied de page commun
├── admin/
│   ├── dashboard.php     # Tableau de bord (stats)
│   ├── menu.php          # Gestion de la carte (CRUD plats + catégories)
│   └── orders.php        # Interface cuisine (suivi / statuts)
├── assets/
│   └── style.css         # Styles (responsive)
└── README.md
```

> **Séparation traitement / affichage** : la logique SQL et les règles métier sont
> dans `config.php` (fonctions) et en tête de chaque page ; l'affichage HTML est
> dans les corps de page et les `include/`.

---

## 🗄️ Base de données

| Table | Rôle |
|-------|------|
| `users` | Clients & admins (rôle `client` / `admin`), mot de passe **haché** |
| `categories` | Catégories du menu |
| `dishes` | Plats (catégorie, description, ingrédients, prix, image, actif) |
| `orders` | Commandes (mode de retrait, statut, total TTC, frais, notes) |
| `order_items` | Lignes d'une commande (article, prix unitaire, quantité) |
| `deliveries` | Adresses de livraison enregistrées par client |

---

## 🚀 Installation (XAMPP)

### Prérequis
- **XAMPP** (Apache + MySQL/MariaDB + PHP) installé.

### Étapes
1. **Copier le dossier** `examenphp` dans le dossier `htdocs` de XAMPP :
   `C:\xampp\htdocs\examenphp`
2. **Démarrer** Apache et MySQL dans le panneau de contrôle XAMPP.
3. **Importer la base de données** :
   - Ouvrir <http://localhost/phpmyadmin> → onglet **Importer** → choisir `database.sql` → **Exécuter**.
   - *(ou en ligne de commande : `mysql -u root < database.sql`)*
4. **Adapter la connexion** (si besoin) dans `config.php` :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');          // mot de passe root XAMPP par défaut
   define('DB_NAME', 'restauration');
   ```
5. **Ouvrir l'application** : <http://localhost/examenphp>

---

## 👤 Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| 👤 Client | `jean.dupont@mail.com` | `client123` |
| 🛠️ Admin (Gérant) | `gerant@resto.fr` | `admin123` |

> Les mots de passe stockés en base sont des **hashes bcrypt** (jamais en clair).
> Vous pouvez aussi créer un compte via la page d'inscription.

---

## 🔒 Sécurité

- **Mots de passe** : hachés avec `password_hash(PASSWORD_DEFAULT)` (bcrypt), vérifiés avec `password_verify`.
- **Requêtes SQL** : **requêtes préparées PDO** partout (protection contre l'injection SQL).
- **Affichage** : échappement systématique via `e()` / `htmlspecialchars` (protection XSS).
- **Sessions** : panier et utilisateur en session ; `session_regenerate_id` à la connexion.
- **Contrôle d'accès** : fonctions `require_login()` et `require_admin()` protègent les pages.
- **Totaux recalculés côté serveur** au checkout (jamais de confiance au client).

---

## 📊 Modèle de statuts de commande

```
recue → en_preparation → prete → en_livraison → livree
   └────────────────────── annulee (à tout moment)
```

Le client suit la progression en temps réel sur sa page **Mes commandes**.
L'équipe cuisine change le statut depuis l'**Interface Cuisine**.

---

## 🗺️ Phase 2 (à venir)

Migration du projet vers **Laravel** (architecture MVC) :
Migrations, Eloquent, contrôleurs, Blade, middleware d'authentification,
interface responsive et README d'installation.

---

*Projet réalisé dans le cadre de la formation 3ème année IIR — Programmation PHP & Framework.*
