# FindTag Campus – Smart Campus Recovery Network

A QR-based lost-and-found prototype for university campuses (ENT600 New Product Development).
Built with **PHP 8, MySQL, HTML, CSS, JavaScript and Bootstrap 5**. It runs fully offline on **XAMPP**: every library is included in the project, so no internet connection is needed.

---

## 1. XAMPP setup (about 5 minutes)

1. **Install XAMPP** (version 8.x, which includes PHP 8) from apachefriends.org.
2. **Copy the project**: put the `findtag-campus` folder inside `C:\xampp\htdocs\`
   so you have `C:\xampp\htdocs\findtag-campus\index.php`.
3. **Start services**: open the *XAMPP Control Panel* and click **Start** for **Apache** and **MySQL**.
4. **Create the database**:
   - Go to <http://localhost/phpmyadmin>
   - Click the **Import** tab → **Choose file** → select `findtag-campus/database/findtag_campus.sql` → **Import** (or **Go**).
   - This creates the `findtag_campus` database with all tables, sample collection points and the sample accounts.
5. **Open the app**: <http://localhost/findtag-campus/>

If you changed MySQL's root password or port, edit `config/config.php`.

### Sample login credentials

| Role | Email | Password |
|---|---|---|
| Campus Administrator / Staff | `admin@findtag.edu` | `Admin@123` |
| Demo Student | `student@findtag.edu` | `Student@123` |

Finders do not need an account.

### Using it on phones (mobile web app)

FindTag is a **mobile web app**: it runs in the phone's browser, no app store needed.
Students, finders and staff can each use their own phone, and they all share the same database.

**Option 1: same Wi-Fi, quickest (phone camera app scans the tags)**
1. Connect the phones and the laptop to the **same Wi-Fi**.
2. On the laptop, run `ipconfig` in Command Prompt and note the *IPv4 Address*, e.g. `192.168.1.20`.
3. On each phone, open `http://192.168.1.20/findtag-campus/`.
4. Register items while using that address, so their QR codes contain it.
   Any phone's normal **camera app** can then scan a tag and open the report page.
5. If phones can't connect, allow **Apache HTTP Server** through Windows Firewall (private networks).

On a plain `http://` Wi-Fi address, browsers block the **live** camera inside web pages.
The **Scan** page then uses *"Take a photo of the QR"*, which opens the camera, takes a photo and reads it.
That works on every phone.

**Option 2: secure https link, so the live in-browser camera works (recommended for the demo)**
1. Download **cloudflared** (free, no account): <https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/downloads/>
2. With XAMPP running, open Command Prompt and run:
   `cloudflared tunnel --url http://localhost:80`
3. It prints a link like `https://random-words.trycloudflare.com`. Open
   `https://random-words.trycloudflare.com/findtag-campus/` on **any** phone, even on mobile data.
4. Register items while using this https link so the QR codes contain it.
   The link changes each time you restart cloudflared, so do this on presentation day.

**Option 3: put it online permanently (free PHP + MySQL hosting such as InfinityFree)**
1. Create a free account and a site. The host gives you an https address and a MySQL database.
2. Upload everything inside `findtag-campus/` to the site's `htdocs` folder (with their File Manager or FTP).
3. In the host's phpMyAdmin, import `database/findtag_tables_only.sql` into the database they created.
4. Edit `config/config.php` with the host's DB host, name, user and password, and set
   `BASE_URL` to your site address, e.g. `define('BASE_URL', 'https://findtag.example.com');`

**Add to Home Screen.** On the phone, open the browser menu and choose *Add to Home Screen* or *Install app*.
FindTag then opens full screen with its own icon, like a native app.

---

## 2. Demo script: the complete 12-step workflow

