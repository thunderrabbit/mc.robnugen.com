# CLAUDE.md

Guidance for Claude Code working in this repo.

## What this is
A **Minecraft coordinate 3D visualizer** (live at `mc.robnugen.com`), built on a
minimalist custom PHP framework for DreamHost. Users paste Minecraft coords and
see them in an interactive 3D space with paths, chunk claims, and minecart-track
curves.

- **Frontend heart**: `templates/index.tpl.php` (~1600 lines) — the 3D visualizer,
  coord parser, and renderer. Most visualizer work happens here.
- **Coord/curve APIs**: `wwwroot/api/*.php` (load/save/list coords & curves).
- **Curve generation**: Python scripts at repo root (`coaster_coordination*.py`,
  `find_duplicate_curves*.py`, `calculate_anchors.py`, …) read/write `curves/`,
  `curves_north/`, `curves_deleted/`.

## Spec / status docs — read before re-deriving a feature
- `GET_CHUNKY.md` — chunk-claim visualization (impl status + index.tpl.php line refs)
- `WELCOME_ANON.md` — `/sample/` anonymous-viewer flow
- `KEEP_COORDS.md` — preserve textarea coords across login/register
- `GET_STARTED.md` — auto-load demo data for new users
- `README.md` — user-facing overview

## Git guardrail
Claude cannot commit/merge/push on `master` — a git wrapper blocks it (exit 77,
logged to `~/.claude/git-wrapper.log`). Work on a feature branch; Rob integrates.

## Live-site login
Test/agent login creds for `https://mc.robnugen.com/` are in `.SECRET_LOGIN_FOR_LLM`
(gitignored). Use them to log in and exercise the saved-coords/admin flows.

## Framework facts (not obvious from the tree)
- **Config**: copy `site_config.sample.php` to `site_config.php` in the
  project root (gitignored, chmod 600): an array of only this server's
  values. `Config\Loader::load($root)` turns it into a read-only
  `Config\Settings`, which holds every default and refuses an unknown key,
  a wrong type, an empty credential or a bad cookie name (503, and the
  error log names the key, never its value). `app_path` is not a key: the
  loader passes the project root. A server with only the old
  `classes/Config.php` (global class `Config`) still works through the
  loader's fallback until it is converted; mg's
  `tools/site-standards/convert-site-config.sh` moves it over. A new
  setting goes into `Settings` (property, `KEYS`, `fromArray()`), never
  read as `$config->x ?? default`.
