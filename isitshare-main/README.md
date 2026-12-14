# ISITShare

Plateforme de partage de documents pédagogiques pour les étudiants d'ISITCom
(Institut Supérieur d'Informatique et des Technologies de Communication — Tunisie).


Application **PHP 8 + MySQL/MariaDB**, interface **HTML5 / CSS3 / Bootstrap 5 / JavaScript**,
prévue pour tourner sous **XAMPP**.

---

## 1. Ce que fait l'application

| Espace | Fonctionnalités |
|---|---|
| **Visiteur** | Accueil (présentation, derniers documents, statistiques réelles), bibliothèque, recherche, filtres, fiche d'un document, téléchargement PDF, inscription, connexion |
| **Étudiant** | Tout ce qui précède + ajout d'un document PDF, profil, « mes documents », suppression de ses propres documents, déconnexion |
| **Administrateur** | Tout ce qui précède + dashboard (statistiques, répartition par type, documents les plus téléchargés, derniers inscrits), liste des utilisateurs avec recherche, ajout / modification / masquage / suppression de documents, gestion des matières, gestion des catégories |

Aucun bouton fictif : chaque action écrit réellement en base et/ou manipule un vrai fichier.

## 2. Installation et lancement avec XAMPP (5 minutes)

### Prérequis

- Git
- XAMPP avec PHP 8+ et l'extension PDO MySQL
- MySQL/MariaDB (celui fourni avec XAMPP convient)

### Étape 1 — Cloner le projet

Dans PowerShell ou Git Bash :

```bash
cd C:\xampp\htdocs
git clone https://github.com/MariemOmri216/isitshare.git
cd isitshare
```

Le dossier du projet doit se trouver ici :

```
C:\xampp\htdocs\isitshare
```

### Étape 2 — Démarrer XAMPP

Ouvrez le panneau XAMPP et démarrez **Apache** et **MySQL**. L'application utilise PHP 8+ et PDO MySQL.

### Étape 3 — Importer la base de données

Deux possibilités :

**a) phpMyAdmin (recommandé)**
1. Ouvrir <http://localhost/phpmyadmin>
2. Onglet **Importer** → choisir `database/isitshare.sql` → **Exécuter**

**b) Ligne de commande (Git Bash / cmd)**
```bash
C:\xampp\mysql\bin\mysql.exe -u root -p < C:\xampp\htdocs\isitshare\database\isitshare.sql
```

Le script crée la base `isitshare`, les 6 tables, les index, les clés étrangères et
les données d'exemple (5 comptes, 9 documents, 10 matières, 6 catégories).
⚠️ Le script **supprime et recrée** la base `isitshare` si elle existe déjà. Ne l'importez
pas si cette base contient des données à conserver.

### Étape 4 — Vérifier les paramètres de connexion

Fichier `includes/config.php` :

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');   // port MySQL de XAMPP
define('DB_NAME', 'isitshare');
define('DB_USER', 'root');
define('DB_PASS', '');       // vide par défaut sous XAMPP
```

Si votre `root` MySQL a un mot de passe, indiquez-le dans `DB_PASS`.

### Étape 5 — Ouvrir le site

Visitez <http://localhost/isitshare>.

### Lancement avec le serveur PHP intégré (optionnel)

Pour une vérification locale rapide, vous pouvez utiliser le serveur intégré de PHP
après avoir démarré MySQL et importé la base :

```powershell
cd C:\xampp\htdocs\isitshare
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8000
```

Ouvrez ensuite <http://127.0.0.1:8000>. Si MySQL n'utilise pas le port `3306`, définissez
`$env:ISITSHARE_DB_PORT = '3307'` dans cette même fenêtre PowerShell avant de lancer PHP.
Le serveur PHP intégré est réservé au développement local ; utilisez Apache/XAMPP pour
tester les règles `.htaccess` du projet.

## 3. Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@isitshare.tn` | `admin123` |
| Étudiante L3 Génie Logiciel | `mariem.baccouche@isitcom.tn` | `etudiant123` |
| Étudiant L2 Génie Logiciel | `aziz.arfaoui@isitcom.tn` | `etudiant123` |
| Étudiante M1 Systèmes d'Information | `ines.bensalah@isitcom.tn` | `etudiant123` |
| Étudiant L1 Multimédia & Dev Web | `yassine.trabelsi@isitcom.tn` | `etudiant123` |

## 4. Structure des fichiers

