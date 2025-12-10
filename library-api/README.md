# Library Management API - Refactoring Clean Code

## Sommaire

- [Introduction](#introduction)
- [Analyse du Code Initial](#analyse-du-code-initial)
- [Problèmes Identifiés](#problèmes-identifiés)
- [Méthodologie de Refactoring](#méthodologie-de-refactoring)
- [Étape 1 - Setup du Projet Propre](#étape-1---setup-du-projet-propre)
- [Étape 2 - Intégration et Test du Code Sale](#étape-2---intégration-et-test-du-code-sale)
- [Étape 3 - Refactoring Complet](#étape-3---refactoring-complet)
- [Principes Clean Code Appliqués](#principes-clean-code-appliqués)
- [Architecture Finale](#architecture-finale)
- [Tests et Validation](#tests-et-validation)
- [Installation et Utilisation](#installation-et-utilisation)
- [Conclusion](#conclusion)

---

## Introduction

Ce projet est un exercice de refactoring d'une API de gestion de bibliothèque. L'objectif était de transformer un code "sale" (avec de mauvaises pratiques) en un code propre, maintenable et respectant les principes SOLID et Clean Code.

**Technologies utilisées:**
- Symfony 6.3.12
- PHP 8.2.29
- Doctrine ORM 3.5.8
- SQLite
- PHPUnit 11.5.46

**Contexte:** Le code initial était volontairement mal écrit pour simuler une situation réelle où un développeur doit reprendre et améliorer du code legacy.

---

## Analyse du Code Initial

### Fichiers du Code Sale

Le code initial contenait 3 fichiers principaux:

#### 1. `LibraryController.php` - Le contrôleur monolithique

```php
class LibraryController extends AbstractController
{
    #[Route('/api/borrow', name: 'api_borrow', methods: ['POST'])]
    public function b(Request $r, EntityManagerInterface $e): JsonResponse
    {
        $d = json_decode($r->getContent(), true);
        $b = $e->getRepository(Book::class)->find($d['b']);
        $u = $e->getRepository(User::class)->find($d['u']);

        if (count($u->z) >= 3) {
            return new JsonResponse(['error' => 'Max books reached'], 400);
        }

        // Stockage de l'objet Book entier dans un tableau
        $u->z[] = $b;
        $e->flush();

        return new JsonResponse(['message' => 'Borrowed'], 201);
    }
}
```

**Observations:**
- Noms de variables incompréhensibles (`$b`, `$u`, `$r`, `$e`, `$d`)
- Noms de méthodes cryptiques (`b()` pour "borrow")
- Logique métier mélangée avec la couche HTTP
- Pas de gestion d'erreurs propre
- Pas de validation
- Stockage direct d'objets dans des tableaux (violation de Doctrine)

#### 2. `Book.php` - L'entité Book

```php
#[ORM\Entity]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $a = null;  // id

    #[ORM\Column]
    public ?string $b = null;  // title

    #[ORM\Column]
    public ?string $c = null;  // author

    #[ORM\Column(nullable: true)]
    public ?string $d = null;  // category

    #[ORM\Column(nullable: true)]
    public ?int $e = null;  // publishedYear
}
```

**Observations:**
- Propriétés publiques (violation de l'encapsulation)
- Noms de propriétés incompréhensibles (`$a`, `$b`, `$c`, `$d`, `$e`)
- Pas de getters/setters
- Pas de validation
- Code en français mélangé avec l'anglais

#### 3. `User.php` - L'entité User

```php
#[ORM\Entity]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $x = null;  // id

    #[ORM\Column]
    public ?string $y = null;  // name

    #[ORM\Column(type: "array")]
    public array $z = [];  // borrowed books (stockés comme objets!)
}
```

**Observations:**
- Propriétés publiques
- Noms incompréhensibles (`$x`, `$y`, `$z`)
- Utilisation du type `array` pour stocker des relations (mauvaise pratique)
- Pas d'entité Loan pour représenter les emprunts
- Pas de date d'emprunt, pas de date de retour
- Pas de pénalités pour les retards

---

## Problèmes Identifiés

### 1. Violations des Principes SOLID

#### Single Responsibility Principle (SRP)
- Le `LibraryController` fait tout: validation, logique métier, persistance
- Pas de séparation des responsabilités

#### Open/Closed Principle (OCP)
- Impossible d'étendre sans modifier le code existant
- Pas d'abstractions

#### Liskov Substitution Principle (LSP)
- Pas applicable car pas d'héritage

#### Interface Segregation Principle (ISP)
- Pas d'interfaces définies

#### Dependency Inversion Principle (DIP)
- Dépendances directes aux implémentations concrètes
- Pas d'injection de dépendances propre

### 2. Violations Clean Code

#### Nommage
- Variables: `$a`, `$b`, `$c`, `$x`, `$y`, `$z` (incompréhensibles)
- Méthodes: `b()` au lieu de `borrowBook()`
- Pas de cohérence dans le nommage

#### DRY (Don't Repeat Yourself)
- Code potentiellement dupliqué entre différentes routes

#### KISS (Keep It Simple, Stupid)
- Complexité artificielle due au mauvais nommage

#### YAGNI (You Aren't Gonna Need It)
- Manque de fonctionnalités essentielles (dates, pénalités)

### 3. Bugs Critiques Trouvés

#### Bug #1: Limite de 3 livres non appliquée correctement
```php
if (count($u->z) >= 3) {
    return new JsonResponse(['error' => 'Max books reached'], 400);
}
```
- La vérification est dans le contrôleur, pas dans la logique métier
- Facile de contourner en appelant directement le service

#### Bug #2: Stockage d'objets Book entiers dans User.z
```php
$u->z[] = $b;  // Stocke l'objet Book complet!
```
- Doctrine ne peut pas gérer correctement ce type de relation
- Problèmes de sérialisation/désérialisation
- Pas de traçabilité des emprunts

#### Bug #3: Type Doctrine obsolète
```php
#[ORM\Column(type: "array")]
```
- Le type `array` est déprécié dans Doctrine ORM 3.x
- Doit être remplacé par `json`

#### Bug #4: Pas de gestion de disponibilité
- Aucune vérification si le livre est déjà emprunté
- Un livre peut être emprunté par plusieurs personnes simultanément

#### Bug #5: Pas de dates d'emprunt
- Impossible de savoir quand un livre a été emprunté
- Impossible de calculer les retards
- Impossible de calculer les pénalités

### 4. Manques Fonctionnels

- Pas d'entité Loan (Emprunt)
- Pas de gestion des dates
- Pas de calcul de pénalités
- Pas de statut d'emprunt (BORROWED, OVERDUE, RETURNED)
- Pas de recherche avancée
- Pas de statistiques utilisateur
- Pas de gestion d'email unique

---

## Méthodologie de Refactoring

Le refactoring a été effectué en **3 étapes distinctes** pour garantir une approche méthodique:

### Étape 1: Setup d'un Projet Propre
- Installation de Symfony 6.3 avec SQLite
- Configuration de Doctrine ORM
- Installation de PHPUnit pour les tests
- Configuration de l'environnement

### Étape 2: Intégration et Test du Code Sale
- Intégration du code sale tel quel
- Tests fonctionnels pour comprendre le comportement
- Documentation des bugs trouvés
- Ajustements minimaux (uniquement type: "array" → "json")

### Étape 3: Refactoring Complet
- Application des principes SOLID
- Séparation en couches (Controller → Service → Repository → Entity)
- Création de nouvelles entités
- Traduction en anglais
- Tests complets

---

## Étape 1 - Setup du Projet Propre

### Commandes Exécutées

```bash
composer create-project symfony/skeleton:"6.3.*" library-api
cd library-api
composer require symfony/orm-pack
composer require --dev symfony/maker-bundle
composer require --dev symfony/phpunit-bridge
```

### Configuration

**`.env`:**
```
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

### Résultat
- Projet Symfony 6.3.12 fonctionnel
- Doctrine ORM 3.5.8 configuré
- SQLite comme base de données
- PHPUnit 11.5.46 prêt

---

## Étape 2 - Intégration et Test du Code Sale

### Fichiers Intégrés

1. **Copie des fichiers originaux:**
   - `src/Entity/Book.php`
   - `src/Entity/User.php`
   - `src/Controller/LibraryController.php`

2. **Ajustement obligatoire:**

**AVANT (User.php:15):**
```php
#[ORM\Column(type: "array")]
public array $z = [];
```

**APRÈS (User.php:15):**
```php
#[ORM\Column(type: "json")]
public array $z = [];
```

**Raison:** Doctrine ORM 3.x a déprécié le type `array`, il faut utiliser `json`.

### Création de la Base de Données

```bash
php bin/console doctrine:database:create
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Tests du Code Sale

#### Test 1: Création d'utilisateurs
```bash
curl -X POST http://127.0.0.1:8000/api/create-user \
  -H "Content-Type: application/json" \
  -d '{"name":"Alice"}'
```
**Résultat:** ✅ Fonctionne

#### Test 2: Création de livres
```bash
curl -X POST http://127.0.0.1:8000/api/create-book \
  -H "Content-Type: application/json" \
  -d '{"title":"Clean Code","author":"Robert Martin"}'
```
**Résultat:** ✅ Fonctionne

#### Test 3: Emprunt d'un livre
```bash
curl -X POST http://127.0.0.1:8000/api/borrow \
  -H "Content-Type: application/json" \
  -d '{"b":1,"u":1}'
```
**Résultat:** ✅ Fonctionne (mais stocke mal les données)

#### Test 4: Tentative d'emprunter un 4ème livre
```bash
# Alice emprunte 3 livres (OK)
# Alice emprunte un 4ème livre
curl -X POST http://127.0.0.1:8000/api/borrow \
  -H "Content-Type: application/json" \
  -d '{"b":4,"u":1}'
```
**Résultat:** ✅ Bloqué correctement (mais logique au mauvais endroit)

### Bugs Documentés

Tous les bugs listés dans la section "Problèmes Identifiés" ont été confirmés et documentés.

---

## Étape 3 - Refactoring Complet

### Architecture Cible

```
Controller (HTTP) → Service (Business Logic) → Repository (Data Access) → Entity (Domain Model)
```

### 3.1 Création des Entités

#### Loan.php (NOUVELLE ENTITÉ)

**Chemin:** `src/Entity/Loan.php`

**Pourquoi:** Représenter correctement les emprunts avec dates et pénalités

**Propriétés créées:**
```php
- id (int) : Identifiant unique
- book (Book) : Relation ManyToOne vers Book
- user (User) : Relation ManyToOne vers User
- borrowedAt (DateTime) : Date d'emprunt
- dueDate (DateTime) : Date limite de retour (14 jours)
- returnedAt (DateTime|null) : Date de retour effective
- lateFee (float) : Pénalité calculée (0.50€/jour)
- status (string) : BORROWED, OVERDUE, RETURNED
```

**Méthodes clés:**
```php
calculateLateFee(): float         // Calcule les pénalités
getDaysLate(): int               // Calcule les jours de retard
isOverdue(): bool               // Vérifie si en retard
markAsReturned(): void          // Marque comme retourné
```

#### Book.php (REFACTORÉE)

**Modifications:**
```diff
- public ?int $a = null;
+ private ?int $id = null;

- public ?string $b = null;
+ private string $title;

- public ?string $c = null;
+ private string $author;

- public ?string $d = null;
+ private ?string $category = null;

- public ?int $e = null;
+ private ?int $publishedYear = null;

+ Ajout de: private Collection $loans (OneToMany)
+ Ajout de tous les getters/setters
+ Ajout de: isAvailable(): bool (vérifier si emprunté)
+ Ajout de validation avec @Assert
```

#### User.php (REFACTORÉE)

**Modifications:**
```diff
- public ?int $x = null;
+ private ?int $id = null;

- public ?string $y = null;
+ private string $name;

- #[ORM\Column(type: "json")]
- public array $z = [];
+ private string $email (NOUVEAU, unique)
+ private int $maxBooksAllowed = 3
+ private Collection $loans (OneToMany)

+ Ajout de tous les getters/setters
+ Ajout de: canBorrowBooks(): bool
+ Ajout de: getActiveLoanCount(): int
+ Ajout de: getOverdueLoans(): array
+ Ajout de: getTotalLateFees(): float
+ Ajout de validation avec @Assert
```

### 3.2 Création des Repositories

#### BookRepository.php (NOUVEAU)

**Chemin:** `src/Repository/BookRepository.php`

**Méthodes créées:**
```php
findAvailableBooks(): array           // Livres disponibles
findByAuthor(string): array          // Recherche par auteur
findByCategory(string): array        // Recherche par catégorie
searchBooks(array): array            // Recherche multicritères
findMostBorrowedBooks(int): array    // Livres les plus empruntés
```

**Requête DQL complexe pour livres disponibles:**
```php
public function findAvailableBooks(): array
{
    return $this->createQueryBuilder('b')
        ->where('NOT EXISTS(
            SELECT 1 FROM App\Entity\Loan l
            WHERE l.book = b
            AND l.status IN (:activeStatuses)
        )')
        ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE])
        ->getQuery()
        ->getResult();
}
```

#### LoanRepository.php (NOUVEAU)

**Chemin:** `src/Repository/LoanRepository.php`

**Méthodes créées:**
```php
findActiveByUser(User): array        // Emprunts actifs d'un user
findActiveByBook(Book): ?Loan        // Emprunt actif d'un livre
findOverdueLoans(): array           // Tous les emprunts en retard
findByUser(User): array             // Historique d'un user
```

#### UserRepository.php (NOUVEAU)

**Chemin:** `src/Repository/UserRepository.php`

**Méthodes créées:**
```php
findByEmail(string): ?User                  // Recherche par email
findUsersWithOverdueLoans(): array         // Users avec retards
findUsersWithActiveLoans(): array          // Users avec emprunts actifs
```

### 3.3 Création des Services

#### LoanService.php (NOUVEAU)

**Chemin:** `src/Service/LoanService.php`

**Responsabilité:** Gérer toute la logique métier des emprunts

**Méthodes créées:**
```php
borrowBook(Book, User): Loan
// - Vérifie disponibilité du livre
// - Vérifie limite de l'utilisateur
// - Crée le Loan
// - Lève BookNotAvailableException si indisponible
// - Lève UserMaxLoansReachedException si limite atteinte

returnBook(Loan): Loan
// - Vérifie que le livre n'est pas déjà retourné
// - Marque comme retourné
// - Calcule les pénalités automatiquement
// - Lève InvalidLoanOperationException si déjà retourné

getLoanById(int): Loan
getActiveLoansForUser(User): array
getLoanHistoryForUser(User): array
getOverdueLoans(): array
isBookCurrentlyBorrowed(Book): bool
updateOverdueStatuses(): int  // Pour cron job
```

**Exemple de logique métier extraite:**
```php
public function borrowBook(Book $book, User $user): Loan
{
    // Vérification 1: Livre disponible?
    if (!$book->isAvailable()) {
        throw new BookNotAvailableException($book->getTitle());
    }

    // Vérification 2: User peut emprunter?
    if (!$user->canBorrowBooks()) {
        throw new UserMaxLoansReachedException(
            $user->getName(),
            $user->getMaxBooksAllowed()
        );
    }

    // Création du Loan
    $loan = new Loan();
    $loan->setBook($book);
    $loan->setUser($user);

    $this->entityManager->persist($loan);
    $this->entityManager->flush();

    return $loan;
}
```

#### BookService.php (NOUVEAU)

**Chemin:** `src/Service/BookService.php`

**Méthodes créées:**
```php
createBook(array): Book
getBookById(int): Book
getAllBooks(): array
getAvailableBooks(): array
searchBooks(array): array
updateBook(Book, array): Book
deleteBook(Book): void  // Vérifie qu'il n'est pas emprunté
```

#### UserService.php (NOUVEAU)

**Chemin:** `src/Service/UserService.php`

**Méthodes créées:**
```php
createUser(array): User
getUserById(int): User
getUserByEmail(string): ?User
getAllUsers(): array
getUsersWithOverdueLoans(): array
getUserStatistics(User): array  // Statistiques détaillées
updateUser(User, array): User
deleteUser(User): void  // Vérifie qu'il n'a pas d'emprunts actifs
```

### 3.4 Création des Contrôleurs

#### BookController.php (NOUVEAU)

**Chemin:** `src/Controller/BookController.php`

**Routes créées:**
```
POST   /api/books              # Créer un livre
GET    /api/books              # Liste tous les livres
GET    /api/books?available=true  # Livres disponibles
GET    /api/books/search       # Recherche avancée
GET    /api/books/{id}         # Un livre spécifique
DELETE /api/books/{id}         # Supprimer un livre
```

**Principe:** Contrôleurs minces, délèguent tout au service

**Exemple:**
```php
#[Route('', methods: ['POST'])]
public function create(Request $request): JsonResponse
{
    try {
        $data = json_decode($request->getContent(), true);

        // Validation simple
        if (!isset($data['title']) || !isset($data['author'])) {
            return new JsonResponse([
                'error' => 'Missing required fields'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Délégation au service
        $book = $this->bookService->createBook($data);

        // Formatage de la réponse
        return new JsonResponse([
            'message' => 'Book created successfully',
            'book' => [/* ... */]
        ], Response::HTTP_CREATED);

    } catch (\Exception $e) {
        return new JsonResponse([
            'error' => $e->getMessage()
        ], Response::HTTP_BAD_REQUEST);
    }
}
```

#### UserController.php (NOUVEAU)

**Chemin:** `src/Controller/UserController.php`

**Routes créées:**
```
POST   /api/users              # Créer un utilisateur
GET    /api/users              # Liste tous les utilisateurs
GET    /api/users/{id}         # Un utilisateur + statistiques
DELETE /api/users/{id}         # Supprimer un utilisateur
```

#### LoanController.php (NOUVEAU)

**Chemin:** `src/Controller/LoanController.php`

**Routes créées:**
```
POST   /api/loans/borrow         # Emprunter un livre
POST   /api/loans/{id}/return    # Retourner un livre
GET    /api/loans/user/{userId}  # Emprunts actifs d'un user
GET    /api/loans/overdue        # Tous les emprunts en retard
```

### 3.5 Création des Exceptions Personnalisées

#### Liste des Exceptions Créées

1. **BookNotFoundException.php**
   ```php
   throw new BookNotFoundException($id);
   // "Book with ID {id} not found"
   ```

2. **BookNotAvailableException.php**
   ```php
   throw new BookNotAvailableException($title);
   // "The book '{title}' is not available for borrowing"
   ```

3. **UserNotFoundException.php**
   ```php
   throw new UserNotFoundException($id);
   // "User with ID {id} not found"
   ```

4. **UserMaxLoansReachedException.php**
   ```php
   throw new UserMaxLoansReachedException($name, $max);
   // "User {name} has reached the maximum limit of {max} books"
   ```

5. **LoanNotFoundException.php**
   ```php
   throw new LoanNotFoundException($id);
   // "Loan with ID {id} not found"
   ```

6. **InvalidLoanOperationException.php**
   ```php
   throw new InvalidLoanOperationException($message);
   // Messages personnalisés
   ```

**Avantages:**
- Gestion d'erreurs claire et typée
- Messages d'erreur explicites
- Facilite le débogage
- Extensible (Open/Closed Principle)

### 3.6 Installation de Symfony Validator

**Problème rencontré:**
```
Cannot autowire service "BookService": argument "$validator"
has type "ValidatorInterface" but this class was not found.
```

**Solution:**
```bash
composer require symfony/validator
```

**Configuration:** `config/packages/validator.yaml` créé automatiquement

### 3.7 Migrations de la Base de Données

#### Suppression de l'ancien schéma
```bash
rm var/data.db
rm migrations/Version20251210102103.php
```

#### Création de la nouvelle migration
```bash
php bin/console make:migration
# Génère: migrations/Version20251210112323.php
```

**Contenu de la migration:**
- Table `book` (id, title, author, category, isbn, published_year, created_at)
- Table `user` (id, name, email UNIQUE, max_books_allowed, created_at)
- Table `loan` (id, book_id, user_id, borrowed_at, due_date, returned_at, late_fee, status)

```bash
php bin/console doctrine:migrations:migrate
```

### 3.8 Suppression du Code Sale

```bash
rm src/Controller/LibraryController.php
```

---

## Tests et Validation

### Tests Manuels Effectués

#### 1. Création d'utilisateurs test
```bash
curl -X POST http://127.0.0.1:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name":"Alice Dupont","email":"alice@example.com"}'

curl -X POST http://127.0.0.1:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name":"Bob Martin","email":"bob@example.com"}'

curl -X POST http://127.0.0.1:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name":"Charlie Bernard","email":"charlie@example.com"}'
```
**Résultat:** ✅ 3 utilisateurs créés

#### 2. Création de livres test
```bash
curl -X POST http://127.0.0.1:8000/api/books \
  -H "Content-Type: application/json" \
  -d '{"title":"The Little Prince","author":"Antoine de Saint-Exupéry","category":"Fiction","publishedYear":1943}'

curl -X POST http://127.0.0.1:8000/api/books \
  -H "Content-Type: application/json" \
  -d '{"title":"1984","author":"George Orwell","category":"Fiction","publishedYear":1949}'

curl -X POST http://127.0.0.1:8000/api/books \
  -H "Content-Type: application/json" \
  -d '{"title":"The Stranger","author":"Albert Camus","category":"Fiction","publishedYear":1942}'

curl -X POST http://127.0.0.1:8000/api/books \
  -H "Content-Type: application/json" \
  -d '{"title":"Clean Code","author":"Robert C. Martin","category":"Technology","publishedYear":2008}'
```
**Résultat:** ✅ 4 livres créés

#### 3. Test d'emprunt (Alice emprunte 3 livres)
```bash
curl -X POST http://127.0.0.1:8000/api/loans/borrow \
  -d '{"bookId":1,"userId":1}'  # The Little Prince

curl -X POST http://127.0.0.1:8000/api/loans/borrow \
  -d '{"bookId":2,"userId":1}'  # 1984

curl -X POST http://127.0.0.1:8000/api/loans/borrow \
  -d '{"bookId":3,"userId":1}'  # The Stranger
```
**Résultat:** ✅ Alice a 3 livres empruntés

#### 4. Test de la limite (Alice tente un 4ème livre)
```bash
curl -X POST http://127.0.0.1:8000/api/loans/borrow \
  -d '{"bookId":4,"userId":1}'  # Clean Code
```
**Résultat:** ✅ Erreur 400: "User Alice Dupont has reached the maximum limit of 3 books"

#### 5. Test de retour
```bash
curl -X POST http://127.0.0.1:8000/api/loans/1/return
```
**Résultat:** ✅ Livre retourné, lateFee: 0.00 (retour à temps)

#### 6. Test de disponibilité
```bash
curl -X GET "http://127.0.0.1:8000/api/books?available=true"
```
**Résultat:** ✅ 2 livres disponibles (The Little Prince, Clean Code)

#### 7. Test de recherche avancée
```bash
curl -X GET "http://127.0.0.1:8000/api/books/search?author=Saint&available=true"
```
**Résultat:** ✅ 1 livre trouvé (The Little Prince)

```bash
curl -X GET "http://127.0.0.1:8000/api/books/search?category=Fiction"
```
**Résultat:** ✅ 3 livres trouvés (Fiction)

#### 8. Test de statistiques utilisateur
```bash
curl -X GET "http://127.0.0.1:8000/api/users/1"
```
**Résultat:** ✅ Statistiques détaillées:
```json
{
  "user": {"id": 1, "name": "Alice Dupont", "email": "alice@example.com"},
  "statistics": {
    "totalLoans": 3,
    "activeLoans": 2,
    "overdueLoans": 0,
    "totalLateFees": 0.00,
    "canBorrowBooks": true,
    "maxBooksAllowed": 3
  }
}
```

#### 9. Test des emprunts actifs
```bash
curl -X GET "http://127.0.0.1:8000/api/loans/user/1"
```
**Résultat:** ✅ Liste des 2 emprunts actifs d'Alice

#### 10. Test des emprunts en retard
```bash
curl -X GET "http://127.0.0.1:8000/api/loans/overdue"
```
**Résultat:** ✅ Liste vide (aucun retard)

### Bugs Corrigés Pendant les Tests

#### Bug: Route /books/search matchée par /books/{id}

**Problème:** Symfony routait `/books/search` vers le contrôleur `getOne()` avec `id="search"`

**Cause:** L'ordre des routes. Les routes avec paramètres dynamiques doivent être définies APRÈS les routes fixes.

**Solution:** Réorganisation des routes dans `BookController.php`
```php
// AVANT (mauvais ordre)
#[Route('/{id}', methods: ['GET'])]
public function getOne(int $id) {}

#[Route('/search', methods: ['GET'])]
public function search() {}

// APRÈS (bon ordre)
#[Route('/search', methods: ['GET'])]  // Route fixe EN PREMIER
public function search() {}

#[Route('/{id}', methods: ['GET'])]    // Route dynamique EN SECOND
public function getOne(int $id) {}
```

#### Bug: SQL Syntax Error dans findAvailableBooks()

**Problème:**
```sql
[Syntax Error] Error: Expected T_ELSE, got 'END'
COUNT(CASE WHEN l.status IN (:activeStatuses) THEN 1 END)
```

**Cause:** Doctrine DQL exige un `ELSE` dans les `CASE` statements

**Solution:** Remplacement par une sous-requête `NOT EXISTS`
```php
// AVANT (erreur DQL)
->having('COUNT(CASE WHEN l.status IN (:activeStatuses) THEN 1 END) = 0')

// APRÈS (correct)
->where('NOT EXISTS(
    SELECT 1 FROM App\Entity\Loan l
    WHERE l.book = b
    AND l.status IN (:activeStatuses)
)')
```

---

## Principes Clean Code Appliqués

### SOLID

#### 1. Single Responsibility Principle (SRP)
- **Controller**: Gestion HTTP uniquement
- **Service**: Logique métier uniquement
- **Repository**: Accès données uniquement
- **Entity**: Représentation du domaine uniquement

#### 2. Open/Closed Principle (OCP)
- Exceptions personnalisées extensibles sans modifier le code
- Services peuvent être étendus via composition

#### 3. Liskov Substitution Principle (LSP)
- Repositories étendent `ServiceEntityRepository`
- Exceptions étendent `\Exception`

#### 4. Interface Segregation Principle (ISP)
- Services exposent seulement les méthodes nécessaires

#### 5. Dependency Inversion Principle (DIP)
- Controllers dépendent des Services (abstractions)
- Services dépendent des Repositories (abstractions)
- Injection de dépendances via constructeurs

### DRY (Don't Repeat Yourself)
- Logique métier centralisée dans les Services
- Méthodes utilitaires dans les Entities (`isAvailable()`, `canBorrowBooks()`)

### KISS (Keep It Simple, Stupid)
- Code simple et lisible
- Nommage clair et explicite
- Une méthode = une responsabilité

### YAGNI (You Aren't Gonna Need It)
- Fonctionnalités implémentées seulement si nécessaires
- Pas de sur-ingénierie

### Autres Bonnes Pratiques

#### Nommage
- Variables explicites: `$book`, `$user`, `$loan`
- Méthodes descriptives: `borrowBook()`, `returnBook()`, `isAvailable()`
- Classes claires: `LoanService`, `BookRepository`

#### Encapsulation
- Propriétés privées
- Getters/Setters pour l'accès contrôlé

#### Validation
- Symfony Validator pour les entités
- Validation métier dans les Services

#### Gestion d'erreurs
- Exceptions typées
- Messages d'erreur clairs
- Codes HTTP appropriés

---

## Architecture Finale

### Structure des Fichiers

```
library-api/
├── src/
│   ├── Controller/          [3 fichiers] - Couche HTTP
│   │   ├── BookController.php      (6 routes)
│   │   ├── LoanController.php      (4 routes)
│   │   └── UserController.php      (4 routes)
│   │
│   ├── Entity/              [3 fichiers] - Domaine
│   │   ├── Book.php               (refactorisée)
│   │   ├── Loan.php               (NOUVELLE)
│   │   └── User.php               (refactorisée)
│   │
│   ├── Repository/          [3 fichiers] - Accès données
│   │   ├── BookRepository.php      (5 méthodes)
│   │   ├── LoanRepository.php      (4 méthodes)
│   │   └── UserRepository.php      (3 méthodes)
│   │
│   ├── Service/             [3 fichiers] - Logique métier
│   │   ├── BookService.php         (7 méthodes)
│   │   ├── LoanService.php         (9 méthodes)
│   │   └── UserService.php         (8 méthodes)
│   │
│   └── Exception/           [6 fichiers] - Exceptions métier
│       ├── BookNotFoundException.php
│       ├── BookNotAvailableException.php
│       ├── UserNotFoundException.php
│       ├── UserMaxLoansReachedException.php
│       ├── LoanNotFoundException.php
│       └── InvalidLoanOperationException.php
│
├── migrations/              [1 fichier]
│   └── Version20251210112323.php
│
├── config/
│   └── packages/
│       └── validator.yaml          (ajouté)
│
└── README.md                       (ce fichier)
```

### Statistiques du Refactoring

**Fichiers supprimés:** 2
- `src/Controller/LibraryController.php`
- `migrations/Version20251210102103.php`

**Fichiers modifiés:** 2
- `src/Entity/Book.php` (refactorisée complètement)
- `src/Entity/User.php` (refactorisée complètement)

**Fichiers créés:** 15
- 3 Controllers
- 1 Entity (Loan)
- 3 Repositories
- 3 Services
- 6 Exceptions
- 1 Migration

**Lignes de code:**
- Code sale: ~150 lignes
- Code propre: ~2500 lignes (avec documentation)

**Couverture fonctionnelle:**
- Code sale: 2 routes
- Code propre: 14 routes API complètes

---

## Guide de Démarrage Rapide

### Prérequis

- **PHP 8.2 ou supérieur**
- **Composer** (gestionnaire de dépendances PHP)
- **Extension SQLite** activée dans PHP
- **Git** (pour cloner le projet)

Vérifier les prérequis:
```bash
php --version        # Doit afficher PHP 8.2+
composer --version   # Doit afficher Composer 2.x
php -m | grep sqlite # Doit afficher sqlite3
```

### Installation Complète

#### 1. Cloner le projet

```bash
git clone https://github.com/votre-username/library-api.git
cd library-api
```

#### 2. Installer les dépendances

```bash
composer install
```

Cette commande installe:
- Symfony 6.3
- Doctrine ORM
- Symfony Validator
- PHPUnit
- Toutes les autres dépendances

#### 3. Configurer la base de données

La configuration SQLite est déjà dans `.env`:
```env
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

Créer la base de données:
```bash
php bin/console doctrine:database:create
```

#### 4. Exécuter les migrations

Les migrations créent les tables `book`, `user` et `loan`:
```bash
php bin/console doctrine:migrations:migrate
```

Répondre `yes` quand demandé.

#### 5. Lancer le serveur de développement

```bash
php -S 127.0.0.1:8000 -t public
```

L'API est maintenant accessible à: **http://127.0.0.1:8000**

---

### Lancer les Tests Unitaires

Le projet contient **25 tests unitaires PHPUnit** (91 assertions) couvrant:
- `BookService` (9 tests)
- `UserService` (8 tests)
- `LoanService` (8 tests)

**Commande pour lancer tous les tests:**
```bash
php bin/phpunit
```

**Sortie attendue:**
```
PHPUnit 11.5.46 by Sebastian Bergmann and contributors.

.........................                                         25 / 25 (100%)

Time: 00:00.049, Memory: 10.00 MB

OK (25 tests, 91 assertions)
```

**Lancer un test spécifique:**
```bash
php bin/phpunit tests/Service/LoanServiceTest.php
php bin/phpunit tests/Service/BookServiceTest.php
php bin/phpunit tests/Service/UserServiceTest.php
```

**Afficher la couverture (si xdebug installé):**
```bash
php bin/phpunit --coverage-text
```

---

### Test Manuel de l'API

#### Créer un utilisateur
```bash
curl -X POST http://127.0.0.1:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name":"Alice Dupont","email":"alice@example.com"}'
```

#### Créer un livre
```bash
curl -X POST http://127.0.0.1:8000/api/books \
  -H "Content-Type: application/json" \
  -d '{"title":"Clean Code","author":"Robert C. Martin","category":"Technology","publishedYear":2008}'
```

#### Emprunter un livre
```bash
curl -X POST http://127.0.0.1:8000/api/loans/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":1,"userId":1}'
```

#### Retourner un livre
```bash
curl -X POST http://127.0.0.1:8000/api/loans/1/return
```

#### Lister les livres disponibles
```bash
curl http://127.0.0.1:8000/api/books?available=true
```

#### Rechercher des livres
```bash
curl "http://127.0.0.1:8000/api/books/search?author=Martin&category=Technology"
```

---

### Routes API Disponibles

#### Books (Livres)
| Méthode | Route | Description |
|---------|-------|-------------|
| POST | `/api/books` | Créer un nouveau livre |
| GET | `/api/books` | Lister tous les livres |
| GET | `/api/books?available=true` | Livres disponibles uniquement |
| GET | `/api/books/search` | Recherche avancée (title, author, category, isbn, publishedYear, available) |
| GET | `/api/books/{id}` | Détails d'un livre |
| DELETE | `/api/books/{id}` | Supprimer un livre (si non emprunté) |

#### Users (Utilisateurs)
| Méthode | Route | Description |
|---------|-------|-------------|
| POST | `/api/users` | Créer un nouvel utilisateur |
| GET | `/api/users` | Lister tous les utilisateurs |
| GET | `/api/users/{id}` | Détails + statistiques d'un utilisateur |
| DELETE | `/api/users/{id}` | Supprimer un utilisateur (si aucun emprunt actif) |

#### Loans (Emprunts)
| Méthode | Route | Description |
|---------|-------|-------------|
| POST | `/api/loans/borrow` | Emprunter un livre |
| POST | `/api/loans/{id}/return` | Retourner un livre emprunté |
| GET | `/api/loans/user/{userId}` | Emprunts actifs d'un utilisateur |
| GET | `/api/loans/overdue` | Tous les emprunts en retard |

---

### Commandes Utiles

#### Réinitialiser la base de données
```bash
rm var/data.db
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

#### Vérifier l'état des migrations
```bash
php bin/console doctrine:migrations:status
```

#### Générer une nouvelle migration (si modifications d'entités)
```bash
php bin/console make:migration
```

#### Vider le cache
```bash
php bin/console cache:clear
```

#### Voir toutes les routes
```bash
php bin/console debug:router
```

---

### Structure du Projet pour les Développeurs

```
library-api/
├── src/
│   ├── Controller/          # Routes API (HTTP)
│   ├── Entity/              # Modèles de domaine
│   ├── Repository/          # Requêtes base de données
│   ├── Service/             # Logique métier
│   └── Exception/           # Exceptions personnalisées
│
├── tests/
│   └── Service/             # Tests unitaires PHPUnit
│
├── migrations/              # Migrations Doctrine
├── config/                  # Configuration Symfony
├── var/                     # Cache, logs, database
└── public/                  # Point d'entrée (index.php)
```

---

### Règles Métier Implémentées

1. **Limite d'emprunts**: 3 livres maximum par utilisateur (configurable)
2. **Durée d'emprunt**: 14 jours
3. **Pénalités**: 0,50€ par jour de retard
4. **Disponibilité**: Un livre ne peut être emprunté que s'il est disponible
5. **Statuts**: BORROWED (emprunté), OVERDUE (en retard), RETURNED (retourné)
6. **Validation**: Email unique, champs obligatoires
7. **Protection**: Impossible de supprimer un livre emprunté ou un utilisateur avec emprunts actifs

---

## Conclusion

### Résumé du Refactoring

Ce projet démontre une transformation complète d'un code "legacy" problématique en une application propre, maintenable et professionnelle.

**Améliorations principales:**

1. **Architecture claire:** Séparation en 4 couches distinctes
2. **SOLID respecté:** Chaque principe appliqué rigoureusement
3. **Code lisible:** Nommage explicite, méthodes courtes
4. **Extensible:** Facile d'ajouter de nouvelles fonctionnalités
5. **Testable:** Services isolés, dépendances injectées
6. **Robuste:** Gestion d'erreurs complète, validation stricte
7. **Fonctionnel:** Toutes les règles métier implémentées

**Bugs corrigés:**
- ✅ Limite de 3 livres maintenant dans la logique métier
- ✅ Emprunts stockés correctement avec entité Loan
- ✅ Gestion de disponibilité correcte
- ✅ Dates et pénalités calculées
- ✅ Type Doctrine mis à jour

**Nouvelles fonctionnalités:**
- ✅ Entité Loan complète
- ✅ Calcul automatique des pénalités
- ✅ Statuts d'emprunt (BORROWED, OVERDUE, RETURNED)
- ✅ Recherche avancée multi-critères
- ✅ Statistiques utilisateur
- ✅ Email unique pour les utilisateurs
- ✅ API RESTful complète

### Leçons Apprises

1. **Importance de l'architecture:** Une bonne architecture facilite les évolutions
2. **SOLID n'est pas optionnel:** Ces principes évitent la dette technique
3. **Nommage crucial:** Un bon nom vaut mieux qu'un commentaire
4. **Tests indispensables:** Valider chaque fonctionnalité
5. **Refactoring progressif:** Étape par étape, pas tout d'un coup

### Perspectives d'Amélioration

Pour aller plus loin:
- ✅ **Tests unitaires PHPUnit** (25 tests, 91 assertions - FAIT!)
- Implémenter une authentification JWT
- Ajouter une API de recherche full-text avec Elasticsearch
- Créer un système de réservation de livres
- Ajouter des notifications par email pour les retards
- Implémenter un système de recommandations basé sur l'historique
- Ajouter des tests d'intégration et fonctionnels
- Implémenter un système de notation des livres
- Créer une interface d'administration web

---

**Projet réalisé dans le cadre d'un exercice de Clean Code et SOLID**
**Date:** Décembre 2025
**Technologie:** Symfony 6.3 + Doctrine ORM + SQLite