- **Autoloader**: `\Mlaphp\Autoloader` maps namespace separators to dirs under
  `classes/` (`Auth\`, `Database\`, `Mlaphp\`). No composer/npm.
- **Bootstrap**: every PHP file (not templates or prepend itself) includes
  `prepend.php` via:
  ```php
  preg_match('#^(/home/[^/]+/[^/]+)#', __DIR__, $matches);
  include_once $matches[1] . '/prepend.php';
  ```
  `prepend.php` registers the autoloader, sends errors to the log
  (`Security\ErrorOutput::hide()`), runs DB checks, and redirects to
  `/login/register.php` when no users exist.
- **Security headers**: `Security\Headers::send()` sends `X-Content-Type-Options`,
  `Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'`,
  `X-Frame-Options`, `Referrer-Policy: same-origin` and
  `Strict-Transport-Security: max-age=31536000` (no `includeSubDomains`; no
  `script-src`, since templates carry inline scripts). `prepend.php` calls it
  before any output; `login/register.php` and `api/*.php` run without
  `prepend.php` and call it themselves. A new entry point that skips
  `prepend.php` must do the same.
- **Templates**: `classes/Template.php` nests layouts via `grabTheGoods()`; files
  use `.tpl.php`.
- **Auth**: cookie/session login stored in DB; `Auth\IsLoggedIn`, IP via `Auth\IPBin`.
- **Session**: start one with `\Auth\Session::start()`, never a bare
  `session_start()`. The cookie is `__Host-session`, so a sibling subdomain
  cannot plant a session id and learn the CSRF token. Callers: `prepend.php`
  and `Auth\IsLoggedIn::logout()`. Over plain HTTP there is no session.
- **Login throttle**: `Auth\LoginThrottle::admit()` records each password
  login as a failure *before* the password is checked (5 per username, 20 per
  IP, 15-minute window, table `login_attempts`); a correct password clears
  the username's rows. A missing table means no throttle.
  An unknown username still runs `password_verify()` against a fixed
  stand-in hash (`PasswordHash::absentUserHash()`), so it takes as long to
  refuse as a wrong password.
- **New passwords** go through `Auth\PasswordPolicy::problems()` at
  registration and on a password change (empty list = acceptable); login
  never asks, so older passwords keep working. NIST SP 800-63B-4 rules: at
  least 15 code points and **no composition rules**. Not done: the
  breached-password list.
- **Hashing** goes through `Auth\PasswordHash` only (`make()`,
  `needsRehash()`, `absentUserHash()`): argon2id where the served PHP lists
  it, bcrypt otherwise. Under argon2id the policy's cap is 1024 characters;
  under the bcrypt fallback it refuses anything over 72 bytes, which bcrypt
  would cut. Login replaces an old (bcrypt or lower-cost) hash. `/admin/`
  says which algorithm this PHP has (`Auth\Argon2id`); the shell's `php`
  is a different build.
- **Login cookie**: named `__Host-<cookie_name>` (`cookie_name` from
  `site_config.php` behind the prefix), host-only with no Domain, Secure, HttpOnly, SameSite=Strict. Its
  name and options come from `Auth\CookieOptions`; set, kill and lookup in
  `Auth\IsLoggedIn` all go through it.
- **PHP floor**: `Version\Php::requireFloor()` runs first in `prepend.php`
  and in each entry point that skips it (`login/register.php`,
  `api/delete-curve.php`, `list-curves.php`, `load-curve.php`). Below PHP 8.6
  it logs the running version and answers 503. A new entry point that skips
  `prepend.php` must call it too. Use no 8.6-only syntax: `composer.json`,
  `phpstan.neon` and the commit hook stay on the PHP the gates run on (8.5),
  and may trail the runtime floor while no runner image exists for 8.6.

## Migrations
- `db_schemas/NN_name/create_*.sql`; applied set tracked in `applied_DB_versions`.
- Only prefixes `00` and `01` auto-apply. **`02_mc_coords` and later must be applied
  manually** at `/admin/migrate_tables.php`. Rollbacks are manual via PHPMyAdmin.

## Checks (phpcs, PHPStan, Unit suite)
- Dev-only composer tooling; nothing in `vendor/` deploys. Lemur 13 has no
  composer, so install with:
  `docker run --rm -e COMPOSER_HOME=/tmp/composer -v "$PWD":/app -w /app composer:2 composer install --no-interaction`
- `.githooks/pre-commit` runs phpcs + PHPStan on the staged tree in
  `standards-codeception-runner:php8.5`. Enable once per clone:
  `git config core.hooksPath .githooks`.
- Unit suite: `~/work/rob/standards-mcp/run-unit.sh "$PWD"` (tests in
  `Tests/Unit/`, bootstrap skips `prepend.php`). PHPStan is at level 10, no
  baseline; phpcs excludes are listed in `phpcs.xml`.

## Debugging & deploy
- `\PrintRob\Debug::printRob($var)` for formatted dumps. No URL parameter turns
  debugging on.
- **Errors go to the error log**, not the screen: `Security\ErrorOutput`
  logs an uncaught exception as one line and shows a plain 500; setup
  problems log and show a 503. To see them on screen, set
  `'display_errors' => true` in that server's own `site_config.php` (only
  where strangers can't reach it).
- `scp_files_to_dh.sh` (gitignored, create locally) watches files and SCPs to
  `barefoot_rob@drc:/home/username/domain.com/`.