```
isitshare/
├── index.php                  Accueil (présentation, 6 derniers documents, statistiques)
├── library.php                Bibliothèque : recherche + 5 filtres + pagination
├── document.php               Fiche détaillée d'un document
├── download.php               Téléchargement contrôlé du PDF (+ compteur)
├── register.php               Inscription
├── login.php                  Connexion
├── logout.php                 Déconnexion (POST + CSRF)
├── upload.php                 Ajout d'un document par un étudiant
├── document-delete.php        Suppression d'un document (auteur ou admin)
├── profile.php                Profil + documents partagés
├── my-documents.php           Mes documents (tableau + actions)
├── admin/
│   ├── index.php              Dashboard administrateur
│   ├── users.php              Liste des utilisateurs + recherche
│   ├── documents.php          Tous les documents + masquer/republier/supprimer
│   ├── document-form.php      Ajouter / modifier un document
│   ├── subjects.php           Gestion des matières
│   └── categories.php         Gestion des catégories
├── includes/
│   ├── config.php             Constantes, session, connexion PDO
│   ├── functions.php          Utilitaires (échappement, URL, flash, CSRF, formats…)
│   ├── auth.php               current_user(), require_login(), require_admin()
│   ├── uploads.php            Validation + stockage sécurisé des PDF
│   ├── header.php             <head>, navbar, messages flash
│   ├── footer.php             Pied de page + scripts
│   ├── document-card.php      Carte de document réutilisable
│   └── admin-nav.php          Sous-navigation de l'administration
├── assets/
│   ├── css/style.css          Charte graphique (bleu foncé / bleu clair / blanc)
│   ├── js/main.js             Confirmations, aperçu du fichier, fermeture des alertes
│   └── img/logo.svg           Logo ISITShare
├── uploads/documents/         PDF envoyés (nom aléatoire) + .htaccess « deny »
├── database/isitshare.sql     Script de création + données d'exemple
└── docs/                      Cahier des charges, UML, modèle de données
```

## 5. Sécurité mise en place

- Mots de passe hachés avec `password_hash()` (bcrypt) et vérifiés avec `password_verify()`.
- **PDO en requêtes préparées** (mode erreur exception, `EMULATE_PREPARES = false`).
- Toutes les sorties passent par `htmlspecialchars()` (`e()`).
- **Jeton CSRF** sur chaque formulaire POST (inscription, connexion, upload, suppression, admin).
- Validation **serveur** de chaque champ (longueurs, e-mails, identifiants existants, semestre ∈ {1,2}).
- Upload : extension `.pdf`, signature réelle `%PDF-`, taille ≤ 10 Mo, nom de fichier aléatoire.
- Dossier `uploads/documents/` interdit en accès direct (`.htaccess`), fichiers servis par `download.php`.
- Contrôle du rôle sur **chaque** page : `require_login()` / `require_admin()`.
- `session_regenerate_id(true)` à la connexion, destruction complète à la déconnexion.
- Le rôle et l'auteur ne viennent jamais du formulaire (lecture en session).
- Documents masqués : invisibles pour les visiteurs (404), visibles par leur auteur et l'admin.

## 6. Tests rapides après installation

| # | Action | Résultat attendu |
|---|---|---|
| 1 | Ouvrir l'accueil | 6 derniers documents, 4 statistiques non nulles, aucun message d'erreur |
| 2 | Bibliothèque | 8 documents (le 9e est masqué pour démontrer la modération) |
| 3 | Rechercher « reseaux » | 2 résultats |
| 4 | Filtrer Niveau = M1 + Type = Cours | 1 résultat |
| 5 | Cliquer sur « PDF » d'une fiche | Le fichier PDF se télécharge, le compteur augmente de 1 |
| 6 | S'inscrire avec un nouvel e-mail | Redirection vers la bibliothèque, message de bienvenue |
| 7 | Se connecter en étudiant → Ajouter | Formulaire accepté, redirection vers la fiche créée |
| 8 | Envoyer un `.txt` ou un `.exe` | Message « Seuls les fichiers PDF sont acceptés », rien en base |
| 9 | Taper `admin/index.php` en étant étudiant | Retour à l'accueil avec « Accès refusé » |
| 10 | Admin → Documents → icône œil | Le document disparaît de la bibliothèque (badge « Masqué ») |
| 11 | Admin → Matières → supprimer une matière utilisée | Refus avec message d'intégrité |
| 12 | Se déconnecter puis revenir sur `profile.php` | Redirection vers la page de connexion |

## 7. Dépannage

| Problème | Solution |
|---|---|
| « Connexion à la base de données impossible » | MySQL n'est pas démarré, ou la base `isitshare` n'est pas importée, ou `DB_PASS` est incorrect |
| **Un autre MySQL occupe le port 3306** | Cas d'un MySQL Server installé à côté de XAMPP : soit arrêter le service MySQL (`services.msc`), soit changer le port de XAMPP (Config → my.ini → `port=3307`) et mettre `DB_PORT` à `3307` dans `includes/config.php` — la variable d'environnement `ISITSHARE_DB_PORT` permet aussi de choisir le port |
| Un PDF de 10 Mo est refusé | Augmenter `upload_max_filesize` et `post_max_size` dans `C:\xampp\php\php.ini` (le `.htaccess` du projet tente déjà 20M/24M) |
| Erreur 404 sur les pages | Le dossier n'est pas dans `htdocs/isitshare` ou Apache n'est pas démarré |
| Les styles ne s'appliquent pas | Connexion Internet nécessaire (Bootstrap et les polices viennent d'un CDN) |

## 8. Base de données

6 tables InnoDB / utf8mb4 : `users`, `documents`, `subjects`, `levels`, `specialties`, `categories`.
Le dictionnaire complet des données, les cardinalités et les diagrammes UML sont dans :

- `docs/01-cahier-des-charges.md`
- `docs/02-diagrammes-uml.md`
- `docs/03-base-de-donnees.md`
