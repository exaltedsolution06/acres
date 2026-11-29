# Smoke test (about 45 minutes)

Run this on a fresh install after `migrate`, `db:seed`, `marketplace:create-admin` and `marketplace:prepare-uploads`.
For a local run use `SMS_DRIVER=log` (OTP codes appear in `storage/logs/laravel-*.log`), `PAYMENT_DRIVER=fake`,
`MAIL_MAILER=log`, `QUEUE_CONNECTION=sync`. Use `php artisan db:seed --class=DemoSeeder` for sample listings.
Use two browsers (or one normal and one private window).

Stop at the first failure and note the page, what you did and the message. Check `storage/logs` for the error.

## A. Accounts
1. `/register`: register with mobile + OTP as Owner. **Expect**: code in the log, account created, dashboard opens.
2. Log out. `/login` with OTP for the same number. **Expect**: logged in. Unknown number: same screen, no code.
3. Register a second account with email + password as Tenant and Buyer. **Expect**: dashboard; "Switch role" works.
4. Profile: add a photo and a city. **Expect**: photo shows; a PHP file as photo is refused.
5. `/forgot-password` for the email account. **Expect**: neutral message; reset link in the mail log works.

## B. Listing, moderation, search (SEO)
6. As Owner: My listings > Post a property. Save a draft, upload 3 photos. **Expect**: thumbnails; free plan stops at 5 photos.
7. Submit for approval. **Expect**: status Pending.
8. `/admin/login`: approve it. **Expect**: Published; owner gets an alert.
9. Logged out: `/search`, then `/buy-property-in-<city>`. **Expect**: the listing appears; filters, sorting and pagination work.
10. Open the listing page. **Expect**: no phone number or full address in the page source; breadcrumbs and structured data present.
11. `/sitemap.xml`. **Expect**: the listing and landing pages are listed.

## C. Engagement
12. As Tenant: open the listing, **Show interest**, then **Send enquiry**. **Expect**: counters increase; third interest of the day is refused on the free plan.
13. As Owner: Leads. **Expect**: the lead appears; status "Contacted" is refused on the free plan; "Closed" works.
14. As Owner: **View contact number** for the lead. **Expect**: the number shows once; repeating does not use another credit.
15. Tenant: request a site visit; Owner confirms it. **Expect**: both see the new status.
16. Tenant: save the property, save a search. **Expect**: they appear under Saved.
17. Tenant with a paid plan: post a requirement. **Expect**: matching listings listed; an owner with a plan sees it under Requirements and can respond.

## D. Money (fake gateway)
18. As Tenant: Pricing > buy a plan with a billing state. **Expect**: pay page, Simulate payment, plan active, invoice in Billing.
19. Invoice page. **Expect**: sequential number, CGST+SGST for your own state or IGST for another.
20. Apply a coupon created in Admin > Coupons. **Expect**: discount and GST recalculated.
21. Buy a credit pack. **Expect**: credits added. Promote the listing. **Expect**: "Featured" badge and first place in search.
22. Admin > Payments > refund one payment. **Expect**: plan removed, credit note issued.

## E. Trust and safety
23. As Owner: Verification, upload an ID. As Admin: approve. **Expect**: "Verified owner" badge on listings; the "Verified listings only" filter works; the badge text says what was checked.
24. As Tenant: report the listing. As Admin: Reports > take down. **Expect**: listing disappears; reporter notified; poster is not told who reported.

## F. Content
25. Admin: create a Page (footer link on), a blog post, an FAQ, a testimonial, a banner (home), and edit Site settings. **Expect**: each appears on the public site; the banner shows "Advertisement".
26. Rename the page URL. **Expect**: the old address redirects.

## G. Operations
27. `php artisan marketplace:doctor` and Admin > System status. **Expect**: no FAIL.
28. Open `/admin` from a second network if `ADMIN_IP_ALLOWLIST` is set. **Expect**: 404.
29. Run `php artisan test` locally. **Expect**: all green.
