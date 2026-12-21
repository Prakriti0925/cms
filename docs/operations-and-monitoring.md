# Marketplace Operations, Monitoring & Key Rotation Runbook

## 1. Monitoring & Alerts
- **API Health**: Poll `GET /api/v1/health` every 60s; alert on non-200 or latency > 1s.
- **Payment & Webhook Alerts**: Alert on `payments.status = 'failed'`, webhook signature failures (`401`), or unhandled 5xx responses on `/webhooks/{provider}`.
- **License & Download Audits**: Review `download_audit_logs` (`status = 'denied'`) and `license_activations` seat-limit rejections weekly.
- **CMS Update Failures**: Monitor `audit_logs` (`action = 'extension.install_failed'`) and verify N-1 rollback recovery.
- **Backup Verification**: Schedule automated restore drills against `storage/app/backups` and `storage/app/exports` snapshots.

## 2. Ed25519 `kid` Key Rotation Runbook
1. Generate a new Ed25519 keypair offline (never commit private keys to git or `cms/.env`).
2. Assign a new key ID (e.g. `mkt-2027-01`) and ship its **public key** in CMS `PackageVerifier` trusted keys alongside the previous `kid` (`mkt-2026-01`).
3. Switch `MARKETPLACE_SIGNING_PRIVATE_KEY` and `--kid=mkt-2027-01` in the Marketplace release pipeline.
4. After all active releases are signed with the new `kid` and grace windows elapse, retire the old `kid` from `PackageVerifier`.

## 3. Separate-Origin Preview Deployment Checklist
- Serve `/preview/render` from a dedicated origin (e.g. `preview.<domain>`) separate from the Filament admin origin.
- Configure `CMS_PREVIEW_ORIGIN` and `CMS_ADMIN_ORIGIN` in production `.env`.
- Confirm reverse proxy does not inject `X-Frame-Options: DENY` or `Set-Cookie` on `/preview/render`.