| # | Who | What to do |
|---|---|---|
| 1 | Student | Click **Create account**, fill in the form, and you are logged in. |
| 2 | Student | **Register Item**: name *Blue water bottle*, category *Water Bottle*. |
| 3 | System | The QR tag is generated. **Download PNG tag** or **Print tag**. |
| 4 | Finder | On a second phone, tap **Scan a found item**, then **Start camera** (or *Take a photo of the QR*), and point it at the printed tag. Any phone camera app also works. |
| 5 | Finder | Enter where it was found, a description and an optional photo. |
| 6 | Finder | Select **Library Counter** and click **Submit found-item report**. |
| 7 | Student | Within about 15 seconds a banner slides in on the student's phone: *"Good news – your Blue water bottle was found!"* No refresh needed. |
| 8 | Admin | Log in as admin → **Found Reports** → **Confirm drop-off** → **Confirm item received**. |
| 9 | System | A private code such as `FTC-8KQ4-ZM2T-7HWX` is generated and the student is notified. |
| 10 | Student | The dashboard shows *Ready for collection* with the code (click **Show**). |
| 11 | Student | Taps **Show code to staff**, which opens a full-screen QR and code. |
| 12 | Admin | **Verify & Release** → **Scan the student's QR code** (or type it) → check the student ID → **Confirm collection & release item**. |

The item's **Activity timeline** (open the item as the student) shows every step with timestamps.

---

## 3. Project folder structure

```
findtag-campus/
├── index.php               Landing page (public)
├── login.php               Login for students and staff (one form, redirects by role)
├── register.php            Student registration
├── logout.php
├── scan.php                FINDER scanner: live camera / photo / typed code
├── found.php               FINDER report page: opened by scanning a QR (found.php?tag=FT...)
├── manifest.webmanifest    Lets phones install FindTag to the home screen
├── found_success.php       "Thank you – drop it at …" confirmation
├── .htaccess               Blocks web access to config/, includes/, database/
│
├── config/
│   ├── config.php          App and database settings (edit here)
│   └── database.php        PDO MySQL connection – db()
│
├── includes/
│   ├── init.php            Loaded by every page: session, config, helpers
│   ├── functions.php       Helpers: escaping, CSRF, codes, notifications, uploads
│   ├── auth.php            Login/logout, role checks (require_role)
│   ├── app_header.php      Dashboard layout: sidebar + top bar
│   ├── app_footer.php
│   ├── public_header.php   Public layout: navbar
│   └── public_footer.php
│
├── student/
│   ├── dashboard.php       Stats, collection codes, recent items and notifications
│   ├── items.php           My registered items
│   ├── item_add.php        Register an item → generates its QR tag
│   ├── item_view.php       QR tag (download/print), recovery tracker, timeline
│   ├── reports.php         Found-item reports and collection reference codes
│   └── notifications.php   Notifications (mark as read)
│
├── admin/
│   ├── dashboard.php       Overview stats, latest reports, quick verify
│   ├── reports.php         All found reports, filter by status/counter
│   ├── report_view.php     Confirm deposit → generate code, re-issue, cancel
│   ├── items.php           All registered items, search, update status
│   ├── verify.php          Verify reference code → confirm collection
│   └── points.php          Manage collection points
│
├── api/
│   └── poll.php            Live notification count (checked every 15 s)
│
├── assets/
│   ├── css/style.css       Navy/teal theme + mobile tab bar
│   ├── js/app.js           QR rendering, PNG download, live banners, full-screen code
│   ├── js/scanner.js       Camera QR scanner (jsQR)
│   ├── img/logo.svg
│   ├── fonts/              Plus Jakarta Sans (local)
│   └── vendor/             Bootstrap 5.3, Bootstrap Icons, qrcode-generator, jsQR
│
├── uploads/found/          Finder photos (.htaccess stops scripts from running)
└── database/
    ├── findtag_campus.sql       Creates the database, tables and sample data (XAMPP)
    └── findtag_tables_only.sql  Same tables, for online hosts that create the database for you
```

---

## 4. Database design

```
users 1───* items 1───* found_reports *───1 collection_points
  │            │
  │            └──* item_status_history
  └──* notifications
```

