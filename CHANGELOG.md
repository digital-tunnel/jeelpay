# Changelog

All notable changes to `digitaltunnel/jeelpay` are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.3] - 2026-08-17

### Fixed
- The OAuth `/oauth2/token` request is sent as `application/x-www-form-urlencoded`
  again. JeelPay's auth server runs Keycloak (JWT `iss: sso.jeel.co`), which
  reads client credentials only from a urlencoded body (RFC 6749) and answers
  `401 invalid_client` to multipart — so 1.0.2 broke authentication on every
  call. Measured live against `auth.jeel.co` on 2026-08-17 with valid
  production credentials: urlencoded → 200 + token, multipart → 401. JeelPay's
  integration docs still say multipart; the server disagrees. The regression
  test now asserts the urlencoded format. **Do not change the encoding again
  based on docs alone — verify with a live token request first.**

## [1.0.2] - 2026-08-16 — **Broken — do not use.**

### Fixed
- **Reverted the 1.0.1 change** — the OAuth `/oauth2/token` request is sent as
  `multipart/form-data` again. JeelPay's auth endpoint is non-standard and
  rejects `application/x-www-form-urlencoded`, so 1.0.1 broke authentication for
  every call. Added a regression test asserting the token request is multipart.
  Do not switch this back to `asForm()`.
- **This diagnosis was wrong** — JeelPay's live auth server accepts urlencoded
  and rejects multipart, so this release broke auth in production. Fixed
  (with live-measured evidence) in 1.0.3.

## [1.0.1] - 2026-07-08

### Fixed
- The OAuth `/oauth2/token` request is now sent as `application/x-www-form-urlencoded`
  (per the JeelPay API contract) instead of `multipart/form-data`.
- **Broken — do not use.** This change is wrong: JeelPay requires
  `multipart/form-data`. Fixed in 1.0.2.

## [1.0.0] - 2026-05-29

Initial public release. A typed, fully tested Laravel SDK for JeelPay
(Study Now Pay Later), verified against the official docs at https://docs.jeel.co/.

### Added
- OAuth 2.1 client-credentials auth with mandatory token caching (configurable cache store)
  and per-request memoisation.
- Fluent **Items** and **Schooling** checkout builders with Saudi-specific validation
  (mobile, national id, HTTPS URLs) and auto-generated idempotency keys.
- Checkout status lookup (`PENDING` / `SUCCEEDED` / `REJECTED` / `EXPIRED`).
- Refunds (plan withdrawals) matching `POST /v1/refund`:
  `submit(installmentRequestId, amount, reason, referenceId?)` and `find()`.
- Auto-registered, CSRF-exempt webhook endpoint with HMAC-SHA256 signature verification
  and fingerprint-based idempotent de-duplication.
- Typed events: `CheckoutPending`, `CheckoutSucceeded`, `CheckoutRejected`,
  `CheckoutExpired`, `WebhookReceived`.
- Readonly result DTOs (`CheckoutResult`, `CheckoutStatusResult`, `RefundResult`,
  `WebhookPayload`) and `CheckoutStatus` / `RefundStatus` enums.
- Optional persistence: `jeelpay_checkouts`, `jeelpay_refunds`, `jeelpay_webhook_events`
  tables/models, each independently toggleable, with explicit `$fillable` allow-lists.
- `JeelPayFake` test helper: stubbed auth, checkout, refund and validation responses,
  plus a signed-webhook builder and HTTP assertions.
- Tooling: Laravel Pint (`pint.json`), Larastan (`phpstan.neon`, level 6) and
  `composer test|lint|lint:test|analyse|check` scripts. 60 Pest tests passing.

[1.0.0]: https://github.com/digital-tunnel/jeelpay/releases/tag/v1.0.0
