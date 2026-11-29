# Go-live checklist

Tick everything before sending real customers. Items marked (law) need a professional's advice for your situation.

## Legal and business
- [ ] Terms of use, Privacy policy and Refund/cancellation policy written and published as pages (Admin > Pages, "footer link" on). (law)
- [ ] The privacy policy mentions what is collected (phone, email, documents), why, the 90-day deletion of verification documents, and who to contact. (law)
- [ ] Company name, address, GSTIN and state set in `.env`; one real invoice checked by your accountant (CGST/SGST or IGST, wording, numbering).
- [ ] Razorpay account fully activated (KYC done), settlement bank account verified.
- [ ] SMS sender ID and OTP template approved (DLT); the OTP wording in the code matches the template.
- [ ] Review the sample plans, prices and limits in Admin > Packages, credit packs and promotion packages. They are illustrations.

## Server
- [ ] Domain points to the host; HTTPS certificate installed; http redirects to https (`.htaccess` does this).
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` correct with https, `SESSION_SECURE_COOKIE=true`.
- [ ] `php artisan marketplace:doctor` shows **no FAIL** and you understand every WARN.
- [ ] Cron entry running (System status shows the scheduler heartbeat), queue processing, `failed_jobs` empty.
- [ ] Email sends from your domain; SPF and DKIM pass; a test registration email lands in the inbox, not spam.
- [ ] A real OTP SMS arrives on an Indian number within seconds.
- [ ] Backups run nightly **and a restore was practised**; a copy is stored off the server.
- [ ] `.env`, `vendor`, `storage` are not reachable by URL (try `https://DOMAIN/.env` and expect 403/404).
- [ ] Optional: `ADMIN_IP_ALLOWLIST` set; admin password is long and unique; only the people who need admin access have it.

## Payments (use live keys)
- [ ] Webhook added in Razorpay with the four events; secret matches `.env`.
- [ ] One real low-value purchase end to end: payment, plan active, invoice number, email/notification received.
- [ ] Close the browser tab right after paying on a second test: the webhook still activates the plan.
- [ ] One refund end to end: plan removed, credit note issued, money returned.
- [ ] A coupon of 100% activates without the gateway.

## Content and search engines
- [ ] Catalogue checked: cities, localities, categories, amenities relevant to your launch area (Admin > Catalogue).
- [ ] Homepage text, footer, contact details and social links set (Admin > Site settings).
- [ ] FAQs written, a few blog posts published, About page published.
- [ ] `robots.txt` exists and points to `https://DOMAIN/sitemap.xml`; sitemap opens and lists pages.
- [ ] Google Search Console: add the site (verification token in Site settings), submit the sitemap.
- [ ] Switch `CSP_MODE` from `report-only` to `enforce` after browsing the whole site and the payment page with the browser console open and seeing no policy errors.

## Launch day
- [ ] Take a backup. Run the smoke test (docs/SMOKE_TEST.md) on the live site with a test account.
- [ ] Remove demo/test accounts and test listings. Make sure no `@demo.test` accounts exist.
- [ ] Watch System status, the log file and Admin > Payments through the day.

## First week
- [ ] Check the log folder size, failed jobs, and pending verifications and reports daily.
- [ ] Review the first real payments with your accountant; confirm GST on invoices.
- [ ] Look at search impressions in Search Console; fix pages flagged as errors.
