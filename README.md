# Rapha Healthcare Facility

Rapha Healthcare is a PHP and MySQL healthcare facility management application. It includes a public website, patient and doctor workspaces, an administrator dashboard, email notifications, and test-mode payment integrations for Paystack and M-Pesa Daraja.

## Requirements

- Windows with XAMPP (Apache and MySQL)
- PHP 8.1 or newer with PDO MySQL and cURL enabled
- Composer
- A modern browser
- Optional for integrations: SMTP account, Paystack test keys, Safaricom Daraja sandbox credentials, and ngrok for an HTTPS M-Pesa callback

## Installation on XAMPP

1. Place the project folder at `D:\RaphaHealthcare` (or adjust the commands below to match its location).
2. Open the XAMPP Control Panel and start **MySQL**. Apache is not required for the built-in PHP development server below.
3. Open Command Prompt and install the PHP dependencies:

   ```bat
   cd /d D:\RaphaHealthcare
   composer install
   ```

4. In phpMyAdmin, use **Import** to import `database.sql`. This creates the `rapha_healthcare` database and its tables and sample services.
5. Copy `.env.example` to `.env` in the project root. In Command Prompt:

   ```bat
   copy .env.example .env
   ```

6. Open `.env` in a text editor and set the local database values. A fresh XAMPP MySQL installation commonly uses `DB_USER=root` and a blank `DB_PASSWORD`; if you set a MySQL password, enter it there. Keep `.env` private and do not commit it.
7. Start the PHP development server:

   ```bat
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\RaphaHealthcare
   ```

8. Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser. Keep the Command Prompt window open while using the site.

## First administrator account

1. Register a patient account from the website and note the email address you used.
2. In phpMyAdmin, select the `rapha_healthcare` database and open the **SQL** tab.
3. Run the following query after replacing the sample email with the account email:

   ```sql
   UPDATE users
   SET role_id = (SELECT id FROM roles WHERE name = 'admin')
   WHERE email = 'admin@example.com';
   ```

4. Log out and sign back in with that account. It will now open the administrator dashboard.

## Doctor accounts

After signing in as an administrator, use the **Add doctor** form in the admin dashboard. Enter the doctor's name, email, specialty, and a temporary password of at least eight characters. Share the temporary password privately with the doctor.

## Email setup (optional)

Set `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USERNAME`, `SMTP_PASSWORD`, and `MAIL_FROM_ADDRESS` in `.env`. For Gmail, use an App Password rather than your normal account password. Registration and appointment/payment events attempt to send notifications when SMTP is configured. If SMTP is blank, the rest of the app can still be used; email delivery is skipped and the issue is written to the PHP error log.

## Payments (test environments)

Patients pay the configured KES 5 appointment booking fee. An appointment moves to the doctor for review only after the backend verifies a successful payment.

### Paystack

Set `PAYSTACK_SECRET_KEY` in `.env` to a Paystack **test-mode secret key**. The backend verifies the transaction before recording it as successful. Do not put secret keys in frontend code or commit them.

### M-Pesa Daraja

Set the Daraja **sandbox** consumer key, consumer secret, shortcode and passkey in `.env`; set `MPESA_ENV=sandbox`. Expose the local app through an HTTPS tunnel such as ngrok, then set `MPESA_CALLBACK_URL` to the public HTTPS address ending in `/actions/mpesa-callback.php`. The callback endpoint must be reachable for Daraja to deliver the STK Push result. Do not use live payment credentials for a class demo.

## Existing database upgrade

Only if you imported an older version of `database.sql` before the invoice table was added, select `rapha_healthcare` in phpMyAdmin and import `database_migration_booking_fee.sql`. A fresh install should import the current `database.sql` only.

## Security and configuration notes

- `.env` contains private database and service credentials and is excluded from Git by `.gitignore`.
- `.env.example` contains placeholders only. Copy it to `.env` and fill in local values.
- `vendor/` is installed locally using Composer and is excluded from Git.
- Use test credentials for Paystack and Daraja while developing.
- The Tailwind CSS browser CDN is used for the course demonstration; a production deployment should build and serve compiled CSS locally.
- Replace facility contact/location details and verify all sample content before presenting or deploying.
