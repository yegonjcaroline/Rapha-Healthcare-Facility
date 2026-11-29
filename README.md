# Rapha Healthcare Facility

Independent PHP and MySQL application. PHPMailer is installed through Composer.

## Local setup
1. Start MySQL in XAMPP.
2. Import database.sql for a new database. If the database was already imported, select rapha_healthcare in phpMyAdmin and import database_migration_booking_fee.sql.
3. Edit .env with database, SMTP and gateway settings. A blank DB_PASSWORD is common for a fresh local XAMPP setup.
4. Create the first administrator at setup_admin.php, then delete that file.
5. From PowerShell run:
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\RaphaHealthcare
6. Open http://127.0.0.1:8000.

Patients pay a KES 5 fee per appointment request. A request is sent to the doctor only after Paystack verification or a successful M-Pesa callback. M-Pesa callbacks need a public HTTPS URL from ngrok ending in /actions/mpesa-callback.php.

The Tailwind browser CDN is for development. Replace sample facility contact/location details before presenting.