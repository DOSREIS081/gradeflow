# GradeFlow : Gestion des notes et génération des bulletins scolaires


Application web développée avec **Laravel 12**, **MySQL**, **Bootstrap 5** et **DomPDF** permettant la gestion des filières, niveaux, semestres, matières, étudiants, inscriptions et notes, avec génération automatique des relevés de notes en PDF.

## Fonctionnalités principales

- **Authentification & Contrôle d'accès (RBAC) :** séparation stricte entre l'espace **Administrateur** et l'espace **Étudiant** via middleware et protection contre l'accès non autorisé aux bulletins d'autres étudiants (IDOR).
- **Gestion Académique (Admin) :** CRUD complet des filières, niveaux, semestres (avec verrouillage de clôture `is_closed`), matières à coefficients, dossiers étudiants et inscriptions annuelles.
- **Saisie & Cohérence des Notes :** vérification automatique de l'inscription de l'étudiant dans la filière et le niveau de la matière pour l'année scolaire du semestre, avec contrainte d'unicité sur le trio `(étudiant, matière, semestre)`.
- **Espace Étudiant & Calcul Automatique :** consultation par semestre, calcul de la moyenne générale pondérée et attribution de la décision/mention (*Très Bien*, *Bien*, *Assez Bien*, *Passable*, *Rattrapage*, *Ajourné*).
- **Génération PDF (A4) :** édition d'un relevé officiel avec espace signature et cachet de la direction pour l'administrateur, et d'une copie informative pour l'étudiant.

## Installation locale

1. Cloner le dépôt et installer les dépendances PHP :
   ```bash
   composer install
   ```
2. Copier le fichier d'environnement et générer la clé :
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Configurer la base de données MySQL dans `.env` (`DB_DATABASE=gradeflow`), puis lancer les migrations et les données de démonstration :
   ```bash
   php artisan migrate --seed
   ```
4. Démarrer le serveur local :
   ```bash
   php artisan serve
   ```
