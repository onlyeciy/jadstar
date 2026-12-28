# Coding Standard (PHP, custom MVC, no framework)

## Stack
- PHP 8.2.37. Set `"php": "~8.2.0"` in composer.json.
- Composer with PSR-4 (`App\` => `app/`). Database access through PDO.
- Do not use any framework.

## Precedence
Task requirements > this file > existing code patterns > PER Coding Style.
If a task conflicts with a Security rule, stop and ask.

## Request flow
public/index.php -> Router -> Middleware -> Controller -> Service (if needed) -> Repository -> View

- `public/` is the only web-accessible directory.
- Routes are declared in `routes/`. Never map a URL directly to a class or file name.
- Controller: read input, validate, authorize, call, respond. No SQL, no business rules.
- Service: only for business rules or multi-step workflows. No pass-through services.
- Repository: the only place with SQL. No HTTP or HTML.
- View: display only. No queries, no business rules.
- Domain logic must not read `$_GET`, `$_POST`, `$_SESSION` or call PDO.
- Superglobals are read only in the request and session classes.
- Dependencies are passed through constructors. No global variables or service locators.

## Code
- `declare(strict_types=1);` in every PHP class file.
- Type all parameters, returns, properties and class constants.
- One class per file. PascalCase classes, camelCase methods and variables, UPPER_SNAKE_CASE constants.
- snake_case for tables and columns.
- Comments explain why, not what.

## Security
- SQL values: prepared statements only. Set `PDO::ATTR_EMULATE_PREPARES` to false where the driver supports it, and `ERRMODE_EXCEPTION`.
- Dynamic table names, column names and sort direction: allowlist.
- Escape all view output through one helper: `htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. JavaScript and URL contexts need their own encoding.
- CSRF token on every state-changing request, compared with `hash_equals()`.
- State changes never use GET.
- Passwords: `password_hash()` and `password_verify()`.
- Sessions: HttpOnly, Secure and SameSite set explicitly, strict mode on, `session_regenerate_id(true)` after login.
- Authorize on the server, per record, not only per page.
- Assign input fields explicitly. Never insert or update from a raw request array.
- Uploads: check size and detected type, generate the file name, store outside `public/`.
- Secrets come from environment configuration and are never committed.
- Production: `display_errors` off.

## Errors and data
- One global handler logs uncaught exceptions and returns a safe response.
- Catch an exception only to handle it or to add context. Do not log and rethrow.
- Never use `@`. Use `die`/`exit` only in the front controller or response class.
- Writes that must succeed together use a transaction.
- Schema changes go in a new migration file.

## Must not
- Delete, skip or weaken tests to make them pass.
- Add PHPStan ignores or a baseline.
- Add dependencies or edit applied migrations without approval.
- Change code unrelated to the task.

## Ask first
- Requirements are missing or conflict.
- A schema, route or public interface must change in a breaking way.
- A destructive data operation is needed.

## Done means
All of these exit 0:
- `vendor/bin/php-cs-fixer check` (ruleset `@PER-CS`)
- `vendor/bin/phpstan analyse` (level 10)
- `vendor/bin/phpunit`
- `composer audit`

Every behavior change has a test. Report any command that could not be run. Never claim it passed.