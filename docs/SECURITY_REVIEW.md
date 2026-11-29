# Security review (static)

**Scope and method.** A read-through of the delivered code (all milestones) plus targeted searches for risky patterns:
unescaped output, raw SQL, dangerous functions, mass assignment, authorization on every route, upload handling,
payment verification, secrets and logging. The application was never executed by the author, so this is a code review,
**not a penetration test**. A professional test before significant traffic or money is recommended.

## Findings fixed in Milestone 6
| # | Severity | Finding | Fix |
|---|---|---|---|
| 1 | Medium | Notification links were accepted if they began with the site URL as a string, so `https://yoursite.com.evil.test` would pass | The host is now compared exactly; scheme restricted to http/https; credentials in the URL refused |
| 2 | Medium | The requirement detail page could be opened by URL without the plan feature that gates browsing requirements | Same plan check as the browse page |
| 3 | Low | No security response headers | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS (HTTPS production), Content-Security-Policy (report-only by default) |
| 4 | Low | Private pages (account, billing, admin, login) could be cached or indexed | `Cache-Control: no-store` and `X-Robots-Tag: noindex` on those paths |
| 5 | Low | Uploaded files could be listed or sniffed as another type on Apache | `Options -Indexes` and `nosniff` in the uploads `.htaccess` |
| 6 | Low | Public property and landing pages had no rate limit (scraping) | 120 requests a minute per client |
| 7 | Info | Admin area reachable from anywhere | Optional `ADMIN_IP_ALLOWLIST` makes `/admin` return 404 to other addresses |
| 8 | Info | N+1 queries for verification badges on cards | Poster loaded with the cards |

## Checked and found sound
- **Output escaping**: every `{!! !!}` is one of: Markdown rendered with HTML stripped and unsafe links refused, JSON-LD encoded
  with HEX flags, an XML declaration, or text escaped with `e()`. Everything else uses `{{ }}`.
- **SQL**: every raw fragment uses bindings or constants; search text is escaped for LIKE wildcards.
- **Mass assignment**: models are created from validated arrays only; admin content fields come from a whitelist registry.
- **Authorization**: listing, lead, enquiry, visit, requirement, billing, invoice, verification-document and notification routes
  check ownership or participation in the controller or service; admin routes all pass through the admin guard; billing, finance,
  catalogue, settings and redirects are super-admin only. Tests cover cross-user access.
- **Payments**: prices computed on the server; signature check plus a server-to-server fetch of amount, currency and order;
  idempotent fulfilment in one transaction; webhook authenticated by HMAC and exempt from CSRF only on that route; fake gateway refused in production.
- **Uploads**: images re-encoded with GD (strips metadata, defeats polyglots); random file names; documents stored outside the
  web root and served as attachments only to the applicant or admins; videos checked by extension and MIME type.
- **Sessions and brute force**: session regenerated on login; throttles on login, admin login, OTP send, OTP verify (5 tries per
  code), contact reveal, checkout and verification uploads; OTPs stored as HMACs.
- **Privacy by design**: phone numbers, full addresses and coordinates never appear in public HTML; contact reveal is server-side,
  metered and logged; reporters are never disclosed to posters; verification documents are deleted 90 days after a decision.

## Residual risks and recommendations
- **Admin two-factor authentication is not built.** Use long unique admin passwords, `ADMIN_IP_ALLOWLIST`, and consider adding TOTP.
- **CSP keeps `'unsafe-inline'`** for scripts and styles because pages use small inline scripts. Moving them to files would allow a stricter policy.
- **Dependencies**: run `composer audit` before each release and update Laravel's patch releases promptly.
- **Edge protection**: Cloudflare or a similar service in front of the site helps with floods, bots and scraping beyond the built-in limits.
- **Enumeration**: registration reveals that an email or mobile number is already registered (needed for a usable form).
  Login by OTP and password reset do not reveal it.
- **Manual verification** relies on reviewers' judgment; write a checklist and train them. Badge text never claims legal title checks.
- **Data protection**: you collect personal data and ID documents. Publish a privacy policy, limit who can open documents (staff downloads are in the audit log), and take legal advice on India's data-protection obligations.
- **Coupon limits** are checked at checkout and recorded at payment, so a coupon with a total limit can be slightly oversubscribed under heavy simultaneous use.
- **Not covered**: server hardening, DNS and email security, and anything outside this codebase.
