# medFinder – Backend API

A Laravel REST API for a pharmacy medicine catalogue and stock inquiry system.

## 1. Project Overview

**medFinder** helps customers search for medicines and send stock availability inquiries to pharmacies.

Pharmacy staff can review inquiries and respond with one of the following statuses:

- Confirmed Available
- Out of Stock
- Unable to Confirm

The system records pharmacy responses with timestamps so customers can understand when availability was last confirmed.

### Main Objectives

- Search for medicines by name and category.
- Browse pharmacy medicine catalogues.
- Submit stock availability inquiries.
- Allow pharmacy staff to manage inquiries and respond.
- Track inquiry statuses and response timestamps.
- Display stock freshness information.

### MVP Scope

The first version focuses on:

1. Authentication and authorization.
2. User and role management.
3. Pharmacy management.
4. Medicine and category management.
5. Pharmacy stock catalogue.
6. Stock inquiry management.
7. Pharmacy inquiry responses.

**Out of Scope for the MVP:**

- Online payments.
- Medicine ordering and delivery.
- Price comparison.
- Prescription processing.
- Medical advice.
- Automatic or guaranteed live stock availability.

---

## 2. Technologies

| Technology       | Purpose                      |
| ---------------- | ---------------------------- |
| PHP              | Backend programming language |
| Laravel 12.73.0  | Backend framework            |
| MySQL            | Database                     |
| Laravel Sanctum  | API authentication           |
| Composer         | PHP dependency management    |
| Git              | Version control              |
| GitHub           | Code collaboration           |
| Jira             | Task and Sprint management   |
| Apidog / Postman | API testing                  |

---

## 3. Requirements

Before running the project, install:

- PHP 8.2 or higher (PHP 8.3 recommended).
- Composer.
- MySQL.
- Git.
- Visual Studio Code (recommended).
- Node.js and npm only if frontend assets or additional tooling are needed.

Check your installed versions:

```bash
php --version
composer --version
git --version
```

Check that MySQL is running before continuing.

---

## 4. Clone the Repository

Open your terminal and clone the project:

```bash
git clone YOUR_GITHUB_REPOSITORY_URL : https://github.com/Alimahmoud333/techtalks-medfinder.git
```

Enter the project directory:

```bash
cd medfinder
```

Replace `YOUR_GITHUB_REPOSITORY_URL` with the actual GitHub repository URL.

---

## 5. Install Dependencies

Install PHP dependencies:

```bash
composer install
```

Do not upload or commit the `vendor` directory. Composer will generate it locally.

---

## 6. Environment Configuration

Create your local environment file.

### Windows PowerShell

```powershell
Copy-Item .env.example .env
```

### Git Bash / Linux / macOS

```bash
cp .env.example .env
```

Generate your application key:

```bash
php artisan key:generate
```

### Configure MySQL

Open `.env` and configure your local database:

```env
APP_NAME=medFinder
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medfinder
DB_USERNAME=root
DB_PASSWORD=
```

Use your own local MySQL username and password.

### Create the Database

Open MySQL or phpMyAdmin and create a database named:

```sql
CREATE DATABASE medfinder;
```

Each developer should configure their own local `.env` file.

**Important:** Never upload `.env` to GitHub. It contains private credentials and application secrets.

---

## 7. Run Database Migrations

After configuring your database, run:

```bash
php artisan migrate
```

This creates the database tables from the migration files.

When the team adds new migrations, pull the latest changes and run:

```bash
php artisan migrate
```

Do not use `migrate:fresh` on shared or important databases because it drops existing tables.

---

## 8. Run the Application

Start the Laravel development server:

```bash
php artisan serve
```

The application will be available at:

```text
http://127.0.0.1:8000
```

### Test the API

Open:

```text
http://127.0.0.1:8000/api/health
```

Expected response:

```json
{
    "success": true,
    "message": "medFinder API is running successfully"
}
```

To list registered API routes:

```bash
php artisan route:list --path=api
```

---

## 9. Project Structure

Important Laravel directories:

```text
medfinder/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   └── Resources/
│   │
│   ├── Models/
│   └── Providers/
│
├── bootstrap/
├── config/
│
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
│
├── routes/
│   ├── api.php
│   └── web.php
│
├── tests/
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
└── README.md
```

### Folder Responsibilities

