# AIS Client Deployment Checklist

Use this checklist before the Agent Inventory System is handed to the client.

## 1. Server requirements

- PHP 8.3+
- MySQL or MariaDB recommended for production
- HTTPS/SSL enabled
- PHP extensions required by Laravel and the test stack: PDO/PDO_MySQL, OpenSSL, Mbstring, XML, DOM, Intl, Ctype, Fileinfo, Tokenizer and JSON support
- Writable `storage/` and `bootstrap/cache/`

## 2. Production environment

Create a production `.env` and verify at minimum:

```env
APP_NAME="Agent Inventory System"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_database_user
DB_PASSWORD=use-a-strong-private-password

CONSULTANT_NAME="Your Consultant Name"
CONSULTANT_WHATSAPP="60XXXXXXXXX"
```

Never commit or share the production `.env` publicly.

## 3. Install and migrate

From the production project directory:

```bash
composer install --no-dev --optimize-autoloader
# Fresh installations only: generate APP_KEY once
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

If `APP_KEY` already exists and the system contains encrypted production data, do **not** regenerate it during an update.

## 4. Accounts and security

- Change/remove all development or demo credentials before handover.
- Use a unique administrator password and individual Staff accounts.
- Do not share one Staff/Admin login between multiple people.
- Verify inactive users cannot sign in.
- Confirm imported Agents are required to replace temporary passwords.
- Confirm login rate limiting and role access behave correctly.
- Keep payment proof files private and test access using the correct roles.

## 5. Business configuration

- Add the real Agent Categories.
- Import/create real Agents and Staff.
- Verify product SKU, price, stock and status data.
- Configure the real support/consultant WhatsApp number in `.env`.
- Confirm order statuses, PayLater approval flow, payment confirmation and receipt generation match the client's real process.

## 6. Backups and operations

Before every update:

- Back up the database.
- Back up uploaded files/payment proof files.
- Keep at least one off-server backup.
- Test database restore at least once before final handover.

Set a regular automated backup schedule on the production host.

## 7. Final acceptance test

Test these workflows using separate Admin, Staff and Agent accounts:

1. Login/logout and inactive-account rejection.
2. Agent create/import, profile update, category assignment and temporary-password change.
3. Product create/edit, stock changes and low-stock visibility.
4. Agent cart/order creation and stock deduction.
5. Staff/Admin order assignment and status updates.
6. PayLater request, approval/rejection and due date.
7. Payment proof submission, confirmation/rejection and receipt access.
8. Alerts, reports and agent activity history.
9. Desktop, tablet and phone navigation.
10. Backup and restore procedure.

## 8. Recommended production commands after an update

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

Run the full automated test suite in an environment with the required PHP extensions before each client release.
