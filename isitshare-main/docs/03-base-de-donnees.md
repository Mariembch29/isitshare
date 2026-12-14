# ISITShare — Modèle de base de données

**SGBD :** MySQL 8 / MariaDB 10.4 (XAMPP)
**Base :** `isitshare` — encodage `utf8mb4`, collation `utf8mb4_unicode_ci`, moteur `InnoDB`
**Script de création :** `database/isitshare.sql`

---

## 1. Vue d'ensemble

Six tables, dont cinq demandées au cahier des charges (`users`, `documents`, `subjects`,
`levels`, `categories`) et une sixième, `specialties`, nécessaire pour stocker et filtrer
les spécialités des étudiants (section 6 du cahier des charges).

```
levels ──┐
         ├──< users >── specialties ──< subjects
         │                  │              │
         └──────< documents >──────────────┘
                    │
              categories
```

- `users` : 1 ligne par compte (étudiant ou administrateur).
- `documents` : 1 ligne par fichier partagé ; pointe vers son auteur, sa matière, son
  niveau, sa spécialité et sa catégorie.
- `levels`, `specialties`, `subjects`, `categories` : tables de référence (listes
  déroulantes, filtres).

## 2. Dictionnaire des données

### 2.1 `levels` — niveaux universitaires

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Identifiant |
| `code` | VARCHAR(10) | NOT NULL, UNIQUE | Code court : `L1`, `L2`, `L3`, `M1`, `M2` |
| `name` | VARCHAR(50) | NOT NULL | Libellé affiché : « 1ère année Licence » |
| `position` | TINYINT UNSIGNED | NOT NULL | Ordre d'affichage (1 → 5) |

### 2.2 `specialties` — spécialités

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `code` | VARCHAR(10) | NOT NULL, UNIQUE | `GL`, `SI`, `RS`, `MDW` |
| `name` | VARCHAR(80) | NOT NULL | « Génie Logiciel », … |

