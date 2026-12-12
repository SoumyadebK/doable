# DOable Website — PHP Package

This folder is a complete, self-contained PHP version of the DOable website **and**
its admin editor. It is meant to be uploaded to a standard PHP + MySQL web host
(for example an AWS EC2 server running Apache/PHP, or AWS Lightsail, with an RDS
MySQL database).

There is **no framework and no build step required** — it is plain PHP. Hosting settings live in **`config.php`**. Keep the existing live server's settings when updating. The current package is version 4; follow `CHANGES.md` for this update.

---

## What's inside

| Path | What it is |
|------|------------|
| **`config.php`** | **THE settings file.** Database, email, site URL, and the owner admin account. This is the only file you normally edit. |
| `database.sql` | The database structure + starter content and 2 sample blog posts. Import this once. |
| `index.php` | Redesigned homepage with overview video, features, industries, founder story, $249.00/month pricing and request form. |
| `demo.php` | Walkthrough page with Calendly scheduling and an alternative request form. |
| `includes/walkthrough-form.php` | Calendly scheduling link plus the existing request form; phone and SMS consent remain optional. |
| `includes/design-content.json` | Version 3 editable content defaults based on the approved design and user manual. |
| `privacy.php`, `terms.php` | Privacy Policy and Terms of Use pages. |
| `blog.php`, `blog-post.php` | Public blog list and single-article pages. |
| `contact-submit.php` | Receives the walkthrough request form, saves it, and emails you. |
| `admin/` | The password-protected editor (see below). |
| `includes/` | Shared code (database connection, helpers, header/footer). You don't edit these. |
| `assets/` | CSS, JavaScript, and images (logo). |

### The admin editor (`/admin/`)

After logging in at **`/admin/login.php`** the owner can:

- **Dashboard** — quick counts of leads, demo requests, and blog posts.
- **Page Content** — edit the data-driven homepage headline, feature and industry cards, plan and contact copy. Fixed layout labels, the founder story and walkthrough explanation are in the page templates. The older testimonials/CTA fields are retained for compatibility but are not rendered in this design.
- **Blog Posts** — write, edit, publish/unpublish, and delete blog articles.
- **Leads** — view everyone who submitted the walkthrough request form and any
  demo requests.

---

## Setup — step by step (for the programmer)

**Existing website update:** back up first, compare the package with your live customizations, upload the changed/new files listed in `CHANGES.md`, preserve `config.php`, and do not import `database.sql`. There is no schema change. The following installation steps are for a NEW empty website only.

### 1. Create the database
Create an empty MySQL (or MariaDB) database on your host, e.g. named `doable`,
and a database user that can access it.

### 2. Import the tables and starter content
Import `database.sql` into that database. From a shell:

```bash
mysql -h YOUR_DB_HOST -u YOUR_DB_USER -p doable < database.sql
```

(or import it through phpMyAdmin / your DB tool). This creates all the tables and
loads two sample blog posts. Homepage defaults come from the included content files.

### 3. Fill in `config.php`
Open **`config.php`** and set the values in the four labeled sections:

1. **Database** — host, database name, user, password, port.
2. **Site** — public URL and the email address that should receive leads. The legacy `ENROLL_URL` setting is unused; there is no Enroll link in version 3. Application Login links to https://doable.net/login.php. Schedule a Walkthrough links to https://calendly.com/robert-doable/30min. These links are in the public templates, not config.php; preserve the existing application login.php when uploading. Calendly bookings are handled by Calendly, not saved as website form leads.
3. **Email (SMTP)** — recommended: your **AWS SES SMTP** credentials so lead
   notifications send reliably. If you leave `SMTP_HOST` blank, the site falls
   back to PHP's built-in `mail()`.
4. **Owner admin account** — set `ADMIN_EMAIL` and `ADMIN_PASSWORD`. **The first
   time** you visit `/admin/login.php` and log in with these, an owner account is
   created automatically. Use a strong password.

That is the only file you need to edit.

### 4. Point the web server at this folder
Set your Apache/Nginx document root to this folder so that `index.php` is served
as the homepage. PHP 8.0+ is recommended (developed and tested on PHP 8.2).
The only PHP extensions needed are **PDO / pdo_mysql** (standard on almost every host).

### 5. Log in and take over
Visit `https://YOUR-SITE/admin/login.php`, log in with the `ADMIN_EMAIL` /
`ADMIN_PASSWORD` from `config.php`, and you're in. Use Page Content for data-driven copy and Blog Posts for articles; template changes are made in the files.

---

## Email / AWS SES notes

- The contact and demo forms email the address in `LEAD_NOTIFICATION_EMAIL`.
- For AWS, the simplest reliable option is **SES SMTP**: create SMTP credentials
  in the SES console, verify your "from" address/domain, and put the host
  (e.g. `email-smtp.us-east-1.amazonaws.com`), port `587`, `tls`, and the
  username/password into the EMAIL section of `config.php`.
- Make sure `MAIL_FROM` is an address/domain you've verified in SES.

---

## Styling note (optional, for production polish)

The pages load Tailwind CSS from a CDN (`cdn.tailwind...`) for convenience, plus a
small custom stylesheet at `assets/css/styles.css`. This works out of the box.

For a production site you may prefer to compile Tailwind into a single static CSS
file (so it doesn't depend on the CDN and loads faster). That is optional — the
site looks and works the same either way. If you do, replace the CDN `<script>`
tag in `includes/header.php` with a link to your compiled CSS.

---

## Security reminders

- Change `ADMIN_PASSWORD` in `config.php` to a strong value **before** the first login.
- Keep `config.php` private (it holds your database and email credentials). It is
  never shown to visitors, but don't commit it to a public code repository.
- The admin area is protected by login + CSRF tokens and passwords are stored
  hashed. Serve the whole site over HTTPS.

---

Version 3 stores content-editor overrides under `site_content.key_name = main_v3`. The old `main` row is preserved but is not used for the redesigned site, preventing expired offers and old testimonials from returning. Review any live custom copy before transferring it into the new editor. No blog, lead, user or configuration records are reset.

Version 3 verification (before this link update): public layouts were browser-tested at 320, 390, 768 and 1440 pixels; menus, both request forms, validation, blog navigation/search/categories, admin sign-in/logout and lead display were exercised against an isolated local database. Email transport was disabled in that test copy, so live email delivery and Calendly scheduling are NOT verified. The programmer must test email using the live server's settings. No physical iOS/Android device testing was performed.
