# ISITShare — Diagrammes UML

Tous les diagrammes sont écrits en **Mermaid** : ils s'affichent directement dans VS Code
(extension « Markdown Preview Mermaid Support ») et sur <https://mermaid.live>, où vous
pouvez les exporter en PNG/SVG pour le rapport.

---

## 1. Diagramme de cas d'utilisation

```mermaid
flowchart LR
    V(["👤 Visiteur"])
    E(["🎓 Étudiant"])
    A(["🛡️ Administrateur"])

    subgraph SYS["ISITShare"]
        direction TB
        UC1["S'inscrire"]
        UC2["Se connecter"]
        UC3["Consulter l'accueil"]
        UC4["Consulter la bibliothèque"]
        UC5["Rechercher / filtrer"]
        UC6["Voir le détail d'un document"]
        UC7["Télécharger un document"]
        UC8["Se déconnecter"]
        UC9["Ajouter un document"]
        UC10["Voir son profil"]
        UC11["Consulter / supprimer ses documents"]
        UC12["Consulter le dashboard"]
        UC13["Consulter les utilisateurs"]
        UC14["Modifier / supprimer tout document"]
        UC15["Gérer les matières"]
        UC16["Gérer les catégories"]
    end

    V --> UC1
    V --> UC2
    V --> UC3
    V --> UC4
    V --> UC6

    E --> UC4
    E --> UC5
    E --> UC6
    E --> UC7
    E --> UC8
    E --> UC9
    E --> UC10
    E --> UC11

    A --> UC12
    A --> UC13
    A --> UC14
    A --> UC15
    A --> UC16

    UC1 -.->|«include»| VAL["Valider les données"]
    UC2 -.->|«include»| VER["Vérifier le mot de passe"]
    UC9 -.->|«include»| PDF["Vérifier le fichier PDF"]
    UC9 -.->|«include»| AUTH["Vérifier la session"]
    UC13 -.->|«include»| ROLE["Vérifier le rôle admin"]
```

> L'héritage entre acteurs : **Étudiant** et **Administrateur** héritent des cas
> d'utilisation du **Visiteur** (consulter la bibliothèque, voir un document).
> Le diagramme ci-dessus les relie directement à ces cas pour rester lisible.

## 2. Diagramme de classes

```mermaid
classDiagram
    class User {
        -int id
        -string first_name
        -string last_name
        -string email
        -string password_hash
        -string role
        -datetime created_at
        +register(data) bool
        +login(email, password) bool
        +sharedDocuments() Document[]
        +isAdmin() bool
    }

    class Level {
        -int id
        -string code
        -string name
        -int position
        +label() string
    }

    class Specialty {
        -int id
        -string code
        -string name
        +label() string
    }

    class Subject {
        -int id
        -string name
        -string code
        -int specialty_id
        +documents() Document[]
    }

    class Category {
        -int id
        -string name
        -string slug
        +documents() Document[]
    }

    class Document {
        -int id
        -string title
        -string description
        -int semester
        -string file_name
        -string original_name
        -int file_size
        -int downloads
        -string status
        -datetime created_at
        +downloadUrl() string
        +author() User
        +isPublished() bool
    }

    User "1" --> "0..*" Document : partage
    Level "1" --> "0..*" User : possède
    Specialty "1" --> "0..*" User : possède
    Specialty "1" --> "0..*" Subject : regroupe
    Subject "1" --> "0..*" Document : classe
    Level "1" --> "0..*" Document : classe
    Category "1" --> "0..*" Document : classe
    Specialty "1" --> "0..*" Document : classe
```

### Cardinalités

| Relation | Cardinalité | Règle |
|---|---|---|
| User — Document | 1 → 0..* | un document a exactement un auteur ; un utilisateur peut partager 0 ou n documents |
| Level — User | 1 → 0..* | chaque étudiant est rattaché à un niveau |
| Level — Document | 1 → 0..* | chaque document vise un niveau |
| Specialty — User | 1 → 0..* | chaque étudiant a une spécialité |
| Specialty — Subject | 1 → 0..* | une matière appartient à une spécialité (peut être commune : `NULL`) |
| Subject — Document | 1 → 0..* | une matière regroupe plusieurs documents |
| Category — Document | 1 → 0..* | Cours, Résumés, TD, TP, Examens, Corrections |

## 3. Diagramme d'états — cycle de vie d'un document

```mermaid
stateDiagram-v2
    [*] --> EnCoursDeSaisie : étudiant ouvre le formulaire
    EnCoursDeSaisie --> Rejete : fichier invalide / champ manquant
    Rejete --> EnCoursDeSaisie : correction
    EnCoursDeSaisie --> Publie : fichier valide + insertion en base
    Publie --> Telecharge : download.php (compteur +1)
    Telecharge --> Publie
    Publie --> Masque : admin masque le document
    Masque --> Publie : admin republie
    Publie --> [*] : suppression (auteur ou admin)
    Masque --> [*] : suppression (admin)
```

