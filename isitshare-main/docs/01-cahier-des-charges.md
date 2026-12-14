# ISITShare — Cahier des charges

**Projet :** plateforme de partage de documents pédagogiques pour les étudiants d'ISITCom
**Réalisé par :** Mariem Baccouche, Aziz Arfaoui
**Version :** 1.0 — étape 1 (Conception)
**Date :** décembre 2026

---

## 1. Contexte et problématique

Les étudiants d'ISITCom échangent aujourd'hui leurs cours, TD, TP, résumés et examens
par groupes Facebook, WhatsApp ou par e-mail. Ces canaux posent trois problèmes :

1. **Perte** : les fichiers disparaissent dans le fil de discussion.
2. **Désordre** : impossible de filtrer par niveau, semestre, matière ou type de document.
3. **Fiabilité** : aucune trace de l'auteur, aucun contrôle du contenu.

**ISITShare** centralise ces ressources dans une seule application web : chaque étudiant
crée un compte, partage ses fichiers PDF et retrouve en quelques clics le document dont
il a besoin.

## 2. Objectifs

| Objectif | Indicateur de réussite |
|---|---|
| Centraliser les documents pédagogiques | Tous les documents consultables depuis une page « Bibliothèque » unique |
| Retrouver un document rapidement | Recherche par titre/matière + 4 filtres combinables, résultat en moins de 2 secondes |
| Permettre le partage par les étudiants | Formulaire d'upload fonctionnel, fichier PDF réellement stocké et téléchargeable |
| Garantir un minimum de qualité | Modération par un administrateur (masquer / supprimer un document) |
| Rester simple et responsive | Utilisable sur téléphone (≥ 360 px) et sur ordinateur |

## 3. Acteurs et rôles

| Acteur | Description | Droits |
|---|---|---|
| **Visiteur** (non connecté) | Toute personne qui ouvre le site | Accueil, bibliothèque, détail d'un document, inscription, connexion |
| **Étudiant** (connecté) | Utilisateur avec un compte validé, `role = student` | Tout ce que fait le visiteur + ajout de documents, téléchargement, profil, « mes documents », déconnexion |
| **Administrateur** | Compte spécial, `role = admin` | Tout ce que fait l'étudiant + dashboard, liste des utilisateurs, modification/suppression de tout document, gestion des matières et des catégories |

> Un étudiant ne doit **jamais** pouvoir accéder aux pages du dossier `admin/`, même en
> tapant l'URL à la main : chaque page administrateur vérifie le rôle côté serveur.

## 4. Besoins fonctionnels

Légende priorité : **M** = must have (v1), **S** = should have (v1 si le temps le permet).

### 4.1 Authentification

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F01 | S'inscrire avec nom, prénom, e-mail, mot de passe, confirmation, niveau, spécialité | Visiteur | M |
| F02 | Valider les données du formulaire (champs obligatoires, format e-mail, e-mail unique, mot de passe ≥ 8 caractères, confirmation identique) | Système | M |
| F03 | Hacher le mot de passe avec `password_hash()` (jamais de mot de passe en clair) | Système | M |
| F04 | Se connecter avec e-mail + mot de passe, message d'erreur générique en cas d'échec | Étudiant, Admin | M |
| F05 | Se déconnecter (destruction complète de la session) | Étudiant, Admin | M |
| F06 | Rester connecté entre les pages (session PHP) | Étudiant, Admin | M |
| F07 | Rediriger vers la page demandée après connexion | Étudiant | S |

### 4.2 Accueil

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F08 | Afficher le logo textuel ISITShare + une présentation courte de la plateforme | Tous | M |
| F09 | Bouton « Accéder à la bibliothèque » | Tous | M |
| F10 | Afficher les 6 derniers documents ajoutés (cartes) | Tous | M |
| F11 | Afficher 3 statistiques réelles calculées en base : nombre de documents, nombre d'étudiants, nombre de matières | Tous | M |