- `app/Models`: Eloquent models and relationships.
- `app/Http/Controllers`: API controllers.
- `app/Http/Requests`: Request validation.
- `app/Http/Resources`: Consistent API response formatting.
- `database/migrations`: Database table definitions.
- `database/seeders`: Initial or test data.
- `routes/api.php`: API endpoint definitions.
- `tests`: Automated tests.

---

## 10. Git Workflow

We use a branch-based workflow to prevent team members from overwriting each other's work.

### Main Branches

| Branch      | Purpose                                 |
| ----------- | --------------------------------------- |
| `main`      | Stable project version                  |
| `develop`   | Main integration branch for development |
| `feature/*` | New features                            |
| `fix/*`     | Bug fixes                               |

### Important Rules

1. Never work directly on `main`.
2. Never push directly to `develop` unless explicitly authorized.
3. Every task should have its own feature or fix branch.
4. Every completed task must be submitted through a Pull Request.
5. Pull Requests must be reviewed before merging.
6. Always pull the latest changes before starting work.

---

## 11. Working on a Jira Task

Every developer should work on tasks assigned to them in Jira.

Each task has a unique Issue Key, for example:

```text
MED-12
```

### Step 1: Update Your Local Develop Branch

```bash
git checkout develop
git pull origin develop
```

### Step 2: Create a Branch

Include the Jira Issue Key in the branch name.

Example:

```bash
git checkout -b feature/MED-12-medicine-crud
```

For bug fixes:

```bash
git checkout -b fix/MED-15-login-validation
```

### Step 3: Implement Your Task

Work only on the files related to your assigned task.

Follow the project's agreed architecture and coding conventions.

### Step 4: Check Your Changes

```bash
git status
```

Run relevant tests:

```bash
php artisan test
```

### Step 5: Commit Your Changes

Use a clear commit message containing the Jira Issue Key.

```bash
git add .
git commit -m "feat: MED-12 implement medicine CRUD"
```

### Step 6: Push Your Branch

```bash
git push -u origin feature/MED-12-medicine-crud
```

### Step 7: Create a Pull Request

Open the GitHub repository.

1. Click **Compare & pull request**.
2. Set the base branch to `develop`.
3. Select your feature branch as the compare branch.
4. Write a clear Pull Request description.
5. Link the related Jira issue.
6. Submit the Pull Request.

Example Pull Request description:

```text
## Summary
Implemented the Medicine CRUD functionality.

## Changes
- Created Medicine model.
- Added medicine migration.
- Implemented MedicineController.
- Added validation.
- Registered API routes.

## Testing
- Tested API endpoints.
- Verified database operations.

## Jira Task
MED-12
```

Wait for code review and approval before merging.

---

## 12. Keeping Your Branch Updated

Before starting a new task:

```bash
git checkout develop
git pull origin develop
```

If you are already working on a feature branch and need the latest develop changes:

```bash
git checkout feature/MED-12-medicine-crud
git merge develop
```

Resolve any conflicts carefully, test your changes, then push your branch again.

---

## 13. Jira Task Management

Jira is our official task management tool.

All developers must:

- Check their assigned tasks.
- Read task descriptions and acceptance criteria.
- Update task status when work begins.
- Add comments when they face blockers.
- Move tasks to Code Review when a Pull Request is ready.
- Move tasks to Done only after approval, merging, and required testing.

### Suggested Workflow

```text
TO DO
  |
  v
IN PROGRESS
  |
  v
CODE REVIEW
  |
  v
DONE
```

If a developer encounters a problem, they should communicate it through Jira comments and inform the team leader.

---

## 14. Team Collaboration Rules

To maintain a clean and organized codebase:

1. Follow the agreed Laravel architecture.
2. Use meaningful class, method, and variable names.
3. Keep controllers focused and avoid unnecessary business logic in controllers.
4. Use Form Requests for request validation where appropriate.
5. Use API Resources for consistent JSON responses.
6. Define Eloquent relationships correctly.
7. Test your endpoints before submitting Pull Requests.
8. Avoid modifying files outside your assigned task without coordination.
9. Communicate changes that affect other team members.
10. Do not commit unfinished or untested code.

### Files That Must Not Be Uploaded

Never commit:

```text
.env
/vendor/
/node_modules/
/storage/logs/*
```

