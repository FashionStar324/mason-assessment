# Time Tracker

A Laravel + Vue time entry application.

## Requirements

- PHP 8.2+
- Composer
- Node.js 18+
- npm

## Setup

```bash
# 1. Install PHP dependencies
composer install

# 2. Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# 3. Run migrations and seed the database (uses SQLite by default)
touch database/database.sqlite
php artisan migrate --seed

# 4. Install frontend dependencies and start Vite dev server
npm install
npm run dev

# 5. In a separate terminal, start the Laravel dev server
php artisan serve
```

The app will be available at **http://localhost:8000**.

> To use MySQL instead of SQLite, update `DB_CONNECTION` and the `DB_*` values in `.env` before running migrations.

---

## API Endpoints

| Method | URI | Description |
|--------|-----|-------------|
| `GET` | `/api/companies` | List all companies |
| `GET` | `/api/companies/{id}/employees` | Employees for a company |
| `GET` | `/api/companies/{id}/projects` | Projects for a company |
| `GET` | `/api/companies/{id}/tasks` | Tasks for a company |
| `GET` | `/api/employees/{id}/companies/{id}/projects` | Projects an employee is assigned to within a company |
| `GET` | `/api/time-entries?company_id=&page=&per_page=` | Paginated time entry history |
| `POST` | `/api/time-entries` | Create time entries (bulk array) |
| `PUT` | `/api/time-entries/{id}` | Update a time entry |
| `DELETE` | `/api/time-entries/{id}` | Delete a time entry |

### POST `/api/time-entries` payload

```json
{
  "entries": [
    {
      "company_id": 1,
      "employee_id": 2,
      "project_id": 3,
      "task_id": 4,
      "date": "2026-04-30",
      "hours": 4.5
    }
  ]
}
```

Validation errors are returned as `errors["entries.{index}.{field}"]` so the frontend can highlight exact rows and fields.

---

## Design Decisions

### Data Model
- `employees` is a standalone table (not tied to a company) because an employee can belong to multiple companies. The `company_employee` pivot handles that relationship.
- `tasks` are company-specific but not project-specific, as per the spec.
- `employee_project` pivot tracks which employees are assigned to which projects.

### Business Rule: One Project per Employee per Date
Enforced at the backend in `BulkStoreTimeEntryRequest`:
1. Checks the database for any existing entry where the same employee has a *different* project on the same date.
2. Also checks within the submitted batch itself (two rows in one request cannot assign the same employee to different projects on the same date).
3. This validation cannot be bypassed by the frontend.

### Performance & Caching
- Reference data (companies, employees per company, projects per company, tasks per company, employee+company project lists) is cached in Laravel's file cache with a 1-hour TTL. These lists are written once and read many times.
- Cache keys are namespaced by IDs so different companies do not share cache entries.
- The history endpoint supports pagination (`per_page` capped at 200) and eager-loads all four relationships in a single query set to avoid N+1.
- Composite indexes on `time_entries` cover the two most common query patterns: `(employee_id, date, project_id)` for the business-rule check and `(company_id, date)` for history filtering.
- If the reference data (employees, projects, tasks) changes at runtime, run `php artisan cache:clear` to invalidate the cache. In a production setup this would be done in the relevant model observers.

### Cascade Deletes
All foreign keys on `time_entries` use `cascadeOnDelete` so removing a company, employee, project, or task cleans up its entries.

---

## Testing

A comprehensive test suite was added beyond the project requirements, covering the backend, frontend, and end-to-end behavior.

### Backend (PHPUnit)

Feature tests for all API controllers and business rules.

```bash
php artisan test
```

Covers:
- All reference data endpoints (`CompanyController`, `EmployeeController`, `ProjectController`, `TaskController`)
- Time entry index with pagination, sorting, and company filtering
- Bulk create validation (required fields, value ranges, relationship integrity, one-project-per-day business rule)
- Update validation (same rules, excluding the current entry from conflict checks)
- Delete (success and 404 handling)

### Frontend Unit Tests (Vitest)

```bash
npm run test
```

Covers:
- `CompanySelector` — props and v-model binding
- `EntryRow` — field rendering, error states, disabled states
- `useEntryRows` composable — state management, cascading field resets, row operations, bulk submission, error handling
- `referenceData` Pinia store — caching logic, data fetching, getters

### End-to-End Tests (Playwright)

```bash
npx playwright test
```

Covers:
- New Entries tab: initial state, field disabling, company locking/unlocking, multi-row workflows, submission feedback
- History tab: table rendering, pagination, sorting
