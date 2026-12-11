# DOable Website — Change List

This folder is the master copy of the doable.net website.
Each version lists exactly which files changed. Replace only those files on the server.
**Do not overwrite `config.php` on the live server.** It holds the live database and email settings.

---

## Version 4 — Application Login and walkthrough scheduling

- `includes/header.php`: adds Login pointing to https://doable.net/login.php, visible in the top bar on desktop and mobile. Walkthrough buttons open the supplied Calendly page.
- `assets/css/styles.css`: styles the Login link; the public header uses `?v=4` to refresh cached CSS.
- `index.php`, `blog.php`, `blog-post.php`, `includes/footer.php`: walkthrough calls to action link to https://calendly.com/robert-doable/30min; booking instructions reflect direct scheduling.
- `demo.php`, `includes/walkthrough-form.php`: adds direct scheduling while preserving the alternative request form and its optional phone/SMS fields. Form submission is not a Calendly booking.
- `includes/design-content.json`: updates default call-to-action labels.
- `README.md`, `CHANGES.md`: updated handoff instructions.

Keep the existing application `login.php` on the server: this package links to it and does not replace or implement application authentication. Preserve live `config.php`; do not import `database.sql`. No schema changes. Existing legal pages, request handler and private marketing hub are unchanged. No deployment performed.

The calendar controls appointment duration; public scheduling templates no longer promise a 20-minute appointment. Existing saved content may still contain old duration wording; review custom copy in the editor without resetting it.

Verification: PHP syntax and local rendered-link checks are performed for this update. No real login or Calendly appointment is submitted; live email delivery remains untested. Earlier browser checks below apply to version 3, not this update.

---

## Version 3 — Approved redesign

The owner approved the new design and confirmed **$249.00 per month**. This is the complete website source package, not a set of mockups. Nothing has been deployed.

### Changed files (compared with version 2)

- `index.php`: approved homepage design, overview video, founder story, available/planned sections and confirmed pricing.
- `blog.php`: redesigned real article listing with working search/category controls; reads existing published posts, not the prototype's sample text.
- `blog-post.php`: shared new styling and walkthrough link.
- `includes/header.php`, `includes/footer.php`: responsive navigation, actual links, no Enroll link.
- `includes/tw-config.php`, `assets/css/styles.css`, `assets/js/main.js`: approved colors/type, responsive layouts, accessible menu, reduced-motion support and password visibility control. Changed CSS/JS references carry `?v=3`.
- `includes/content.php`: version 3 defaults and separate `main_v3` content-editor row.
- `admin/login.php`, `admin/layout-header.php`: new website sign-in design and mobile-friendly editor chrome. Existing authentication handlers retained.
- `README.md`, `CHANGES.md`: current setup and handoff instructions.

### New files (upload these too)

- `demo.php`: functional dedicated walkthrough request page.
- `includes/walkthrough-form.php`: shared form used by the homepage and walkthrough page.
- `includes/design-content.json`: editable approved content defaults; this file is required at runtime.
- `assets/images/overview-poster-v3.jpg`: the approved overview video poster.

### Update safely

Back up the live site, then compare and upload the changed/new files. **Keep the live `config.php`; do not import `database.sql` into the existing database.** The master copy may differ from server-side customizations, so do not blindly replace the entire live folder.

The new design reads/saves `site_content.key_name = main_v3`. The old `main` row stays intact but no longer overrides the new site. This prevents removed promotions/testimonials from reappearing. Review and copy any still-valid custom copy through the new editor; do not delete the old row. Existing articles, leads and users remain untouched.

The official `privacy.php` and `terms.php` files are byte-for-byte unchanged from version 2. No private marketing-hub files were changed. Superseded `PROGRAMMER_NOTE.*` documents are intentionally omitted from this ZIP; use this change list and README instead.

### Verification and remaining item

- PHP syntax check passed for all 26 PHP files.
- 77 local browser/runtime checks passed, including layouts at 320/390/768/1440 pixels, mobile navigation, both form submissions with phone blank and SMS unchecked, stored request records, invalid email/CSRF rejection, blog navigation/search/categories, admin sign-in/logout and request display.
- The local test copy disabled outbound email. Email delivery from the live server still needs the programmer's SMTP test. Physical device testing was not performed.
- **Calendly URL still missing.** The site accepts requests and confirms times by email; it does not claim an appointment has been booked. No guessed calendar URL or nonfunctional booking button is included.

Earlier entries below describe historical versions; this version supersedes their price/booking/content instructions.

---

## Version 2 — December 11, 2026

### Files changed (upload these 9)

| File | What changed |
|---|---|
| `includes/content.php` | Default homepage text. Removed the expired 50% promo and free-trial wording. "Watch Demo" is now "Watch Overview" (YouTube link). Buttons now say "Book a 20-Minute Walkthrough". Removed testimonials and unsupported claims ("hundreds", 90%, 5-minute setup, HIPAA/PCI, data import). Removed the Enterprise Security card. Accounting Integration and iOS & Android Apps are now marked **Planned**. QuickBooks/Xero and mobile app removed from the plan feature list. |
| `index.php` | Watch Overview opens the video. Features split into "available" and "On the roadmap". Testimonials section hidden when empty. Form: phone is optional, SMS consent is optional and unchecked, button says "Request a 20-Minute Walkthrough". "What happens next" steps updated. |
| `includes/header.php` | Removed "Enroll" link. "Start Free Trial" is now "Book a Walkthrough" (desktop) and "Book a 20-Minute Walkthrough" (mobile menu). |
| `includes/footer.php` | Removed "Enroll" link. |
| `blog-post.php` | Bottom call-to-action now offers the 20-minute walkthrough. |
| `contact-submit.php` | **Bug fix:** the form failed when phone or business fields were left blank. It now saves blank optional fields correctly. Email heading is "New 20-Minute Walkthrough Request"; the message subject retains the existing new-lead wording. |
| `admin/index.php` | Admin labels say "walkthrough requests" instead of "trial". |
| `admin/leads.php` | Admin labels say "walkthrough requests" instead of "trial". |
| `README.md` | Wording updated (free trial → walkthrough). |

### Important note for the programmer

If the site's admin **Page Content** editor has ever been saved, the saved values in the `site_content` table override the new defaults in `includes/content.php`. After uploading, open Admin → Page Content and check the Hero, Features, Testimonials, Pricing, CTA and Contact sections. Re-save or clear any old trial/promo/testimonial text.

The live site currently requires phone and SMS consent on the form. This version makes both optional. The SMS consent box must stay unchecked by default.

### Not changed (on purpose)

- `privacy.php` and `terms.php`: legal text, unchanged.
- `config.php`: contains placeholders only; keep the live server's copy.
- Price shown is $249/month (the live site shows $299). Waiting for the owner to confirm the correct price.

### Still needed from the owner

1. Confirmed monthly price.
2. A booking link (e.g. Calendly), if walkthroughs should be booked directly instead of through the form.
3. Confirmation of which features are available today.
4. Any real, approved customer testimonials (none are shown until provided).

Tested before packaging: all public pages and the admin login load, and a form submitted with only name and email is saved.

---

## Version 1 — 2026

First complete PHP version of the website (see `README.md` and `PROGRAMMER_NOTE.md`).
