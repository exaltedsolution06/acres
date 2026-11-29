# Milestone 5D – CMS: pages, blog, FAQs, testimonials, banners, site settings, redirects

Overlay on Milestones 1–5C:

```bash
unzip -o realestate-m5d.zip -d .
php artisan migrate
php artisan test
```
Overwrites (patched earlier files): `routes/web.php`, `HomeController.php`, `SitemapController.php`, `home.blade.php`,
`public/search.blade.php`, and both layouts (`layouts/app.blade.php`, `layouts/admin.blade.php`).

## Content (Admin > Content)
Pages, Blog, FAQs and Testimonials are open to staff and super admins. Banners, Site settings and Redirects are super-admin only.
All content types are described in `config/cms.php`, so adding a field is a one-line change.

- **Pages** (`/p/{slug}`): Terms, Privacy, About and so on. Markdown, optional search title and description, draft or published,
  optional footer link. Raw HTML in content is stripped and unsafe links (`javascript:`) are refused, so an editor cannot inject scripts.
- **Blog** (`/blog`, `/blog/{slug}`): cover image (resized, metadata removed), summary, SEO fields, scheduled publishing
  (a future date keeps the post hidden until then), BlogPosting structured data, related posts.
- **FAQs** (`/faq`): grouped by category with FAQPage structured data.
- **Testimonials**: shown on the homepage (name, role, city, rating, photo). Can be switched off in Site settings.
- **Banners**: placements Homepage top, Search results and landing pages, Category pages. Start and end dates, active switch,
  alt text, optional link (`https://` or a `/path` on this site only). Links go through `/go/banner/{id}` which counts clicks and
  carries `rel="sponsored"`, with an "Advertisement" label.
- **Site settings**: contact details, homepage headline and meta text, footer text, social links (https only), default
  meta description and share image, Google Search Console token and Google Analytics ID. The analytics ID and token are
  format-checked, so a pasted script cannot be injected. Saved settings apply immediately.
- **Redirects**: add 301 or 302 redirects from old addresses. They apply only to addresses that do not exist on the site.
  Renaming a page or post adds one automatically. Targets must be `https://` or a path on this site.
- **Sitemap**: now includes the blog, FAQ, live pages and live posts (drafts and scheduled posts are excluded).
- **Footer**: contact details, links to footer pages, Blog, FAQ, Plans and pricing, and social links.

## Notes
- Banners are managed by you (for example for an advertiser who pays offline). Self-serve banner purchase is not built.
- Review any text you paste from elsewhere: Markdown strips HTML, so tables or embeds need Markdown equivalents.
- Listing rules (validity days, minimum photos and so on) are still `.env` values, not part of Site settings.
