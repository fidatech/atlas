# Atlas

Sarafi accounting system: accounts, multi-currency double-entry ledger, exchange with profit and loss,
hawala in and out, expenses, statements. One Laravel application serves every client; each client has
its own database (stancl/tenancy). A central database holds clients, plans, subscriptions and imports.

Design and migration spec: see the "Sarafi system rebuild — design and migration spec" doc.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `bcmath`, `mbstring`, `intl`
- MySQL 8 or MariaDB 10.6+ (the ledger uses MySQL features)
- A database user that can create databases (one per client) — or create them in cPanel and set the name

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
# set DB_* (central database), CENTRAL_DOMAINS, TENANT_DB_PREFIX, LEGACY_STAGING_DB
php artisan migrate
```

## Importing a client from the old system

```bash
# Pre-check only: load the dump into the staging database and list counts and problems
php artisan atlas:import-legacy kochai /path/to/kochai.sql --precheck

# Import (creates the client if needed). Wipes the client database, imports, reconciles.
php artisan atlas:import-legacy kochai /path/to/kochai.sql --create="Kochai" --domain=kochai.example.com \
    --currency=18=KWD --rate=EUR=0.92 --report=storage/app/kochai-import.json
```

The import runs in one database transaction. After writing, it compares the old and new databases to the
exact figure and rolls everything back if anything differs:

| Check | Meaning |
| --- | --- |
| Account balances | Every account × currency, credit − debit, old vs new |
| Cash per currency | Old: active rows with `is_safe = 1`; new: the cash account |
| Statement lines and running balances | Every statement line in statement order, amount and running balance |
| Deleted rows | Count and total of deleted rows vs voided transactions |
| Every transaction balances | Debits = credits per transaction and currency |
| Balance cache | `account_balances` equals the sum of lines |
| Hawalas, exchanges | Count and total per direction / currency |
| Users | Same password hash, so old passwords work |

Tested against 7 client dumps (Kochai 110,721 ledger rows in 21 s): every check passes.

## Code map

| Path | What |
| --- | --- |
| `app/Services/Ledger/Ledger.php` | The only way money moves: balanced posting, void, restore, balance cache |
| `app/Services/Ledger/Statement.php` | Account statement with running balance |
| `app/Services/Tenancy/TenantSetup.php` | System accounts, grades, roles and permissions for a client database |
| `app/Services/LegacyImport/*` | SQL dump loader, pre-check, importer, reconciler |
| `database/migrations` | Central database |
| `database/migrations/tenant` | Client database |
| `tests/Fixtures/legacy-sample.sql` | Small old-system dump with every edge case found in client data |

## Tests

```bash
php artisan test   # needs MySQL/MariaDB configured in .env
```