### 4.3 Bibliothèque, recherche et filtres

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F12 | Lister tous les documents publiés sous forme de cartes (titre, matière, niveau, type, auteur, date) | Tous | M |
| F13 | Rechercher par titre **ou** nom de matière (barre de recherche) | Tous | M |
| F14 | Filtrer par niveau | Tous | M |
| F15 | Filtrer par semestre | Tous | M |
| F16 | Filtrer par matière | Tous | M |
| F17 | Filtrer par type de document (catégorie) | Tous | M |
| F18 | Filtrer par spécialité (filtre complémentaire, utile à l'organisation par spécialité) | Tous | S |
| F19 | Combiner recherche + filtres, conserver les filtres actifs dans l'URL et afficher « aucun résultat » proprement | Tous | M |
| F20 | Paginer les résultats (12 documents par page) | Tous | S |
| F21 | Afficher le nombre de téléchargements de chaque document | Tous | M |

### 4.4 Document

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F22 | Consulter la fiche détaillée d'un document : titre, description, matière, niveau, semestre, type, auteur, date, taille du fichier, téléchargements | Tous | M |
| F23 | Télécharger le PDF via un lien contrôlé (`download.php?id=…`) qui vérifie que le document existe et est publié | Tous | M |
| F24 | Incrémenter le compteur de téléchargements à chaque téléchargement | Système | M |
| F25 | Afficher les documents similaires (même matière) sur la fiche | Tous | S |

### 4.5 Ajout de document

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F26 | Accéder au formulaire d'ajout uniquement si connecté | Étudiant | M |
| F27 | Saisir titre, description, matière, niveau, semestre, type et joindre un fichier | Étudiant | M |
| F28 | Vérifier le fichier : extension `.pdf`, type MIME `application/pdf`, taille ≤ 10 Mo, erreur d'upload = 0 | Système | M |
| F29 | Renommer le fichier stocké (nom aléatoire) et le placer dans `uploads/documents/` | Système | M |
| F30 | Enregistrer le document avec l'auteur = utilisateur connecté (jamais un champ du formulaire) | Système | M |
| F31 | Afficher un message de succès puis rediriger vers la fiche du document créé | Système | M |

### 4.6 Profil et « mes documents »

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F32 | Afficher nom, prénom, e-mail, niveau, spécialité, date d'inscription | Étudiant | M |
| F33 | Afficher la liste des documents partagés par l'étudiant, avec accès à la fiche et suppression de **ses propres** documents | Étudiant | M |
| F34 | Afficher le nombre de documents partagés | Étudiant | M |

### 4.7 Administration

| ID | Besoin | Acteur | Priorité |
|---|---|---|---|
| F35 | Dashboard avec statistiques : nombre d'utilisateurs, d'étudiants, de documents, de téléchargements cumulés, répartition par catégorie | Admin | M |
| F36 | Consulter la liste des utilisateurs (nom, e-mail, niveau, spécialité, rôle, date d'inscription) avec recherche | Admin | M |
| F37 | Consulter la liste de tous les documents, y compris masqués | Admin | M |
| F38 | Ajouter un document depuis l'administration (au nom de l'admin) | Admin | M |
| F39 | Modifier les métadonnées d'un document (titre, description, matière, niveau, semestre, catégorie) | Admin | M |
| F40 | Masquer / republier un document inapproprié | Admin | M |
| F41 | Supprimer un document (ligne en base **et** fichier physique) | Admin | M |
| F42 | Gérer les matières : ajouter, modifier, supprimer (suppression refusée si des documents y sont rattachés) | Admin | M |
| F43 | Gérer les catégories : ajouter, modifier, supprimer (mêmes règles) | Admin | M |

## 5. Règles de gestion

1. Un e-mail ne peut être utilisé que par un seul compte (contrainte `UNIQUE` en base).
2. Le premier compte administrateur est créé par le script SQL ; les inscriptions créent
   toujours des comptes `student` (le rôle n'est jamais lu depuis un formulaire).
3. Un document appartient à un seul utilisateur, une seule matière, un seul niveau, un seul
   semestre et une seule catégorie.
4. Un document masqué (`status = hidden`) n'apparaît ni dans la bibliothèque, ni à l'accueil,
   ni dans les statistiques publiques ; il reste visible par l'admin et par son auteur dans
   « mes documents » avec un badge « masqué ».
5. Un étudiant ne peut supprimer que les documents dont il est l'auteur ; l'admin peut
   supprimer n'importe quel document.
6. Supprimer une matière ou une catégorie est impossible tant qu'un document y est rattaché
   (intégrité référentielle `ON DELETE RESTRICT`).
7. Le nom du fichier stocké ne vient jamais de l'utilisateur : il est généré
   (`bin2hex(random_bytes(16)) . '.pdf'`) pour empêcher toute exécution de script.
8. Le dossier `uploads/documents/` n'est jamais listé ni servi directement : tout passe par
   `download.php` (contrôle d'accès + en-têtes `Content-Disposition`).

## 6. Besoins non fonctionnels

| Domaine | Exigence |
|---|---|
| **Sécurité** | `password_hash()` / `password_verify()`, PDO + requêtes préparées, `htmlspecialchars()` sur toute sortie, jeton CSRF sur les formulaires POST, validation serveur systématique, contrôle du rôle sur chaque page protégée, vérification réelle du PDF (extension + MIME + taille), `session_regenerate_id()` après connexion |
| **Ergonomie** | 3 clics maximum pour atteindre un document ; messages de succès/erreur visibles (alertes Bootstrap) ; état « actif » dans la navigation |
| **Performance** | Page bibliothèque < 2 s avec 500 documents ; index SQL sur les colonnes de filtre |
| **Responsive** | Grille Bootstrap 5 : 3 colonnes sur ordinateur, 2 sur tablette, 1 sur téléphone ; menu burger sous 992 px |
| **Compatibilité** | Chrome, Edge, Firefox, Safari récents ; PHP ≥ 8.0 ; MySQL 8 / MariaDB 10.4 |
| **Maintenabilité** | Code procédural PHP clair, un fichier = une page, fonctions utilitaires centralisées dans `includes/functions.php`, commentaires en français |
| **Langue** | Interface entièrement en français, encodage utf8mb4 |

## 7. Contraintes techniques

- **Frontend :** HTML5, CSS3, Bootstrap 5.3 (CDN), Bootstrap Icons, JavaScript (menu, confirmation de suppression, aperçu du nom de fichier).
- **Backend :** PHP 8 procédural (sans framework, sans Composer).
- **Base de données :** MySQL / MariaDB, base `isitshare`, PDO en mode exception.
- **Serveur local :** XAMPP (Apache + MySQL + PHP).
- **Éditeur :** Visual Studio Code.
- **Pas de `mod_rewrite`** : URL explicites (`document.php?id=12`), plus simples à déployer sur XAMPP.
- **Pas de dépendance externe payante** ; Bootstrap et les icônes via CDN.

## 8. Charte graphique

### Couleurs

| Rôle | Nom | Code |
|---|---|---|
| Bleu foncé (en-têtes, footer) | `--isit-dark` | `#0B2545` |
| Bleu principal (boutons, liens) | `--isit-blue` | `#1D4E89` |
| Bleu clair (accents, badges, survols) | `--isit-accent` | `#2E86DE` |
| Bleu très clair (fonds de section) | `--isit-light` | `#E8F1FB` |
| Blanc | `--isit-white` | `#FFFFFF` |
| Gris texte secondaire | `--isit-muted` | `#5A6B82` |
| Bordure douce | `--isit-border` | `#D6E2F0` |

### Typographie
- Titres : **Poppins** (600/700), via Google Fonts.
- Texte : **Inter** / `system-ui`, 16 px, hauteur de ligne 1.6.

### Composants
- **Logo textuel :** « ISIT<span class="accent">Share</span> » — « ISIT » en blanc sur bleu foncé, « Share » en bleu clair ; version SVG dans `assets/img/logo.svg`.
- **Cartes de documents :** bordure 1 px `--isit-border`, coins arrondis 14 px, ombre douce au survol, badge de catégorie coloré en haut, icône PDF rouge, titre sur 2 lignes max.
- **Boutons :** `.btn-primary` = bleu principal, `.btn-outline` = bordure bleue, coins arrondis 10 px.
- **Formulaires :** labels au-dessus, `form-control` + `form-select`, messages d'erreur en rouge sous le champ.

## 9. Arborescence prévue du projet

```
isitshare/                          ← dossier à placer dans C:\xampp\htdocs\
├── index.php                       Accueil (présentation, derniers docs, stats)
├── register.php                    Inscription
├── login.php                       Connexion
├── logout.php                      Déconnexion
├── library.php                     Bibliothèque + recherche + filtres + pagination
├── document.php                    Détail d'un document
├── upload.php                      Ajouter un document
├── download.php                    Téléchargement contrôlé du PDF
├── profile.php                     Mon profil
├── my-documents.php                Mes documents (modifier/supprimer les siens)
├── admin/
│   ├── index.php                   Dashboard + statistiques
│   ├── users.php                   Liste des utilisateurs
│   ├── documents.php               Tous les documents + masquer/supprimer
│   ├── document-form.php           Ajout / modification d'un document
│   ├── subjects.php                Gestion des matières
│   └── categories.php              Gestion des catégories
├── includes/
│   ├── config.php                  Constantes + connexion PDO
│   ├── functions.php               e(), redirect(), flash(), csrf_token(), validate…
│   ├── auth.php                    current_user(), require_login(), require_admin()
│   ├── header.php                  <head>, navbar, ouverture du conteneur
│   └── footer.php                  footer, scripts, fermeture des balises
├── assets/
│   ├── css/style.css               Styles personnalisés (charte graphique)
│   ├── js/main.js                  Confirmations, aperçu fichier, fermeture alertes
│   └── img/logo.svg                Logo textuel
├── uploads/
│   └── documents/                  PDF renommés (.htaccess : deny from all)
├── database/
│   └── isitshare.sql               Script de création + données d'exemple
└── docs/                           Conception, UML, documentation, captures
```

## 10. Planning de réalisation (7 étapes)

| Étape | Contenu | Livrables | Validation |
|---|---|---|---|
| **1. Conception** | Analyse, cahier des charges, UML, modèle de données | `docs/01`, `docs/02`, `docs/03`, `database/isitshare.sql` | ✅ en cours |
| **2. Design** | Maquettes des 9 pages, charte appliquée, logo | Maquettes HTML de référence, `assets/css/style.css`, `logo.svg` | à valider |
| **3. Préparation** | XAMPP, base `isitshare`, arborescence, `config.php` | Base créée et testée, connexion PDO qui répond | à valider |
| **4. Frontend** | Header/footer, accueil, bibliothèque, formulaires, cartes | Pages statiques navigables et responsives | à valider |
| **5. Backend** | Auth, upload, recherche/filtres, téléchargement, profil, admin | Application fonctionnelle de bout en bout | à valider |
| **6. Tests** | Plan de tests, sécurité, responsive | Rapport de tests + corrections | à valider |
| **7. Finalisation** | Documentation, captures, support de présentation | Dossier final | à valider |

## 11. Critères d'acceptation (recette v1)

1. Un visiteur peut créer un compte, se déconnecter, se reconnecter, et son mot de passe
   n'apparaît jamais en clair dans la base.
2. Un étudiant connecté peut envoyer un PDF de 3 Mo, le retrouver dans la bibliothèque,
   ouvrir sa fiche et le télécharger ; le compteur de téléchargements s'incrémente.
3. Envoyer un fichier `.exe` ou un PDF de 20 Mo affiche une erreur claire et n'écrit rien en base.
4. La recherche « web » + filtre « L2 » + filtre « TD » renvoie exactement les documents
   correspondants.
5. Un étudiant qui tape `admin/index.php` est renvoyé vers l'accueil avec un message d'erreur.
6. L'administrateur masque un document : il disparaît de la bibliothèque mais reste dans
   son dashboard.
7. L'application s'affiche correctement sur un écran de 375 px de large.

## 12. Évolutions possibles (hors périmètre v1)

Aperçu PDF dans le navigateur, notation/commentaires des documents, favoris, notifications
par e-mail, recherche plein texte (`FULLTEXT`), récupération de mot de passe par e-mail,
avatar utilisateur, statistiques par spécialité, API JSON.
