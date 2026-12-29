# CLASSROOM — Vercel + Supabase migration guide

## Important status

The current application is PHP 8.1+ with PDO MySQL/MariaDB. It has MySQL-specific SQL and stores evidence/profile pictures on local disk. A PDO DSN change alone will NOT make the application PostgreSQL-compatible.

This foundation adds:
- FrankenPHP Docker runtime for Vercel with `pdo_pgsql`, `pdo_mysql`, `fileinfo`, `mbstring`, and OPcache.
- Caddy configuration using Vercel's `$PORT`.
- A Docker ignore file excluding SQL dumps, private uploads, `.env`, `.git`.
- PDO database driver selection: local MariaDB default; PostgreSQL via `DB_CONNECTION=pgsql`.
- PostgreSQL schema baseline matching the checked MariaDB schema.

It is not a completed production migration. Do not cut over production until all compatibility, storage, session, and data reconciliation checks are complete.

## Safe rollout

1. Keep the current Termux/MariaDB app working.
2. Work in a deployment branch; do not overwrite `main`.
3. Create a fresh Supabase project for testing.
4. Apply `database/postgres_schema.sql` only to an empty project.
5. Migrate the MariaDB data separately with pgloader or Supabase's migration guide.
6. Convert and test all SQL statements before deployment.
7. Deploy only to a Vercel Preview first.

## Supabase

In Supabase, open Project Settings / Connect and copy the database host, port, database name and username exactly as displayed. Use TLS (`DB_SSLMODE=require`). For Vercel containers, test the documented Supabase pooler option appropriate to your project's networking and connection model. Never guess the host/port.

Create buckets:
- `profile-photos`: public only if class photos are intentionally public. Otherwise private.
- `attendance-evidence`: private.

Private evidence must be fetched only after checking the user's role and ownership. Use short-lived signed URLs or authenticated Storage requests. Keep the service/secret key exclusively on the PHP server. Supabase secret keys bypass RLS; never expose them to browser JavaScript.

## Vercel environment variables

Set in Vercel Project Settings → Environment Variables, not in Git:

```env
DB_CONNECTION=pgsql
DB_HOST=<host from Supabase Connect>
DB_PORT=<port from Supabase Connect>
DB_NAME=postgres
DB_USER=<username from Supabase Connect>
DB_PASSWORD=<database password>
DB_SSLMODE=require
```

Do not commit credentials or share them in chat.

## MariaDB-to-PostgreSQL data migration

The SQL schema file is NOT a data converter. Use a fresh `mariadb-dump` file kept outside GitHub, then use pgloader or the Supabase migration notebook.

Review conversions:
- `AUTO_INCREMENT` → identity columns
- MySQL `ENUM` → `VARCHAR` + `CHECK`
- `TINYINT(1)` → `SMALLINT` with 0/1 checks or BOOLEAN after updating PHP boolean handling
- `UNSIGNED` → appropriate positive-range checks
- `ON DUPLICATE KEY UPDATE` → `ON CONFLICT ... DO UPDATE`
- `DATE_SUB` / `CURDATE` / `FIELD()` → PostgreSQL expressions
- `lastInsertId()` → `INSERT ... RETURNING id`

Import explicit IDs, then reset every identity sequence (not just `users`). Compare per-table row counts, ID ranges, foreign-key orphans, payment totals, and user password hash counts. Existing PHP password hashes should be copied byte-for-byte; never migrate plaintext passwords.

## Code compatibility checklist (must finish before production)

The following current code uses MySQL-specific features:
- `login.php`: `DATE_SUB(NOW(), INTERVAL 15 MINUTE)`
- `login.php`: `DATE_SUB(CURDATE(), INTERVAL 7 DAY)`
- `dashboard.php`: `CURDATE()`
- `cron/daily.php`: date arithmetic
- `attendance.php`: `ON DUPLICATE KEY UPDATE`
- `schedules.php`: `FIELD(day_name, ...)`
- `permissions.php`: `lastInsertId()`
- `transactions.php` and `permissions.php`: update timestamps and transaction handling must be checked.
- `includes/helpers.php`: file uploads are local filesystem uploads today.
- `media.php` and evidence streaming must be redesigned to use Supabase Storage.
- All role checks, user ownership constraints and validation must remain server-side.

PHP session storage on a single local filesystem is not safe to assume persistent across serverless container instances. Configure a shared session store (e.g. Redis) or implement a carefully reviewed stateless/session design. Do not assume Vercel instance disk persists between requests.

Scheduled jobs: `cron/daily.php` cannot be assumed to run continuously inside a Vercel web container. Configure an external scheduler or Supabase scheduled function and protect the endpoint/job with a secret.

## Vercel

Vercel's container deployment uses `Dockerfile.vercel` and an HTTP server listening on the platform port. Connect the GitHub repository, configure environment variables, select the Container runtime if prompted, and deploy a Preview first. Container runtime availability and limits may depend on the Vercel account and project.

## Acceptance tests

- All role logins and inactive accounts.
- Existing PHP password hashes verify.
- Login throttling and quote-containing inputs.
- Permission submit with evidence; reviewers can access only authorized evidence.
- Attendance upsert conflict handling.
- Funds, payment intent, verification and totals.
- Announcements, schedules, search and notifications.
- Storage upload/download after deployment.
- Scheduled reminder execution.
- No SQL dumps, storage files, `.env`, or credentials in the published image/repository.

## Official references

- Vercel Docker: https://vercel.com/kb/docker
- Supabase MySQL migration: https://supabase.com/kb/guides/migrate-from-mysql
- Supabase Storage access control: https://supabase.com/docs/guides/storage/security/access-control
- PHP PDO PostgreSQL: https://www.php.net/pdo_pgsql
