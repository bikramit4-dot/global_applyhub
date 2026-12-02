# Apply Hub Educational Network — Website & CMS

A database-driven study-abroad consultancy website with a full administration
panel. Core PHP 8 (MVC, no framework, no build step), MySQL, PDO prepared
statements and plain HTML/CSS/JS, so it runs on ordinary cPanel shared hosting.

---

## Current status

Everything listed below is built, wired to the database and verified end to end.

| Area | Status |
|---|---|
| Database schema (42 tables, FKs, indexes, seed data) | ✅ complete |
| Core: router, DB, auth, CSRF, uploads, validation, mailer, settings, views | ✅ complete |
| Public layout: 8-item header nav, footer, announcement bar, cookie notice | ✅ complete |
| Home page driven entirely from the database | ✅ complete |
| About page, director message, team grid | ✅ complete |
| Services list + detail | ✅ complete |
| Study destinations list + detail (country guides) | ✅ complete |
| University directory with country/level/subject filters + detail pages | ✅ complete |
| Blog + events archive, search, category filter, pagination, event registration | ✅ complete |
| FAQ accordion grouped by category | ✅ complete |
| Gallery with category filter, albums and lightbox | ✅ complete |
| Contact form with spam protection and admin notification | ✅ complete |
| Multi-step Apply Now form with private document upload and reference numbers | ✅ complete |
| Admin sign-in, forced password change, dashboard with live stats | ✅ complete |
| Admin CRUD for pages, sections, services, destinations, universities, programs, testimonials, team, director, FAQs, blog, events, gallery, features | ✅ complete |
| Homepage builder (text, images, buttons, order, visibility) | ✅ complete |
| Navigation & footer manager | ✅ complete |
| Website settings, email templates, SEO manager, admin users, activity logs | ✅ complete |
| Media library with upload and delete | ✅ complete |
| Application management: status history, notes, assignment, document download, CSV | ✅ complete |
| Inquiry management: status, assignment, internal notes, CSV | ✅ complete |
| SEO: per-page meta, canonicals, Open Graph, JSON-LD, sitemap.xml, robots.txt | ✅ complete |
| Roles & permissions enforced server-side | ✅ complete |
| 404 / 419 / 403 / 503 pages, maintenance mode | ✅ complete |

The header navigation is exactly the requested 8 items: **Home, About Us,
Services, Blog & Events, FAQ, Gallery, Contact**, plus **Apply Now** as the
highlighted CTA. `Universities`, `Study Destinations` and other pages are
reachable from the home page, footer and cross-links; add them to the header in
**Admin → Navigation & Footer** whenever you want.

---

## 1. Requirements

