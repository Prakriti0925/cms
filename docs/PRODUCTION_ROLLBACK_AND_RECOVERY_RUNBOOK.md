# Production Rollback, Config-Cache Recovery & Ed25519 Key-Rotation Runbook

This runbook covers non-destructive recovery procedures for the isolated **Core CMS** (`cms/`, database `cms_core`) and **Marketplace** (`platform/marketplace/`, database `cms_marketplace`) applications.

---

## 1. Failed Migration Recovery

> **Rule:** Never run blind `php artisan migrate:rollback` on live production tables containing customer orders, licenses, or active editing leases. Always take a logical snapshot (`mysqldump --single-transaction`) before applying migrations.

### 1.1 Marketplace: `2026_01_01_000030_add_unique_order_product_to_licenses_table` (`licenses_order_product_unique`)

If the unique index migration fails due to pre-existing duplicate `(order_id, product_id)` rows:

1. **Inspect duplicates (read-only):**
   ```sql
   SELECT order_id, product_id, COUNT(*) AS cnt
   FROM licenses
   GROUP BY order_id, product_id
   HAVING COUNT(*) > 1;
   ```
2. **Quarantine or reconcile duplicates** (keep the earliest active `owned` license row, archive or merge duplicate rows after verifying `license_activations` references).
3. **Re-run forward migration:**
   ```bash
   php artisan migrate --force
   ```
4. **If rollback is unavoidable:** Restore the pre-deploy `cms_marketplace` snapshot taken before the release window rather than dropping columns or indexes destructively on live traffic.

### 1.2 Core CMS: `page_edit_lock_leases`

If a migration touching `page_edit_lock_leases` fails or leaves stale leases:

1. **Check active vs. expired leases (read-only):**
   ```sql
   SELECT COUNT(*) AS active_leases FROM page_edit_lock_leases WHERE expires_at > NOW();
   SELECT COUNT(*) AS expired_leases FROM page_edit_lock_leases WHERE expires_at <= NOW();
   ```
2. **Safe cleanup of expired leases only** (never truncate active editing sessions):
   ```sql
   DELETE FROM page_edit_lock_leases WHERE expires_at <= NOW();
   ```
3. **Restore snapshot** if schema state is partially applied, then re-run `php artisan migrate --force`.

---

## 2. Broken Config / Route / View Cache Hotfix

If a bad deploy poisons `bootstrap/cache/config.php` (or route/view caches) in either app:

### 2.1 Recovery Command Sequence

Run in `cms/` and/or `platform/marketplace/`:

```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

1. Restore known-good `.env` and `config/*.php` files.
2. Rebuild production caches:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

### 2.2 Immediate Post-Rebuild Verification

- **Core CMS (`cms/`):**
  ```bash
  php artisan tinker --execute="dump(config('cms.marketplace_url'));"
  ```
- **Marketplace (`platform/marketplace/`):**
  ```bash
  php artisan tinker --execute="dump(config('marketplace.allowed_return_hosts'));"
  ```
- Verify **0** runtime `env()` calls exist in `cms/app/` or `platform/marketplace/app/` so cached config is always honored.

---

## 3. Ed25519 Dual-Key Rotation & Webhook Secret Hotfix

### 3.1 Architecture Boundary
- `platform/marketplace/config/marketplace.php` exclusively holds `signing_private_key` and `webhook_secret`.
- `cms/` **never** stores private signing keys or webhook secrets; it verifies signed entitlement tokens and package manifests strictly using `ext-sodium` public keys keyed by `kid`.

### 3.2 Zero-Downtime Ed25519 Dual-Key Rotation
1. **Generate a new Ed25519 keypair** offline and assign a new `kid` (e.g., `mkt-2026-02`).
2. **Publish the new public key to `cms/`** alongside the existing active public key (`mkt-2026-01`) so both `kid` values verify cleanly. Already-installed `apex-agency-theme` and `pro-blocks-pack` extensions continue running uninterrupted.
3. **Switch `platform/marketplace/` signing** to the new `MARKETPLACE_SIGNING_PRIVATE_KEY` and `kid`, then rebuild `config:cache`.
4. **Grace window:** Keep the old public key trusted in `cms/` until all 7-day entitlement tokens signed under `mkt-2026-01` have refreshed.
5. **Retire old key:** Remove `mkt-2026-01` from the `cms/` public-key ring; unknown or revoked `kid` values are rejected immediately.

### 3.3 Webhook Secret Hotfix
- `WebhookController::handle()` reads `config('marketplace.webhook_secret')` and verifies `X-Webhook-Signature` via `hash_equals()` (empty secrets always fail closed with `401`).
- During rotation: update `MARKETPLACE_WEBHOOK_SECRET` in `platform/marketplace/.env`, run `php artisan config:clear && php artisan config:cache`, and update the payment provider's webhook endpoint secret in lockstep.
