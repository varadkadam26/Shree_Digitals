# Shree Digital - Hosting & Backend Guide (Hostinger)

The website is still one HTML file (`book-library.html`) with plain CSS and JavaScript.
No Node.js and no three.js are used anywhere.

The backend is **PHP 8 + MySQL**. It runs the contact form, stores every enquiry in the
database, sends an email over SMTP (PHPMailer is bundled in `lib/`), and gives you an
admin panel to read and manage enquiries.

---

## What is in the backend

| Path | Purpose |
| --- | --- |
| `book-library.html` | The website. The contact form posts to `api/contact.php`. |
| `api/contact.php` | Public endpoint. Validates, rate-limits, stores the enquiry, sends the SMTP mail. |
| `app/` | PHP classes: `Database`, `ContactService`, `Mailer`, `Auth`, `bootstrap`. |
| `admin/install.php` | One-time setup: creates the tables and the admin account. |
| `admin/login.php`, `admin/index.php` | Admin login and enquiry dashboard (read, mark read/replied, delete). |
| `config/config.example.php` | Template for your settings. Copy it to `config/config.php`. |
| `database.sql` | Same schema as the installer, for manual import in phpMyAdmin if ever needed. |
| `lib/PHPMailer/` | PHPMailer 6.10.0, used for SMTP. |
| `.htaccess` | Serves `book-library.html` at the domain root and blocks private files. |

Database tables:
- `inquiries` - name, email, phone, service, message, status, mail status, IP, user agent, time.
- `admin_users` - admin login (password stored as a secure hash).

---

## First-time setup on Hostinger

### 1. Upload the files
In hPanel open **Websites > Manage > File Manager** and upload the project into
`public_html/` (or your domain's document root). Keep this structure:

```
public_html/
  book-library.html
  .htaccess
  api/
  admin/
  app/
  config/
  lib/
  clients/
  work/
```

Upload the hidden `.htaccess` file too. Do **not** upload a local `config/config.php`
from your computer.

### 2. Set the PHP version
hPanel > **Advanced > PHP Configuration** > choose **PHP 8.2 or 8.3**.
The extensions `pdo_mysql`, `openssl` and `mbstring` must be on (they are on by default).

### 3. Create the database
hPanel > **Databases > MySQL Databases**:
- Create a database and a user (Hostinger gives names like `u123456789_shree`).
- Give the user all privileges on that database.
- Note the host (usually `localhost`), database name, username and password.

### 4. Create the config file
In File Manager, copy `config/config.example.php` to `config/config.php` and edit it:

```php
'db' => [
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'u123456789_shree',
    'user' => 'u123456789_user',
    'pass' => 'YOUR_DB_PASSWORD',
    'charset' => 'utf8mb4',
],
'setup' => [
    'key' => 'PUT-A-PRIVATE-RANDOM-KEY-HERE',
],
```

Leave `smtp.enabled` as `false` for now. The form still saves every enquiry to the database.

### 5. Run the installer once
Open `https://YOUR-DOMAIN/admin/install.php`.
Enter the setup key from `config.php` and create your admin username and password
(at least 8 characters). The installer creates the tables, creates the admin account
and writes `config/installed.lock`.

After it says **Backend is ready**:
1. Delete `admin/install.php` from the server (recommended).
2. Change `setup.key` in `config/config.php` to another random value.

Your admin panel is at `https://YOUR-DOMAIN/admin/`.

### 6. Test the contact form
Open the website, go to **Contact Us**, fill the form and send it.
Sign in at `/admin/` and check that the enquiry appears with status **New**.

### 7. Turn on SMTP email
When you have the mailbox details, edit the `smtp` block in `config/config.php`:

```php
'smtp' => [
    'enabled' => true,
    'host' => 'smtp.gmail.com',
    'port' => 465,
    'secure' => 'ssl',
    'user' => 'mitramsolutions@gmail.com',
    'pass' => 'MAILBOX_PASSWORD',
    'from_email' => 'mitramsolutions@gmail.com',
    'from_name' => 'Shree Digital Website',
    'to_email' => 'mitramsolutions@gmail.com',          // owner inbox: gets the mail
    'to_name' => 'Shree Digital',
    'cc_email' => 'shreeenter22@gmail.com',         // client inbox: gets the copy in CC
    'timeout' => 15,
],
```

- **Gmail**: host `smtp.gmail.com`, port `465`, secure `ssl`. `user`, `pass` and
  `from_email` must belong to the Gmail account that made the App Password. A normal
  Gmail password does not work for SMTP.
- To make an App Password: enable 2-Step Verification in the Gmail account, then go to
  Google Account > Security > App passwords and create one for "Mail".
- `to_email` is the owner inbox (receives the mail). `cc_email` is the client inbox
  (receives the copy in CC). Current setup: mail goes to `mitramsolutions@gmail.com`,
  and `shreeenter22@gmail.com` gets the copy in CC. Leave `cc_email` empty to send
  to the owner only. Use more than one address in `cc_email` with a comma.

Send another test enquiry. In the admin panel:
- "Email notification sent." means SMTP works.
- "Email notification failed: ..." shows the reason. The enquiry is still saved,
  so no lead is ever lost when email is down or not configured yet.

---

## Notes

- **Security**: `config/`, `app/`, `lib/`, `database.sql`, `*.md` and `config/installed.lock`
  are blocked by `.htaccess`. Never share or commit `config/config.php`.
- **Spam protection**: hidden honeypot field, server-side validation, and a per-IP limit
  (5 stored messages per 15 minutes by default, see `security` in config).
- **Admin password reset**: delete the row from `admin_users` and delete
  `config/installed.lock` in File Manager, re-upload `admin/install.php` if you removed it,
  then open `/admin/install.php` and run setup again. Delete `install.php` afterwards.
- **Admin actions**: mark enquiries as Read / Replied / New, delete them, filter by status.
- **Local preview**: the simple static preview (Python server on port 8080) cannot run PHP.
  Form sending and the admin panel only work on a PHP + MySQL server (Hostinger or any
  local PHP/MySQL setup).
- The email on the site (contact section and footer) is `shreeenter22@gmail.com`. The
  phone, WhatsApp and address in `book-library.html` are still placeholders.