The repository already includes `.gitignore` rules for generated and sensitive files. Do not remove those rules.

---

## 15. API Development Conventions

Our backend uses REST API conventions.

API routes are defined in:

```text
routes/api.php
```

We will organize the API under version `v1`:

```text
/api/v1/
```

Example endpoints (planned):

| Method | Endpoint                          | Purpose                |
| ------ | --------------------------------- | ---------------------- |
| POST   | `/api/v1/register`                | Register a user        |
| POST   | `/api/v1/login`                   | Authenticate a user    |
| GET    | `/api/v1/medicines`               | List medicines         |
| GET    | `/api/v1/categories`              | List categories        |
| GET    | `/api/v1/pharmacies`              | List pharmacies        |
| POST   | `/api/v1/inquiries`               | Submit a stock inquiry |
| GET    | `/api/v1/inquiries`               | List inquiries         |
| PATCH  | `/api/v1/inquiries/{id}/response` | Respond to an inquiry  |

These are planned endpoints, not necessarily implemented yet. Follow the approved API design before implementing them.

### Search medicines by name

The public medicines endpoint supports partial name matching:

```http
GET /api/medicines?name=para
```

### Filter medicines by category

The public medicines endpoint supports exact category matching:

```http
GET /api/medicines?category=Pain%20relief
```

Name search and category filtering can be combined. These filters use the same paginated response as `GET /api/medicines`; `per_page` can also be supplied to control page size.

### Update pharmacy medicine stock

An authenticated pharmacy owner can update stock for a medicine already in a pharmacy's inventory:

```http
PATCH /api/pharmacies/{pharmacy}/medicines/{medicine}/stock
Content-Type: application/json
```

```json
{
  "stock_quantity": 12
}
```

The owner must own the specified pharmacy. `stock_quantity` must be an integer from `0` to `4294967295`.

### Add an existing medicine to pharmacy inventory

An authenticated pharmacy owner can add a medicine already in the catalogue to their own pharmacy:

```http
POST /api/pharmacies/{pharmacy}/medicines
Content-Type: application/json
```

```json
{
  "medicine_id": 42,
  "stock_quantity": 12
}
```

The owner must own the pharmacy in the URL. The medicine must exist, and `stock_quantity` must be an integer from `0` to `4294967295`. An already-stocked medicine returns `409 Conflict` and does not change its current quantity. A successful response returns `201 Created` with the medicine, pharmacy, quantity, last-updated timestamp, and stock freshness status.

---

## 16. Useful Laravel Commands

| Command                                                       | Purpose                    |
| ------------------------------------------------------------- | -------------------------- |
| `php artisan serve`                                           | Start development server   |
| `php artisan route:list`                                      | List application routes    |
| `php artisan route:list --path=api`                           | List API routes            |
| `php artisan migrate`                                         | Run migrations             |
| `php artisan migrate:status`                                  | Check migration status     |
| `php artisan make:model Medicine -m`                          | Create model and migration |
| `php artisan make:controller Api/V1/MedicineController --api` | Create API controller      |
| `php artisan make:request StoreMedicineRequest`               | Create Form Request        |
| `php artisan make:resource MedicineResource`                  | Create API Resource        |
| `php artisan make:migration create_medicines_table`           | Create migration           |
| `php artisan test`                                            | Run tests                  |
| `php artisan optimize:clear`                                  | Clear application caches   |

---

## 17. Troubleshooting

### Database Connection Error

Check:

- MySQL is running.
- Database `medfinder` exists.
- Database credentials in `.env` are correct.

Then run:

```bash
php artisan config:clear
```

### Class or Dependency Not Found

Run:

```bash
composer install
composer dump-autoload
```

### API Route Not Found

Check:

```bash
php artisan route:list --path=api
```

Clear route cache if necessary:

```bash
php artisan route:clear
```

### Migration Error

Check your database configuration and migration files:

```bash
php artisan migrate:status
```

---

## 18. Development Workflow Summary

Every developer should follow this process:

```text
1. Clone the GitHub repository
          |
2. Install dependencies
          |
3. Configure local .env
          |
4. Create local MySQL database
          |
5. Run migrations
          |
6. Open assigned Jira task
          |
7. Pull latest develop branch
          |
8. Create feature branch
          |
9. Implement the task
          |
10. Test the code
          |
11. Commit and push changes
          |
12. Create Pull Request
          |
13. Code review
          |
14. Merge into develop
```