| Table | Purpose | Key columns |
|---|---|---|
| **users** | Students and staff | `id`, `full_name`, `student_id` (unique), `email` (unique), `password_hash` (bcrypt), `role` = student/admin |
| **items** | Registered belongings | `user_id` → users, `item_name`, `category`, `colour`, `brand`, `description` (private), `tag_code` (unique, inside the QR), `status` = active / lost / found / at_point |
| **collection_points** | Authorised counters | `name`, `location`, `opening_hours`, `is_active` |
| **found_reports** | Reports submitted by finders, plus deposit and collection | `item_id` → items, `collection_point_id` → collection_points, `found_location`, `description`, `photo_path`, `finder_name/contact` (staff-only), `status` = pending / deposited / collected / cancelled, `reference_code` (unique), `deposited_at/by`, `collected_at/by` |
| **notifications** | In-app messages to students | `user_id` → users, `title`, `message`, `link`, `is_read` |
| **item_status_history** | Recovery timeline | `item_id` → items, `status`, `note`, `changed_by` → users |

**Relationships**
- A student has many items (`items.user_id`, ON DELETE CASCADE).
- An item can have many found reports over its lifetime (lost more than once), but only one *open* report (pending or deposited) at a time.
- Each report points to exactly one collection point.
- `deposited_by` and `collected_by` record which staff member performed each step.

**Status lifecycle**

```
Item:    active ──(finder report)──> found ──(staff confirm)──> at_point ──(collected)──> active
          └─(owner)─> lost ──(finder report)──> found …
Report:  pending ──> deposited (code generated) ──> collected
            └──> cancelled (item never handed in)
```

---

## 5. How the pages connect

```
index.php ─┬─> register.php ─> student/dashboard.php
           ├─> login.php ─────┬─> student/dashboard.php   (role = student)
           │                  └─> admin/dashboard.php     (role = admin)
           └─> found.php  (public, also the target of every QR code)

STUDENT  dashboard ─> item_add ─> item_view (QR) ─> "Open finder page" ─> found.php?tag=…
         dashboard / reports ─> shows reference code once deposited
         notifications ─> click opens the related page

FINDER   QR scan ─> found.php?tag=FT… ─> submit ─> found_success.php

ADMIN    dashboard ─> reports ─> report_view (Confirm item received ─> code generated)
         verify ─> lookup code ─> Confirm collection & release
         items (update status) · points (manage counters)
```

---

## 6. Security and privacy features

- **Passwords** are hashed with PHP `password_hash()` (bcrypt) and checked with `password_verify()`.
- **SQL injection**: every query uses PDO prepared statements.
- **XSS**: all output is escaped with `htmlspecialchars` through the `e()` helper.
- **CSRF**: every form includes a random token that is checked on submit.
- **Sessions**: HttpOnly, SameSite cookies; the session ID is regenerated on login.
- **Login throttling**: 5 failed attempts lock the login for 5 minutes.
- **Role checks**: `require_role()` on every student and admin page; students can only open their own items.
- **Finder privacy**: `found.php` selects only the item name, category and colour. Owner name, email, phone, student ID and private notes are never sent to the finder. Finder contact details are visible to staff only.
- **Unguessable codes**: tag codes (`FT` + 10 characters) and reference codes (`FTC-XXXX-XXXX-XXXX`, 12 characters, about 7.9 × 10¹⁷ combinations) use PHP's cryptographically secure `random_int()`. Look-alike characters (0/O, 1/I/L) are excluded.
- **Verification limits**: 10 wrong codes in 10 minutes blocks staff lookups; a used code cannot be used again; staff can re-issue a code if it leaks.
- **Uploads**: images only (JPG, PNG or WEBP, max 3 MB, checked by real file type), saved under random file names, and the uploads folder cannot run scripts.
- **Input validation** happens on the server (lengths, formats, allowed values) and in the browser.

---

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| "Cannot connect to the database" | Start MySQL in XAMPP and import the SQL file. Check `config/config.php`. |
| Page not found | Make sure the folder is `htdocs/findtag-campus` (or change the URL to match your folder name). |
| Apache won't start (port 80 busy) | Close Skype or IIS, or change Apache's port in XAMPP → Config → httpd.conf. |
| QR scan on phone does nothing | See *Scanning QR codes with a real phone* above. |
| Want to reset all data | Import `database/findtag_campus.sql` again. |

## 8. Credits

Bootstrap 5 and Bootstrap Icons (MIT), qrcode-generator by Kazuhiko Arase (MIT), jsQR by Cosmo Wolfe (Apache 2.0), and the Plus Jakarta Sans font (SIL OFL).
