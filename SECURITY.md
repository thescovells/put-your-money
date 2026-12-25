# Security Policy

## Supported Versions

Only the latest release on the `main` branch of **Put Your Money** (`thescovells/put-your-money`) receives security updates.

## Security Architecture

- **Authentication:** Single-use, 15-minute expiring magic-link tokens (`thread_auth_tokens`) with session ID regeneration on login.
- **Session Isolation:** Dedicated `put_your_money_session` cookie scoped strictly to `/put-your-money/` with `Secure`, `HttpOnly`, and `SameSite=Lax`.
- **Multi-Tenant Isolation:** Every organization-scoped query enforces `org_id` membership validation against `thread_org_members`, and admin access requires `thread_org_members.role = 'admin'` for the active organization.
- **CSRF Protection:** Per-session cryptographically random CSRF tokens enforced on all state-changing POST requests and AJAX endpoints.
- **SQL & XSS Hardening:** 100% prepared statements (`mysqli::prepare`) for all database queries and `htmlspecialchars` output escaping.
- **Server Hardening:** `.htaccess` disables directory listings, blocks `.git`/`.env`/`.vscode`, blocks direct HTTP access to `config*.php`, `db.php`, `*.sql`, `*.sqlite*`, `*.md`, and `*.log`, and sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `Referrer-Policy: strict-origin-when-cross-origin`.

## Reporting a Vulnerability

Please do **not** open a public GitHub issue for security vulnerabilities. Instead, report issues privately to the maintainers via [scovell.xyz/help.php?app=put-your-money](https://scovell.xyz/help.php?app=put-your-money). We will acknowledge receipt within 72 hours and coordinate remediation before public disclosure.