---

## 19. Important Team Principle

**One team, one repository, one shared development workflow.**

All developers must coordinate through Jira and GitHub.

Jira is the source of truth for task assignments and progress.

GitHub is the source of truth for project code, branches, commits, and Pull Requests.

The Team Leader coordinates development, reviews contributions, resolves blockers, and helps maintain the project's architecture and quality.

**Let's build medFinder together!**

---

## 20. Running Tests and Continuous Integration

### How the tests are configured

The test suite uses `phpunit.xml`, which already sets:

- `APP_ENV=testing`
- an **in-memory SQLite database** (`DB_DATABASE=:memory:`), so tests never touch your MySQL database
- the `array` cache and session drivers

Every database test uses `RefreshDatabase`, so each test starts from empty tables and does not depend on other tests. Tests create their own data with factories and do **not** depend on the demo seeders (only `DatabaseSeederTest` runs them).

### Run the tests locally

```bash
composer install
cp .env.example .env        # Windows PowerShell: copy .env.example .env
php artisan key:generate
php artisan test
```

| Goal                       | Command                                                     |
| -------------------------- | ----------------------------------------------------------- |
| Run all tests              | `php artisan test`                                          |
| Run only the Feature tests | `php artisan test --testsuite=Feature`                      |
| Run one test file          | `php artisan test --filter=CustomerJourneyTest`             |
| Run one specific test      | `php artisan test --filter=test_a_customer_can_register`    |
| Run one folder             | `php artisan test tests/Feature/Workflows`                  |

The end-to-end journeys are in `tests/Feature/Workflows`:
`CustomerJourneyTest`, `PharmacyOwnerJourneyTest`, and `AdminJourneyTest`.

### Stock freshness in tests

Stock records older than `STOCK_FRESHNESS_HOURS` (default `24`, see `config/stock.php`) are flagged `is_outdated`. Tests control time with `travelTo()`, `travel()` and `Carbon::setTestNow()` instead of the real clock, so they do not depend on when they are run.

### Understanding a failure

- The output names the failing test, the file and the line.
- `Expected status code 200 but received 403` means the request was authenticated as the wrong role, or an authorization rule rejected it.
- `Expected status code 201 but received 422` means validation failed. Run the test again with `->dump()` on the response to see the validation errors.
- If every test fails with a database error, run `php artisan config:clear` and try again.

### Demo data (local development only)

```bash
php artisan migrate --seed
```

The seeders are safe to run more than once (they use `updateOrCreate`). They create demo users whose password is `password`. **Use these accounts for local development only, never in production.**

| Role           | Email                          |
| -------------- | ------------------------------ |
| admin          | `admin@medfinder.test`         |
| customer       | `customer1@medfinder.test`     |
| pharmacy_owner | `beirut.owner@medfinder.test`  |

### Warning about `migrate:fresh`

`php artisan migrate:fresh` **drops every table in the database selected by your `.env` file and deletes all of its data.**

Do not run it against a database you want to keep. To try it safely, point it at a throwaway SQLite file:

```bash
# Git Bash / Linux / macOS
touch database/demo.sqlite
DB_CONNECTION=sqlite DB_DATABASE="$(pwd)/database/demo.sqlite" php artisan migrate:fresh --seed
```

```powershell
# Windows PowerShell
New-Item database/demo.sqlite -ItemType File -Force
$env:DB_CONNECTION="sqlite"; $env:DB_DATABASE="$PWD/database/demo.sqlite"
php artisan migrate:fresh --seed
Remove-Item Env:DB_CONNECTION, Env:DB_DATABASE
```

### Continuous Integration (GitHub Actions)

The workflow `.github/workflows/laravel.yml` runs on every push to any branch and on every Pull Request into `main` or `develop`. It installs dependencies, prepares the environment, checks the migrations and seeders on a temporary SQLite file, and runs `php artisan test`. It does not deploy anything.

To check the result after pushing:

1. Open the repository on GitHub and click the **Actions** tab.
2. Select the latest **Laravel CI** run for your branch.
3. A green check means every step passed. A red cross means a step failed: open it to read the log.
4. On a Pull Request, the same result appears in the **Checks** section at the bottom of the page.

The code-style step (Laravel Pint) is informational and does not fail the run.