### 2.3 `users` — comptes

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `first_name` | VARCHAR(60) | NOT NULL | Prénom |
| `last_name` | VARCHAR(60) | NOT NULL | Nom |
| `email` | VARCHAR(150) | NOT NULL, UNIQUE | Identifiant de connexion |
| `password_hash` | VARCHAR(255) | NOT NULL | Résultat de `password_hash()` (bcrypt, 60 car.) |
| `role` | ENUM('student','admin') | NOT NULL, défaut `student` | Rôle |
| `level_id` | INT UNSIGNED | NULL, FK → `levels.id` | Niveau (NULL pour l'admin) |
| `specialty_id` | INT UNSIGNED | NULL, FK → `specialties.id` | Spécialité |
| `created_at` | TIMESTAMP | défaut `CURRENT_TIMESTAMP` | Date d'inscription |

### 2.4 `subjects` — matières

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `name` | VARCHAR(120) | NOT NULL | « Bases de données » |
| `code` | VARCHAR(20) | NULL | Code optionnel : `BDD` |
| `specialty_id` | INT UNSIGNED | NULL, FK → `specialties.id` | Spécialité de la matière (NULL = matière commune) |

### 2.5 `categories` — types de documents

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `name` | VARCHAR(50) | NOT NULL, UNIQUE | Cours, Résumés, TD, TP, Examens, Corrections |
| `slug` | VARCHAR(50) | NOT NULL, UNIQUE | Version technique : `cours`, `td`, … (classes CSS / filtres) |

### 2.6 `documents` — documents partagés

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK | Identifiant |
| `user_id` | INT UNSIGNED | NOT NULL, FK → `users.id` (CASCADE) | Auteur du partage |
| `subject_id` | INT UNSIGNED | NOT NULL, FK → `subjects.id` (RESTRICT) | Matière |
| `level_id` | INT UNSIGNED | NOT NULL, FK → `levels.id` (RESTRICT) | Niveau visé |
| `specialty_id` | INT UNSIGNED | NULL, FK → `specialties.id` (SET NULL) | Spécialité visée |
| `category_id` | INT UNSIGNED | NOT NULL, FK → `categories.id` (RESTRICT) | Type de document |
| `title` | VARCHAR(180) | NOT NULL | Titre affiché |
| `description` | TEXT | NULL | Description libre (max 1000 car. côté formulaire) |
| `semester` | TINYINT UNSIGNED | NOT NULL, CHECK (1 ou 2) | Semestre |
| `file_name` | VARCHAR(120) | NOT NULL | Nom physique dans `uploads/documents/` (généré) |
| `original_name` | VARCHAR(255) | NOT NULL | Nom d'origine du fichier (affichage) |
| `file_size` | INT UNSIGNED | NOT NULL | Taille en octets |
| `downloads` | INT UNSIGNED | NOT NULL, défaut 0 | Compteur de téléchargements |
| `status` | ENUM('published','hidden') | NOT NULL, défaut `published` | Visibilité (modération) |
| `created_at` | TIMESTAMP | défaut `CURRENT_TIMESTAMP` | Date de publication |
| `updated_at` | TIMESTAMP | `ON UPDATE CURRENT_TIMESTAMP` | Dernière modification |

## 3. Contraintes d'intégrité

| Contrainte | Effet |
|---|---|
| `users.email` UNIQUE | un e-mail = un compte |
| `documents.user_id` → `users.id` ON DELETE CASCADE | supprimer un compte supprime ses documents |
| `documents.subject_id` / `level_id` / `category_id` → RESTRICT | impossible de supprimer une référence encore utilisée (message d'erreur explicite côté admin) |
| `documents.specialty_id` → `specialties.id` ON DELETE SET NULL | la spécialité peut être retirée sans perdre le document |
| `CHECK (semester IN (1,2))` | semestre valide uniquement |
| `file_name` NOT NULL | un document a toujours un fichier |

## 4. Index

| Index | Colonnes | Usage |
|---|---|---|
| `PRIMARY` | `id` | accès par identifiant |
| `uq_users_email` | `email` | connexion, unicité |
| `idx_users_role` | `role` | compter les étudiants |
| `idx_documents_filters` | `status, level_id, subject_id, category_id, semester` | bibliothèque + filtres |
| `idx_documents_recent` | `status, created_at` | accueil, tri par date |
| `idx_documents_user` | `user_id` | « mes documents », profil |
| `idx_documents_downloads` | `downloads` | classement (évolutions) |

## 5. Volumétrie estimée

| Table | Volume v1 | Volume cible (1 an) |
|---|---|---|
| `users` | 5 | ~1 500 |
| `documents` | 9 | ~2 000 |
| `subjects` | 10 | ~60 |
| `levels` / `categories` / `specialties` | 5 / 6 / 4 | stables |

## 6. Données d'exemple fournies par le script

- **5 niveaux**, **4 spécialités**, **10 matières**, **6 catégories**.
- **5 comptes** :

| Rôle | Nom | E-mail | Mot de passe |
|---|---|---|---|
| admin | Administrateur ISITShare | `admin@isitshare.tn` | `admin123` |
| student | Mariem Baccouche (L3 GL) | `mariem.baccouche@isitcom.tn` | `etudiant123` |
| student | Aziz Arfaoui (L2 GL) | `aziz.arfaoui@isitcom.tn` | `etudiant123` |
| student | Ines Ben Salah (M1 SI) | `ines.bensalah@isitcom.tn` | `etudiant123` |
| student | Yassine Trabelsi (L1 MDW) | `yassine.trabelsi@isitcom.tn` | `etudiant123` |

- **9 documents** : 8 publiés + 1 masqué (pour tester la modération).

> Les mots de passe sont stockés sous forme de hachage bcrypt (`$2b$10$…`), compatible avec
> `password_verify()` de PHP 8. **À l'étape 3**, ces comptes seront testés en conditions
> réelles ; les mots de passe ci-dessus sont à changer avant toute mise en ligne.

## 7. Fichiers PDF d'exemple

Les 9 fichiers PDF d'exemple sont **déjà présents** dans `uploads/documents/` (PDF d'une
page servant de contenu de démonstration). Les lignes de la table `documents` pointent vers
ces noms et la colonne `file_size` contient leur taille réelle, afin que le bouton
« Télécharger » fonctionne réellement :

```
exemple-cours-html-css.pdf
exemple-td-sql.pdf
exemple-tp-pdo.pdf
exemple-resume-algo.pdf
exemple-examen-reseaux.pdf
exemple-correction-ip.pdf
exemple-cours-securite.pdf
exemple-tp-mobile.pdf
exemple-examen-se.pdf
```

## 8. Import du script

1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. Ouvrir <http://localhost/phpmyadmin>.
3. Onglet **Importer** → choisir `database/isitshare.sql` → **Exécuter**.
4. Vérifier dans l'onglet **SQL** :

```sql
USE isitshare;
SELECT COUNT(*) AS utilisateurs FROM users;   -- 5
SELECT COUNT(*) AS documents FROM documents;  -- 9
SELECT title, status FROM documents ORDER BY id;
```

> Le script est réexécutable : il supprime puis recrée la base `isitshare`.
> **Attention :** cela efface les données existantes de cette base.
