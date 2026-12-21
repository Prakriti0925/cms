# Commercial & Legal Pack (Launch Checklist)

## 1. CMS Core License & Dependency Audit
- **CMS Core**: Open-source MIT license (free self-hosted core).
- **Key Dependencies**: Laravel Framework (MIT), Filament (MIT), Livewire (MIT), Symfony components (MIT). Run `composer licenses` before every release to verify license compatibility.

## 2. Purchase Terms & Update Entitlement Policy
- **Ownership (`ownership_status`)**: Purchasing an extension grants a perpetual license to run installed versions on the licensed domain(s) up to `seat_limit`.
- **Update Entitlement (`update_entitlement`)**: Includes 12 months of new releases and security updates from purchase date. When `update_entitlement` expires, installed versions continue running without interruption; renewing unlocks new releases.
- **Offline Independence**: Public CMS sites never depend on live Marketplace availability; cached license checks honor a 21-day offline grace window.

## 3. Refund & Revocation Policy
- Refunds are processed through the Marketplace payment provider and recorded in `refunds`.
- Verified `refunded` or `revoked` licenses immediately block new release downloads and updates (`403`) and are logged in `audit_logs`.

## 4. Privacy Policy & Terms of Service
- **Telemetry / Data Minimization**: Only hashed license fingerprints (`license_key_fingerprint`), domain, and `instance_uuid` are exchanged during license verification. No CMS end-user PII is sent to the Marketplace.
- **Trusted Code Disclosure**: Administrators are explicitly informed that Ed25519 + SHA-256 signatures verify package origin and archive integrity, not runtime safety of PHP code.

## 5. Third-Party Developer Agreement (Deferred to Phase 6)
- Marketplace is first-party only in Phase 1–5. Third-party vendor onboarding, revenue share, and security review terms are deferred to Phase 6.