## 4. Séquence — inscription

```mermaid
sequenceDiagram
    actor V as Visiteur
    participant P as register.php
    participant F as functions.php
    participant DB as MySQL

    V->>P: POST nom, prénom, email, mdp, niveau, spécialité
    P->>F: validate_register($_POST)
    F-->>P: liste d'erreurs (ou vide)
    alt erreurs
        P-->>V: réaffichage du formulaire + messages
    else données valides
        P->>DB: SELECT id FROM users WHERE email = ?
        DB-->>P: aucune ligne
        P->>P: password_hash($password)
        P->>DB: INSERT INTO users (...)
        DB-->>P: id créé
        P->>P: session_regenerate_id() + $_SESSION['user_id']
        P-->>V: redirection vers library.php (message de succès)
    end
```

## 5. Séquence — connexion

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant L as login.php
    participant DB as MySQL

    U->>L: POST email + mot de passe
    L->>DB: SELECT * FROM users WHERE email = ?
    DB-->>L: utilisateur ou aucune ligne
    alt utilisateur trouvé et password_verify() == true
        L->>L: session_regenerate_id(true)
        L->>L: $_SESSION['user_id'], $_SESSION['role']
        L-->>U: redirection (admin → admin/index.php, étudiant → library.php)
    else échec
        L-->>U: « E-mail ou mot de passe incorrect. » (message unique)
    end
```

## 6. Séquence — ajout d'un document

```mermaid
sequenceDiagram
    actor E as Étudiant
    participant U as upload.php
    participant S as Stockage uploads/documents
    participant DB as MySQL

    E->>U: GET upload.php
    U->>U: require_login()
    U-->>E: formulaire (matières, niveaux, catégories chargés)
    E->>U: POST titre, description, matière, niveau, semestre, type, fichier
    U->>U: validation des champs + jeton CSRF
    U->>U: contrôle du fichier (extension, MIME, taille ≤ 10 Mo, erreur)
    alt fichier invalide
        U-->>E: message d'erreur, formulaire conservé
    else fichier valide
        U->>S: move_uploaded_file() vers nom aléatoire .pdf
        U->>DB: INSERT INTO documents (user_id = session, ...)
        DB-->>U: id
        U-->>E: redirection vers document.php?id=… + message de succès
    end
```

## 7. Séquence — téléchargement

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant D as download.php
    participant DB as MySQL
    participant FS as uploads/documents

    U->>D: GET download.php?id=12
    D->>DB: SELECT * FROM documents WHERE id = ? AND status = 'published'
    DB-->>D: document + file_name
    D->>FS: vérification is_file()
    alt fichier absent
        D-->>U: 404 « Fichier introuvable »
    else fichier présent
        D->>DB: UPDATE documents SET downloads = downloads + 1
        D-->>U: en-têtes PDF + Content-Disposition: attachment
    end
```

## 8. Modèle relationnel (entités / associations)

```mermaid
erDiagram
    LEVELS ||--o{ USERS : "niveau de l'étudiant"
    SPECIALTIES ||--o{ USERS : "spécialité de l'étudiant"
    SPECIALTIES ||--o{ SUBJECTS : contient
    USERS ||--o{ DOCUMENTS : partage
    LEVELS ||--o{ DOCUMENTS : cible
    SPECIALTIES ||--o{ DOCUMENTS : cible
    SUBJECTS ||--o{ DOCUMENTS : classe
    CATEGORIES ||--o{ DOCUMENTS : type

    USERS {
        int id PK
        string first_name
        string last_name
        string email UK
        string password_hash
        enum role
        int level_id FK
        int specialty_id FK
        datetime created_at
    }
    LEVELS {
        int id PK
        string code
        string name
        int position
    }
    SPECIALTIES {
        int id PK
        string code
        string name
    }
    SUBJECTS {
        int id PK
        string name
        string code
        int specialty_id FK
    }
    CATEGORIES {
        int id PK
        string name
        string slug
    }
    DOCUMENTS {
        int id PK
        int user_id FK
        int subject_id FK
        int level_id FK
        int specialty_id FK
        int category_id FK
        string title
        text description
        tinyint semester
        string file_name
        string original_name
        int file_size
        int downloads
        enum status
        datetime created_at
        datetime updated_at
    }
```

Le détail des colonnes, types et contraintes se trouve dans
`docs/03-base-de-donnees.md` et dans le script `database/isitshare.sql`.
