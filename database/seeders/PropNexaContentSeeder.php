<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Support\Cms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Starter SEO content: trust pages, FAQs and property guides.
 * Safe to run more than once: existing rows (and any admin edits) are left alone.
 * Run: php artisan db:seed --class=PropNexaContentSeeder
 */
class PropNexaContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $this->pages();
        $this->faqs();
        $this->posts();

        Cache::forget('cms.settings');
        Cache::forget('sitemap.xml');
        Cms::forgetCaches();
    }

    private function settings(): void
    {
        $values = [
            'home_title' => 'PropNexa: Buy, Rent & Lease Property in India',
            'home_description' => 'Find apartments, houses, plots and commercial space for sale, rent and lease. Verified owners and brokers, saved searches and alerts on PropNexa.',
            'default_meta_description' => 'PropNexa is an online property marketplace to find, buy, rent and invest in property in India.',
            'footer_about' => 'PropNexa helps owners, tenants, buyers and brokers find, buy, rent and invest in property with clear verification and honest pricing.',
        ];

        foreach ($values as $name => $value) {
            Setting::firstOrCreate(['name' => $name], ['value' => $value]);
        }
    }

    private function pages(): void
    {
        $pages = [
            ['about-us', 'About PropNexa', 'About us: property marketplace for India', 'Learn how PropNexa connects owners, tenants, buyers and brokers with clear verification, protected contact details and flexible plans.', 1, <<<'MD'
PropNexa is an online property marketplace where owners, tenants, buyers and brokers meet in one place. Our tagline says what we do: **find, buy, rent and invest**.

## What we are building

Most property portals make you choose one role. On PropNexa, one account can be an owner, a tenant, a buyer and a broker at the same time. You switch roles from your dashboard, and your plan usage stays with your account.

## How we are different

- **Clear verification.** A verified badge says exactly what was checked, such as a mobile number, an email address or owner documents. A badge is never a legal title check.
- **Protected contact details.** Phone numbers are released only after the server checks your permission, and they are never present in the page source.
- **Plans that fit your role.** Owners, tenants, buyers and brokers each have their own plans, with daily limits shown up front.
- **Requirements, not just listings.** Buyers and tenants can post what they need, and matching owners and brokers can respond.
- **Lead tools for brokers.** Track every enquiry from first contact to closure.

## Who we serve

We started with West Bengal and are adding more cities across India. If you would like us to cover your city, tell us through the [contact page](/p/contact-us).

## A note on safety

Property is a big decision. Use the report button on any listing that looks wrong, never pay a token amount before seeing the property, and have ownership documents reviewed by a lawyer. Read more in [how to spot a fake property listing](/blog/how-to-spot-a-fake-property-listing).
MD],
            ['contact-us', 'Contact us', 'Contact us: support for owners, buyers and brokers', 'Get help with listings, plans, payments or your account. Contact the PropNexa team by email or phone.', 2, <<<'MD'
We are happy to help with listings, plans, payments, verification and your account.

## Before you write

- **Listing questions:** open your dashboard, choose *My listings* and check the status. A listing may be waiting for approval or may have expired.
- **Plan and payment questions:** open *Billing* in your account menu to see your plan, usage and invoices.
- **Report a listing:** use the *Report this listing* link on the property page. Reports go straight to our moderation team.

## Reach us

Our email address, phone number and office address are shown in the footer of every page. When you write, please include your registered mobile number or email and, for a listing, the listing link. Never send passwords or OTP codes.

We aim to reply on working days. Urgent safety concerns, such as a suspected scam, are handled first.
MD],
            ['privacy-policy', 'Privacy policy', 'Privacy policy', 'How PropNexa collects, uses and protects your personal information, and how contact details are shared on the platform.', 3, <<<'MD'
*This is a starter policy. Please have it reviewed by a qualified professional before launch and keep it up to date.*

## What we collect

- **Account details:** name, mobile number, email address, city and the roles you choose.
- **Listings and requirements:** what you publish, including photos and descriptions.
- **Usage data:** pages viewed, searches, enquiries and the daily usage counters that enforce your plan limits.
- **Payment records:** transaction references from our payment gateway. We do not store full card numbers.
- **Verification documents:** only if you choose to submit them, and kept private.

## How contact details are shared

Your phone number is not shown to everyone. Other users can see it only when their plan and our rules allow it, and every reveal is logged. Your own details are shared only under the same rules that apply to others.

## How we use information

To run the marketplace, enforce plan limits, send alerts you asked for, prevent fraud, process payments and improve the service.

## Your choices

You can update your profile, change notification settings and ask us to delete your account. Some records, such as invoices, may be kept as the law requires.

## Cookies

We use cookies to keep you signed in, protect forms and remember recently viewed properties.

## Contact

Questions about privacy can be sent through the [contact page](/p/contact-us).
MD],
            ['terms-and-conditions', 'Terms and conditions', 'Terms and conditions', 'The rules for using PropNexa as an owner, tenant, buyer or broker, including listing, plan and payment terms.', 4, <<<'MD'
*This is a starter set of terms. Please have it reviewed by a qualified professional before launch.*

## Using PropNexa

You must give accurate information, keep your login private and use the service lawfully. One person should have one account. We may suspend accounts that look fraudulent or abusive.

## Listings

- You must have the right to advertise the property you list.
- Prices, photos and descriptions must be accurate and not misleading.
- Listings are moderated and may be rejected, paused or removed.
- Listings stay live for a set period and can be renewed before they expire.

## Plans, credits and payments

Plans and contact credits are sold at the prices shown at checkout, with GST where it applies. A plan is activated only after the payment is verified by our server. Daily limits reset at midnight India time. Refund requests are reviewed under the refund rules shown for the plan.

## Verification badges

A badge describes only what it says it checked. It is not a guarantee of legal title, and it does not replace your own due diligence.

## Our role

PropNexa is a marketplace. We are not a party to any sale, rent or lease agreement between users, and we do not guarantee any transaction.

## Changes

We may update these terms. Continued use after a change means you accept it.
MD],
            ['verification-and-safety', 'Verification and safety', 'Verification badges and property safety tips', 'What PropNexa verified badges mean, what they do not mean, and how to stay safe when you search, rent or buy property.', 5, <<<'MD'
## What our badges mean

| Badge | What was checked |
|---|---|
| Mobile verified | The user confirmed their mobile number with an OTP. |
| Email verified | The user confirmed their email address. |
| Owner verified | Our team reviewed documents the owner chose to submit. |
| Broker verified | Our team reviewed the broker's submitted details. |

**A badge is not a legal title check.** Always have ownership papers reviewed by a lawyer before you pay.

## Staying safe

1. Visit the property in person before paying anything.
2. Do not send a token amount to someone you have not met.
3. Compare the price with similar listings nearby.
4. Ask for the original documents and check the seller's identity.
5. Report anything suspicious using the report link on the property page.

## Reporting

You can report fake properties, wrong prices, duplicates, wrong phone numbers, suspicious users and misleading photographs. Our team reviews every report.
MD],
        ];

        foreach ($pages as [$slug, $title, $metaTitle, $metaDescription, $order, $body]) {
            Page::firstOrCreate(['slug' => $slug], [
                'title' => $title, 'body' => $body, 'meta_title' => $metaTitle, 'meta_description' => $metaDescription,
                'status' => 'published', 'show_in_footer' => true, 'sort_order' => $order,
            ]);
        }
    }

    private function faqs(): void
    {
        $faqs = [
            ['General', 'What is PropNexa?', 'PropNexa is an online property marketplace. Owners and brokers list property for sale, rent and lease, and buyers and tenants search, save and enquire. One account can hold several roles.'],
            ['General', 'Is it free to use?', 'Yes. You can register, search, save properties and post a listing on the free plan. Paid plans add more daily views, contact views, listings, photos and featured placement.'],
            ['General', 'Can I be an owner and a tenant on the same account?', 'Yes. Add the roles you need and switch between them from your dashboard. Your plan usage stays with your account, not with the role.'],
            ['Buyers and tenants', 'How do I see an owner\'s phone number?', 'Open the property and choose **View contact number**. You need to be logged in, and what you can see depends on your plan. Viewing the same number again on the same day does not use another credit.'],
            ['Buyers and tenants', 'What does "daily limit" mean?', 'Each plan allows a number of property views, contact views and interests per day. The limits belong to your account, apply on every device and reset at midnight India time.'],
            ['Buyers and tenants', 'Can I post what I am looking for?', 'Yes. Post a requirement, for example a 2 BHK for rent in your preferred area and budget. Matching owners and brokers can respond, and you are notified.'],
            ['Owners', 'How long does a listing stay live?', 'A listing stays live for a set period shown in your dashboard. You can renew it before it expires. Sold and rented properties are removed from active search.'],
            ['Owners', 'Why is my listing not visible?', 'New and edited listings may wait for approval. Check the status in *My listings*. A rejected listing shows the reason so you can fix it and submit again.'],
            ['Brokers', 'What does the broker plan include?', 'Broker plans can include more listings, a lead CRM, requirement responses, featured placement and higher contact limits. Compare the current plans on the pricing page.'],
            ['Plans and payments', 'How do I pay and when does my plan start?', 'Pay online at checkout. Your plan is activated only after our server verifies the payment with the gateway, not when the browser says it succeeded.'],
            ['Safety', 'What does a verified badge mean?', 'A badge says exactly what was checked, such as a mobile number, an email address or owner documents. It is not a legal title check, so have documents reviewed by a lawyer.'],
            ['Safety', 'How do I report a fake or wrong listing?', 'Use *Report this listing* on the property page and choose a reason. Our moderation team reviews every report and can remove the listing or suspend the account.'],
        ];

        foreach ($faqs as $i => [$category, $question, $answer]) {
            Faq::firstOrCreate(['question' => $question], ['answer' => $answer, 'category' => $category, 'sort_order' => $i, 'is_active' => true]);
        }
    }

    private function posts(): void
    {
        $posts = [
            ['how-to-buy-a-flat-in-kolkata-checklist', 'How to buy a flat in Kolkata: a step-by-step checklist', 'A practical checklist for first-time buyers: budget, shortlisting, document checks, agreement and registration.', 'Buying a flat in Kolkata checklist', 'Budget, area, documents and registration: a clear step-by-step checklist for buying a flat in Kolkata.', 30, <<<'MD'
Buying a flat is likely the biggest purchase you will make. A clear order of steps keeps you calm and protects your money.

## 1. Set a realistic budget

Work out the total cost, not just the sticker price. Add registration and stamp duty, brokerage if any, maintenance deposits, interior work and moving costs. Check how much of the amount you can fund from savings and how much from a home loan, and keep your monthly instalment at a level you can sustain.

## 2. Choose the area before the flat

Visit your shortlist at different times of day. Check the commute, water supply, power cuts, parking, nearby schools and hospitals, and how the roads look in the rains. Compare areas on [PropNexa property for sale in Kolkata](/buy-property-in-kolkata) to see how prices differ.

## 3. Shortlist and compare

Compare flats on price per sq ft, floor, age of the building, amenities and maintenance charges. Be clear about the difference between carpet area, built-up area and super built-up area, because the price per sq ft changes with the area used.

## 4. Check the documents

Before you pay a token amount, ask a lawyer to review:

- the chain of ownership and the title documents
- any loan or charge on the property
- approvals for the building and, for a new project, its RERA registration
- tax receipts and utility bills
- the society or association's no-dues status

## 5. Negotiate and sign the agreement

Once everything checks out, agree the price and payment schedule in a written agreement for sale. Read the clauses on possession date, penalties and what is included in the price.

## 6. Registration and possession

Pay the applicable duty and register the deed at the registration office. Then take possession with a handover checklist, and transfer electricity, water and property tax records to your name.

## Common mistakes

- Paying a token amount before document checks
- Trusting a verbal promise that is not in the agreement
- Ignoring maintenance and society charges in the budget

Start your search on PropNexa, save the flats you like and ask owners and brokers your questions before you visit.
MD],
            ['renting-a-home-in-kolkata-deposit-agreement-basics', 'Renting a home in Kolkata: deposit, agreement and documents', 'What to check before you rent: deposit, notice period, maintenance charges, agreement and documents.', 'Renting a home in Kolkata: deposit and agreement basics', 'Know the deposit, notice period, maintenance and documents before you rent a home in Kolkata.', 24, <<<'MD'
Renting is quicker than buying, but small details can cost you later. Use this guide before you say yes.

## Decide your budget and must-haves

A common rule is to keep rent comfortably below your monthly income, but your own numbers matter most. List must-haves such as BHK, furnishing, parking, pet rules and distance from work. Then search [property for rent in Kolkata](/rent-property-in-kolkata) with those filters.

## Questions to ask the owner or broker

- What is the monthly rent and the maintenance charge?
- How much is the security deposit, and when is it refunded?
- What is the notice period?
- Who pays for repairs, and which items are included?
- Is there a rent increase clause?
- Are there restrictions on guests, pets or tenants (family, bachelor, company)?

## The rent agreement

Always sign a written agreement. It should name both parties, describe the property, state the rent, deposit, term and notice period, and list who pays which charges. Keep a signed copy.

## Documents you may be asked for

An identity proof, an address proof, an employment proof or recent salary slips, and passport photographs. Share only what is needed and never send an OTP.

## Move-in checklist

Photograph every room, fixtures and meter readings on the day you move in. Note existing damage in writing and ask the owner to acknowledge it. This protects your deposit when you leave.

## Red flags

- Asking for money before you have seen the property
- A rent far below similar homes nearby
- Refusing to give a written agreement

If a listing looks suspicious, use the report link on the property page.
MD],
            ['salt-lake-vs-new-town-which-kolkata-area-suits-you', 'Salt Lake vs New Town: which Kolkata area suits you?', 'Compare two popular Kolkata areas by planning, commute, amenities and the kind of home you want.', 'Salt Lake vs New Town, Kolkata: how to choose', 'How to compare Salt Lake and New Town in Kolkata on commute, amenities, age of housing and budget.', 18, <<<'MD'
Salt Lake (Bidhannagar) and New Town are two of the best-known planned areas of Kolkata. Both are popular with families and working professionals, yet they feel different. Use this guide to compare them on the things that matter to you.

## How they differ in general

Salt Lake is the older of the two and has long-established neighbourhoods, markets, schools and parks. New Town is the newer planned township, with newer apartment complexes and wider roads in many parts. Details change from block to block, so visit before you decide.

## What to compare

- **Commute:** time to your office or school at peak hours, and access to metro, buses and the airport.
- **Age of housing:** older buildings may be larger and cheaper per sq ft but may need repairs. Newer projects often offer lifts, parking, security and clubhouses.
- **Amenities:** hospitals, schools, markets and restaurants within a short distance.
- **Budget:** compare price per sq ft and rent for similar flats in both areas.
- **Community:** gated complexes versus open neighbourhoods.

## How to compare on PropNexa

Open [Salt Lake property for sale](/buy-property-in-salt-lake-kolkata) and [New Town property for sale](/buy-property-in-new-town-kolkata), filter by the same BHK and budget, and compare price, area and age. Use the same filters for rentals to compare rent.

## Our advice

Shortlist three homes in each area, visit them on a weekday at rush hour and talk to residents. The right area is the one that fits your daily routine and budget, not the one with the better reputation.
MD],
            ['how-to-spot-a-fake-property-listing', 'How to spot a fake property listing', 'Warning signs of fake or misleading property ads and the steps to protect your money.', 'How to spot a fake property listing', 'Learn the warning signs of fake property listings and how to protect your money when you rent or buy.', 12, <<<'MD'
Most listings are genuine, but a few are not. Learn the warning signs so that you can protect your money and your time.

## Warning signs

1. **The price is too good to be true.** A price far below similar homes nearby is a red flag.
2. **Pressure to pay first.** Genuine owners do not demand a token amount before you have seen the property.
3. **The owner cannot meet.** Excuses such as being abroad or in the army, with a request to pay a courier or an agent, are common scam patterns.
4. **Stock or copied photos.** Run a reverse image search. Photos that appear on other sites are suspicious.
5. **Details that do not match.** The address, floor or area changes between the listing, the call and the documents.
6. **Requests for OTPs or card details.** Never share them. No genuine landlord needs them.

## How to verify

- Visit the property in person and meet the owner.
- Ask for ownership documents and an identity proof, and have a lawyer review them.
- Check that the person showing the property is the owner or an authorised broker.
- Pay only by traceable methods and get a receipt.

## What our badges mean

A verified badge on PropNexa tells you what was checked, for example a mobile number or submitted documents. It is **not** a legal title check. See [verification and safety](/p/verification-and-safety).

## Report it

If a listing looks wrong, use *Report this listing* on the property page. Choose a reason such as fake property, wrong price, duplicate listing or misleading photographs. Our team reviews every report.
MD],
            ['rent-vs-buy-how-to-decide', 'Rent vs buy: how to decide', 'A simple way to compare renting and buying a home, with the factors that matter beyond the numbers.', 'Rent vs buy: how to decide', 'Compare the cost of renting and buying a home with a simple method, plus the non-financial factors.', 8, <<<'MD'
Should you rent or buy? The honest answer depends on your plans, savings and the local market. Here is a simple way to think it through.

## Start with the price-to-rent ratio

Divide the price of a home by its annual rent. If a flat costs ₹60 lakh and similar flats rent for ₹20,000 a month (₹2.4 lakh a year), the ratio is 25. A higher ratio generally favours renting, and a lower one favours buying. It is a rough guide, not a rule.

## Count the full cost of owning

Add the home loan interest, maintenance, property tax, repairs, insurance and the return you would earn if the down payment were invested instead. Ownership also brings registration and stamp duty at the start.

## Count the full cost of renting

Rent usually rises over time, and you will pay a deposit and possibly brokerage on each move. In exchange you keep flexibility and do not carry repair costs.

## Beyond the numbers

- **How long will you stay?** If less than about five years, renting is often easier.
- **Job stability:** a loan is a long commitment.
- **Lifestyle:** do you value freedom to move, or the security of owning?
- **Emergency fund:** keep several months of expenses in cash before you buy.

## Next step

Search [property for rent](/rent-property-in-kolkata) and [property for sale](/buy-property-in-kolkata) in the same area, compare real listings and use the price-to-rent ratio as one input. Speak to a financial adviser before you take a loan.
MD],
            ['property-documents-to-check-before-you-pay', 'Property documents to check before you pay', 'A plain-language list of the papers a buyer should ask for and have a lawyer review.', 'Property documents to check before you buy', 'The key property documents to review with a lawyer before you pay a token amount or sign an agreement.', 3, <<<'MD'
Paperwork protects you. Ask for these documents early and have a lawyer review them before you pay a token amount.

## Core ownership papers

- **Sale deed and earlier deeds (chain of title):** show how the property reached the current owner.
- **Mutation and land records:** show the owner's name in the government records. In West Bengal this usually involves local land records and the municipality or panchayat.
- **Encumbrance or loan status:** confirms there is no pending loan or charge on the property.

## Approvals and project papers

- **Building plan approval and completion or occupancy certificate** for the building.
- **RERA registration** for new projects where it applies, so you can check the project's details and timelines.
- **Society or association papers:** share certificate, no-dues certificate and maintenance records.

## Payments and taxes

- Latest property tax receipts
- Electricity, water and gas bills, to confirm there are no dues
- Receipts for every payment you make, in writing

## Identity checks

Ask for the seller's identity and address proofs and confirm the person you are dealing with is the owner or has a valid power of attorney.

## Good habits

- Do not pay in cash without a receipt.
- Do not rely on verbal promises. Put every promise in the agreement.
- Ask your lawyer to explain anything you do not understand.

Search verified owners and brokers on [PropNexa property for sale](/buy-property-in-kolkata), and remember that a verified badge is not a legal title check.
MD],
        ];

        foreach ($posts as [$slug, $title, $excerpt, $metaTitle, $metaDescription, $daysAgo, $body]) {
            BlogPost::firstOrCreate(['slug' => $slug], [
                'title' => $title, 'excerpt' => $excerpt, 'body' => $body, 'meta_title' => mb_substr($metaTitle, 0, 70),
                'meta_description' => mb_substr($metaDescription, 0, 200), 'status' => 'published', 'published_at' => now()->subDays($daysAgo),
            ]);
        }
    }
}
