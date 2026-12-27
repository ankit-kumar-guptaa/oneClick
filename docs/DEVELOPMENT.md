# Development & deployment

## ⚠ Do these now — the site is live and these are real

### 1. Rotate two passwords
The password `Raja@123321@` was hardcoded in `includes/database.php`, `includes/mailer.php`
and `includes/process-partner.php`, and is in git history. It is used for **both** the
MySQL database **and** the `no-reply@oneclickinsurer.com` mailbox. Anyone with repo access
has had both.

Git history still contains it, so removing it from the files is not the fix — **rotation is**:
- Hostinger → Databases → change the password for `u511651506_oneclick`
- Hostinger → Emails → change the password for `no-reply@oneclickinsurer.com`
- Then update `DB_PASS` and `MAIL_PASSWORD` in `.env` (local) and on the server

### 2. Rotate the reCAPTCHA secret
`RECAPTCHA_SECRET_KEY` was also committed. Regenerate the key pair in the Google reCAPTCHA
admin console and update `.env`. The site key is public by design; only the secret matters.

### 3. Upload `.env` before the next deploy
`includes/database.php`, `includes/mailer.php` and `includes/recaptcha_config.php` now read
their credentials from `.env`. **If you deploy the code without uploading `.env`, the site
will fail to boot** with `Missing required configuration: …`. That failure is deliberate —
a silent fallback is how a dev password ends up talking to a production database — but it
means `.env` is now a required deployment artifact.

On the server, `.env` must sit in the project root alongside `index.php`, with permissions
`600` if the host allows it. It is served as `403` by `.htaccess`, but a file outside the
web root is better where the host permits one.

---

## Local setup

```bash
cp .env.example .env
php -r 'echo "CRYPTO_KEY=\"", base64_encode(random_bytes(32)), "\"", PHP_EOL;'   # paste into .env
```

Fill in `DB_*`, `MAIL_*` and `RECAPTCHA_*`. Leave `INDUSIND_MODE=mock` — the whole buy
journey runs offline against the kit's own recorded payloads, so no insurer credentials are
needed until UAT.

Note: `.env` uses `;` for comments, not `#`. PHP's ini parser only recognises `;`.

### Database
```bash
mysql -h HOST -u USER -p DB < db/migrations/001_transaction_core.sql
```
Migrations are plain numbered `.sql` files, applied in order. No migration framework: five
tables do not justify one, and `CREATE TABLE IF NOT EXISTS` makes re-running safe.

### Insurer mock fixtures
Not committed — they are IndusInd's confidential kit. Rebuild them from the kit zip:

```bash
mkdir -p storage/mock/pa2957
unzip -joq "Indusind_API_kit_product/APIM_PA Flexi_2957_NB (2) (1) (1).zip" \
      "APIM_PA Flexi_2957_NB/Logs/*" -d storage/mock/pa2957
cd storage/mock/pa2957
mv "Premium Calculation IP.txt" premium-request.json
mv "Premium Calculation OP.txt" premium-response.json
mv "Proposal Creation IP.txt"   proposal-request.json
mv "Proposal Creation OP.txt"   proposal-response.json
```

### Checks
```bash
php tools/test-envelope.php     # Envelope against IndusInd's real payloads
```

---

## How the code is laid out

New code lives in `app/` under the `OneClick\` namespace, autoloaded by `app/bootstrap.php`
(a 12-line `spl_autoload_register` — no composer dump, no build step). Anything new starts
with:

```php
require_once __DIR__ . '/../app/bootstrap.php';
```

The existing marketing site and admin panel are untouched apart from having their
credentials moved to `.env`. They do not depend on `app/`, and `app/` does not depend on
them. See [ARCHITECTURE.md](ARCHITECTURE.md) for the layer rules and
[../DESIGN.md](../DESIGN.md) for the visual system.

### What is deliberately not served over HTTP
`.htaccess` returns 403 for `app/`, `storage/`, `db/`, `docs/`, `vendor/`,
`Indusind_API_kit_product/`, `.env`, `composer.json|lock`, `backupcode.html` and the
`test_error.php` / `simple_test.php` / `debug_error.php` debug endpoints. `app/`, `storage/`
and `db/` also carry their own deny files in case `AllowOverride` differs on the host.

### Known issues not yet addressed
- `includes/process-partner.php` duplicates the SMTP sending logic from
  `includes/mailer.php` instead of calling `send_mail()`. Left alone for now: merging them
  changes recipients and reply-to behaviour on a live lead form, which deserves its own
  change rather than riding along with a security fix.
- `routes/web.php` auto-routes every `.php` file it can find by walking the directory tree.
  It is `require`d nowhere — every call site is commented out — so it is dead code rather
  than a live hole. Delete it, or replace it with an explicit route map, when the new
  journey needs routing.
- `includes/config.php` defines `sanitize_input()`, which escapes on **input**. That
  double-escapes and corrupts stored text. New code escapes at render time instead and does
  not call it.
