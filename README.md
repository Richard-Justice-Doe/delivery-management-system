# SwiftRoute Delivery Management System

PHP + MySQL courier operations app: book a delivery, assign a driver, track status, email the sender, and print a waybill PDF.

Requires **PHP 8.0+** with the **PDO MySQL** extension, and **MySQL 5.7+ / MariaDB 10.4+**.

## What you get

| File / folder | Role |
|---|---|
| `database.sql` | Creates `delivery_management` and tables |
| `config.php` | Database + **EmailJS placeholders** |
| `index.php` | Public home + quick track box |
| `create_order.php` | Delivery request form (no login) |
| `dashboard.php` | Dispatcher table, status filter, search |
| `order_detail.php` | Assign driver, update status, **Download waybill PDF** |
| `track.php` | Public tracking lookup (no login) |
| `driver_update.php` | Driver status link (token, no login) |
| `login.php` / `logout.php` | Staff authentication |
| `drivers.php` | Driver roster |
| `includes/` | DB connection, helpers, header/footer |
| `assets/` | CSS and JavaScript (EmailJS + html2pdf.js) |

## 1. Local server (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP).
2. Copy this project folder into `C:\xampp\htdocs\Delivery Management System`  
   (or keep it on the Desktop and add an Apache alias; htdocs is the simplest path).
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.

If the project stays on the Desktop, you can also use PHP’s built-in server from this folder (MySQL still required):

```bash
php -S localhost:8080
```

Then open `http://localhost:8080`.

## 2. Import the database

**phpMyAdmin (recommended with XAMPP)**

1. Open `http://localhost/phpmyadmin`.
2. Click **Import**.
3. Choose `database.sql` from this project.
4. Click **Go**.

**Command line**

```bash
mysql -u root < database.sql
```

If your MySQL root user has a password, add `-p` and enter it when prompted.

The script creates:

- `users` — dispatcher/admin logins  
- `drivers` — name, phone, vehicle, active flag  
- `deliveries` — required columns plus sender email, size, last-known location, driver token  
- `status_history` — timestamped stage changes  

Sample drivers and four sample shipments are included so the dashboard is not empty.

## 3. Database credentials

XAMPP defaults are already in `config.php`:

```
DB_HOST = localhost
DB_NAME = delivery_management
DB_USER = root
DB_PASS =            (empty)
```

Change `DB_USER` / `DB_PASS` if your MySQL account is different.

On first page load, if `users` is empty the app creates:

- **Username:** `admin`  
- **Password:** `admin123`  

Change this after you sign in.

## 4. EmailJS (confirmation + status emails)

Emails are sent in the browser with [EmailJS](https://www.emailjs.com/). PHP never stores your EmailJS secret key.

1. Create a free EmailJS account.  
2. Add an **Email Service** (Gmail, Outlook, etc.). Copy the **Service ID**.  
3. Create two templates (see variables below). Copy each **Template ID**.  
4. Open **Account → General → API keys** and copy the **Public Key**.  
5. Paste all four values into `config.php`:

```php
define('EMAILJS_PUBLIC_KEY', 'YOUR_EMAILJS_PUBLIC_KEY');           // ← replace
define('EMAILJS_SERVICE_ID', 'YOUR_EMAILJS_SERVICE_ID');           // ← replace
define('EMAILJS_TEMPLATE_CONFIRMATION', 'YOUR_EMAILJS_TEMPLATE_ID_CONFIRMATION'); // ← replace
define('EMAILJS_TEMPLATE_STATUS', 'YOUR_EMAILJS_TEMPLATE_ID_STATUS');             // ← replace
```

Until those placeholders are replaced, the app still works; it just skips sending mail and shows a short notice on the order confirmation screen.

### Confirmation template (order created)

Use these template variables:

```
{{to_email}} {{to_name}} {{tracking_id}} {{recipient_name}}
{{delivery_location}} {{requested_date}} {{package_desc}} {{from_name}}
```

Set the template **To** email field to `{{to_email}}`.

Example body:

```
Hello {{to_name}},

Your SwiftRoute shipment is booked.
Tracking ID: {{tracking_id}}
Recipient: {{recipient_name}}
Deliver to: {{delivery_location}}
Requested date: {{requested_date}}
Package: {{package_desc}}

Track anytime with that ID on the tracking page.
```

### Status-update template (each stage change)

```
{{to_email}} {{to_name}} {{tracking_id}} {{status_label}}
{{location}} {{recipient_name}} {{from_name}}
```

Example body:

```
Hello {{to_name}},

Shipment {{tracking_id}} is now: {{status_label}}.
Last known location: {{location}}
Recipient: {{recipient_name}}
```

A confirmation email fires when an order is created **and** a sender email was entered. A status email fires when dispatch or a driver link moves the shipment to the next stage.

## 5. PDF waybill (html2pdf.js)

On **Dispatch → open a shipment**, use **Download waybill PDF**.

The waybill includes tracking ID, sender/recipient, package, driver, and a CODE128 barcode of the tracking number (JsBarcode). Libraries load from CDN:

- html2pdf.js `0.10.2`
- JsBarcode `3.11.6`
- EmailJS browser SDK `4`

## 6. Typical workflow

1. Customer (or staff) submits **New delivery**.  
2. Dispatcher signs in → **Dispatch**. Filter by pending / picked up / in transit / delivered / failed, or search tracking ID, recipient, or driver.  
3. Open the order → assign a driver → copy the driver update link if needed.  
4. Advance status (`pending` → `picked up` → `in transit` → `delivered` or `failed`). Each change is timestamped; optional GPS/landmark goes in **Last known location**.  
5. Sender gets EmailJS mail (once configured). Customer checks **Track package**.  
6. Print the waybill from the order detail page.

## 7. Security notes

- All SQL uses PDO prepared statements (no string-concatenated queries).  
- Output is escaped with `htmlspecialchars`.  
- Staff pages require a session login. CSRF tokens are checked on POST.  
- Passwords are stored with `password_hash()`.  
- Driver links use a 64-character random token, not the tracking ID.

## 8. Sample tracking IDs (after import)

- `SR-20260820-K4M2` — delivered  
- `SR-20260824-P9Q1` — in transit  
- `SR-20260825-H7R3` — picked up  
- `SR-20260825-W2N8` — pending, unassigned

## Contributors

- [Richard Justice Doe](https://github.com/Richard-Justice-Doe) — author  
