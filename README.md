# Casely Store — CS442 E-commerce final project

A custom e-commerce application for **Casely** ([caselygh.store](https://caselygh.store/), [@casely.gh](https://www.instagram.com/casely.gh/)), a Ghanaian phone case brand. Customers shop ready-made cases for their exact phone, design their own case in a live studio, and pay with **Mobile Money or card through Paystack**. The Casely team runs products, stock, orders, custom-design approvals and the Community wall from an admin area.



## Main features

- Shop by collection, phone model, search and price sort. Each product × phone model × case type is a **variant** with its own price and stock.
- Product page with phone picker, Standard/Tough pricing, live stock warnings.
- **Custom case studio** (8 steps): phone, case type, photos (up to 36, with collages), layouts, filters, fonts, name and colours. Tap the photo or text on the case to move, resize or rotate it. "Add" exports a print-ready image.
- **Saved designs**: signed-in customers can save a studio design as a draft and reopen it from *My account*. Guests are asked to sign in first; their design is kept in the browser and saved right after they sign in. On an existing database, run `database/migrations/2026_11_04_design_drafts.sql` to add the drafts table.
- Database cart (guests too), merged into the account on login or registration.
- Checkout → Paystack → verified payment → order tracking (*Paid → Printing → Out for delivery → Delivered*).
- Casely Community wall: customers post photos, the admin approves them, and an approved post shows a reward code in the customer's account.
- Admin: dashboard (revenue, orders to fulfil, best sellers, low stock), orders with status updates, custom design approval queue (with print-file download), products with stock per phone, new phone models, community moderation.

## Run it locally

### What you need

- **PHP 8.1 or newer** with the `pdo_mysql`, `curl`, `fileinfo` and `mbstring` extensions. XAMPP and MAMP include all of them.
- **MySQL 8 or MariaDB 10.4+**.
- **A web server**: Apache from XAMPP or MAMP (recommended), or PHP's built-in server for a quick look.
- **Optional:** a free [Paystack](https://paystack.com) account, for its test keys, to try checkout.

### 1. Get the code

```bash
git clone https://github.com/jeromeadedze/caselygh-ecomm.git casely
```

With XAMPP, clone it into `htdocs` (for example `C:\xampp\htdocs\casely` or `/Applications/XAMPP/htdocs/casely`). With MAMP, clone it into `/Applications/MAMP/htdocs/casely`.

### 2. Create the database

1. Start MySQL (XAMPP or MAMP control panel) and open phpMyAdmin at `http://localhost/phpmyadmin`.
2. Create an empty database named `casely`, with collation `utf8mb4_unicode_ci`.
3. Select it, open **Import**, and import `database/finals_casely.sql`. This creates every table and loads the product catalogue, phone models and stock. Customers, orders and carts start empty.

From a terminal instead:

```bash
mysql -u root -p -e "CREATE DATABASE casely CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

```bash
mysql -u root -p casely < database/finals_casely.sql
```

You don't need the files in `database/migrations/`: `finals_casely.sql` already includes them. They only update an older copy of the database.

### 3. Add your settings

The two settings files hold passwords and keys, so git ignores them. Copy each template and fill it in:

```bash
cp core/db_cred.example.php core/db_cred.php
```

```bash
cp core/app_config.example.php core/app_config.php
```

- **`core/db_cred.php`**: the database host, name, user and password. XAMPP's default is user `root` with an empty password. MAMP uses `root` / `root` on port 8889, so set the host to `127.0.0.1;port=8889`.
- **`core/app_config.php`**:
  - Set `APP_URL` to the address you'll open the site at, with no trailing slash. For example `http://localhost/casely`, or `http://localhost:8000` with PHP's built-in server.
  - To try payments, paste your Paystack **test** keys (`sk_test_…` and `pk_test_…`) from *Paystack Dashboard › Settings › API Keys & Webhooks*. Without them the whole site still works, but checkout stops at the payment step.
  - To send emails (the welcome email and password reset links), make a free account at [brevo.com](https://www.brevo.com), verify a sender address under *Senders, Domains & Dedicated IPs*, then create a key under *SMTP & API › API keys*. Put the key in `BREVO_API_KEY` and the verified address in `MAIL_FROM`. Without a key, nothing is sent: the email's subject and link are written to the PHP error log instead, so you can still test password reset locally.
  - Set `APP_SECRET` to a long random string. It signs password reset links. Make one with `php -r "echo bin2hex(random_bytes(32));"`.

### 4. Let the site save photos

Customer photos and designs are saved under `uploads/`. The web server must be able to write there. On macOS or Linux:

```bash
chmod -R 775 uploads
```

If uploads still fail, sign in as admin and open `views/admin/upload_check.php`. It tests each upload folder and says what's wrong.

### 5. Start the site

- **XAMPP or MAMP:** start Apache, then open `http://localhost/casely` (MAMP: `http://localhost:8888/casely`).
- **PHP's built-in server:** run this from the project folder, then open `http://localhost:8000`:

  ```bash
  php -S localhost:8000
  ```

  The built-in server ignores `.htaccess`, so files in `uploads/private/` aren't protected from direct links. That's fine on your own machine, but use Apache anywhere else.

### 6. Make an admin account

1. On the site, click **Log in** and register a normal account.
2. In phpMyAdmin (SQL tab), make that account an admin:

   ```sql
   UPDATE finals_customer SET user_role = 1 WHERE customer_email = 'you@example.com';
   ```

3. Log out and back in. The **Admin** link appears in the header. From there you can add products and stock, approve designs and photos, move orders through each status, and set delivery areas and discount codes.

### 7. Try a test payment

With Paystack test keys in `core/app_config.php`:

1. Add a case to the cart and check out.
2. On Paystack's page, pay with one of the [test cards or test Mobile Money numbers](https://paystack.com/docs/payments/test-payments/).
3. You come back to the order receipt, marked **Paid**. In the admin Orders page you can then move it to Printing, Out for delivery and Delivered.

Paystack can't reach `localhost`, so its background webhook won't arrive locally. That doesn't block anything: the site also confirms each payment with Paystack when the customer returns. If a customer closes the tab before returning, open the order in the admin Orders page and use **Check payment**.

### Troubleshooting

| Problem | Fix |
| --- | --- |
| "Sorry, the store is unavailable right now" | The database login in `core/db_cred.php` is wrong, or MySQL isn't running. |
| Blank page or a missing-file error about `db_cred.php` or `app_config.php` | You skipped step 3. Copy both templates. |
| "Unable to save your photo" | The `uploads/` folders aren't writable (step 4). |
| Payment fails to start | Check the Paystack test keys and `APP_URL` in `core/app_config.php`. |
| No welcome or reset email arrives | Check `BREVO_API_KEY` and that `MAIL_FROM` is a verified sender in Brevo. Failures are written to the PHP error log. Also check the spam folder. |

## Project structure

| Folder | What's in it |
| --- | --- |
| `views/` | Pages (`views/admin/` for the admin area, `views/layout/` for shared parts) |
| `actions/` | Form and fetch handlers. Each checks the CSRF token, then calls a controller. |
| `controllers/` | Business rules: validation, stock, prices, order status, Paystack |
| `classes/` | Models: all the SQL, through prepared statements |
| `core/` | Sessions, login checks, CSRF, escaping, the database class and settings |
| `functions/` | Safe image upload helpers |
| `js/`, `css/` | Storefront scripts, the design studio, and styles |
| `database/` | `finals_casely.sql` (full database) and `migrations/` (updates for older copies) |
| `uploads/` | Customer photos and designs (`private/` is blocked from direct access) |

