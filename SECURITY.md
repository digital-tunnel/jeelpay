# Security Policy

## Reporting a Vulnerability

Please do **not** open a public GitHub issue for security vulnerabilities.

Email `hey@digitaltunnel.net` with a description, reproduction steps, and
impact assessment. You'll get an acknowledgement within 72 hours.

## Scope

- Package code under `src/`
- Webhook signature verification (HMAC-SHA256)
- OAuth client credentials handling and token caching

## Out of scope

- JeelPay's hosted infrastructure — report those to JeelPay directly.
- Consumer application code that uses this package.