| Requirement | Version |
|---|---|
| PHP | 8.1+ (tested on 8.5) |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Apache with `mod_rewrite`, or Nginx equivalent | — |
| PHP extensions | `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `gd` (image size checks) |

PHPMailer 6.9.3 is bundled in `vendor/phpmailer` — no Composer required.

---

## 2. Folder structure

```
global_applyhub/
├── app/
│   ├── Controllers/            Public controllers
│   │   └── Admin/              Admin controllers (generic ResourceController
│   │                           plus settings, navigation, homepage, media,
│   │                           applications, inquiries, activity)
│   ├── Models/                 Read models (Content)
│   ├── Views/
│   │   ├── public/             Public templates and layout
│   │   └── admin/              Admin templates and layout
│   ├── Core/                   bootstrap, Router, Database, Auth, Csrf,
│   │                           Upload, Validator, Setting, Repository,
│   │                           Mailer, View, Icon
│   ├── Middleware/             Csrf, Auth, Permission, Maintenance
│   └── Helpers/                config, url, security, session, text, pagination, ui
├── config/
│   ├── app.php                 App config
│   ├── database.php            DB config
│   └── admin/
│       ├── menu.php            Sidebar definition
│       └── resources.php       Field definitions for every CRUD module
├── database/schema/database.sql   Full schema + seed data
├── routes/
│   ├── web.php                 Public routes
│   └── admin.php               Admin routes
├── storage/
│   ├── logs/                   PHP error log
│   ├── mail/                   Emails when SMTP is not configured
│   └── private/                Student documents (NOT web accessible)
├── public/                     ← the only web-accessible folder
│   ├── index.php               Public front controller
│   ├── admin/index.php         Admin front controller
│   ├── css/ js/ images/
│   └── uploads/                Public images
├── vendor/phpmailer/
├── dev-server.php              Router for PHP's built-in server (local only)
├── .env.example
└── .htaccess
```

**The document root must be `public/`.** Everything else stays outside it, so
`.env`, application code and student documents can never be downloaded.

---

## 3. Installation on cPanel

### 3.1 Upload files

```
/home/USER/applyhub/          ← all application files
/home/USER/public_html/       ← contents of applyhub/public/
```

Then either set the domain document root to `/home/USER/applyhub/public`, or
upload the project as-is and rely on the bundled root `.htaccess`, which routes
everything through `public/`.

### 3.2 Create the database

In cPanel → **MySQL Databases**, create a database and a user, and grant the
user all privileges on it. Note the full names (they are prefixed with your
account name, e.g. `myaccount_applyhub`).

### 3.3 Import the schema

In phpMyAdmin: select the database in the left sidebar → **Import** → choose
`database/schema/database.sql` → Go.

The schema creates the local `applyhub` database if needed and selects it
before creating tables. For cPanel/shared hosting, remove the `CREATE DATABASE`
and `USE` statements at the top of `database/schema/database.sql`, create the
database in cPanel, then select it in phpMyAdmin before importing. Shared-hosting
users may not have permission to create databases, which can cause
`#1044 Access denied`.

### 3.4 Configure the environment

```bash
cp .env.example .env
```

Edit `.env`:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_TIMEZONE=Asia/Kathmandu

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=myaccount_applyhub
DB_USERNAME=myaccount_applyhub
DB_PASSWORD=your-password
```

`APP_DEBUG=true` shows detailed errors — it must be **off** in production.

### 3.5 Permissions

```bash
chmod -R 755 storage public/uploads
chmod 644 .env
```

The web server user must be able to write to `storage/` and `public/uploads/`.

### 3.6 Sign in

Open `https://your-domain.com/admin/login`.

| Field | Value |
|---|---|
| Email | `admin@applyhub.com` |
| Password | `ApplyHub@2026` |

You are **forced to choose a new password** on first sign-in. Do it immediately.

### 3.7 HTTPS

Enable AutoSSL (or Let's Encrypt) in cPanel, then set `APP_URL` to `https://…`.
The app sends HSTS automatically once HTTPS is detected.

---

## 4. Local development

```bash
cp .env.example .env       # set APP_DEBUG=true and your local DB values
mysql -u root -e "CREATE DATABASE applyhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root applyhub < database/schema/database.sql
php -S 127.0.0.1:8000 -t public dev-server.php
```

Open <http://127.0.0.1:8000>.

---

## 5. Admin guide (where to find things)

| Task | Where |
|---|---|
| Change hero text, buttons or section order | **Homepage** |
| Edit About page paragraphs | **Pages → About Us** and **Page Sections** |
| Add or reorder header/footer links | **Navigation & Footer** |
| Update phone, email, address, map, socials | **Website Settings → Contact / Social** |
| Replace sample universities | **Universities** (mark *Information verified* once checked) |
| Add/approve testimonials | **Testimonials** (requires consent + approved + published) |
| Write articles and events | **Blog Posts**, **Events** |
| Upload photos | **Media Library** or **Gallery** |
| Review applications / messages | **Applications**, **Inquiries** |
| Change page titles and meta descriptions | **SEO** |
| Add staff accounts | **Admin Users** (roles: Super Admin, Administrator, Content Editor) |
| See who changed what | **Activity Logs** |
| Configure SMTP | **Website Settings → Email / SMTP**, then *Test SMTP connection* |

All list screens have search, pagination and delete confirmation. Image fields
accept JPG/PNG/GIF/WebP and show the current file before you replace it.

---

## 6. SEO

- Per-page title, meta description, canonical and robots settings
- Open Graph and Twitter card tags on every page
- JSON-LD structured data: `EducationalOrganization` site-wide,
  `Article` on blog posts, `BreadcrumbList` where breadcrumbs appear
- `sitemap.xml` generated from live published content
- `robots.txt` blocks `/admin` and points at the sitemap
- Canonical URLs are built from `APP_URL` and the active route
- University pages marked *not verified* are excluded from the sitemap and set
  to `noindex` so demo data cannot be indexed by search engines

After launch, submit `https://your-domain.com/sitemap.xml` in Google Search
Console and Bing Webmaster Tools.

---

## 7. Security notes

- Passwords hashed with `password_hash()` / `password_verify()`
- Every query uses PDO prepared statements
- CSRF token required on **every** POST, validated by middleware
- Output escaped with `e()`; rich text passes a whitelist sanitiser
- Session cookies are `HttpOnly` + `SameSite=Lax`, regenerated on login
- Login rate limiting: 5 failures per 15 minutes per email/IP
- Public forms are throttled per IP and use a honeypot field
- Idle timeout signs admins out (configurable, default 60 minutes)
- Permissions checked on the route, not just hidden in the menu
- Uploads validated by real MIME type (`finfo`), random filenames, size limits
- Student documents are stored in `storage/private/`, outside the web root, and
  served only through an authenticated download route
- `.env` blocked by `.htaccess` and kept outside the document root
- Security headers: CSP, X-Frame-Options, nosniff, Referrer-Policy

---

## 8. Content notes

- Universities seeded with `[Sample]` names are **demo placeholders**. Replace
  them with verified institutions from the admin panel before publishing.
- No testimonials are seeded, because testimonials require real student
  consent. Add them only with permission, and tick *Student gave written
  consent* before publishing.
- Country information is general guidance and should be reviewed periodically;
  the `content_reviewed_at` column exists for exactly that.
- Nothing on the site promises visa approval, admission, scholarships or
  employment.
- Blog post and event images in the seed reference `/images/blog/…` files that
  are not bundled. Upload real images in **Media Library** and select them, or
  leave the image empty; cards fall back to a styled placeholder.

---

## 9. Pre-launch checklist

1. Change the default admin password and create one account per staff member.
2. Set `APP_DEBUG=false`, `APP_ENV=production` and the correct `APP_URL`.
3. Upload the logo and favicon in **Website Settings → General**.
4. Replace all `[Sample]` universities; tick *Information verified* for real ones.
5. Add real team members and the director's name/photo.
6. Configure SMTP and send a test.
7. Review every contact detail, opening hours and social URL.
8. Read the seeded FAQ answers and country guidance; update anything that is
   out of date.
9. Submit the sitemap to search engines.
10. Take a fresh database and uploads backup after setup.

---

## 10. Backups

```bash
mysqldump -u USERNAME -p DBNAME > backup-$(date +%F).sql
tar -czf uploads-$(date +%F).tar.gz public/uploads storage/private
```

Restore with `mysql -u USERNAME -p DBNAME < backup.sql` and by extracting the
archive.

---

## 11. Verification performed

- Schema imported into MySQL with all 42 tables and seed rows
- All PHP files pass `php -l`
- Every public route returns 200; unknown routes return 404
- Contact and Apply Now submissions validated, stored, emailed (written to
  `storage/mail/` without SMTP) and reference numbers generated
- Admin sign-in, forced password change and dashboard verified
- Every admin list, create and edit screen returns 200
- Create → edit → delete verified for a content resource; image upload and
  deletion verified; admin user creation and password hashing verified
- Application status change records history and sends the status email
- Inquiry status and internal note verified
- `sitemap.xml` parses as valid XML and lists 40 published URLs
- Zero PHP warnings, notices or errors during the test run
