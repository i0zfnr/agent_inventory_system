# Agent Inventory System (AIS)

A Laravel 13 inventory, order, payment and agent-management system built for Admin, Staff and Agent workflows.

## Core modules

- Role-based authentication for Admin, Staff and Agent accounts
- Professional responsive dashboard with operational KPIs and charts
- Unified Agent management with profile/category/activity access
- Staff and agent category management
- Product and stock management with low-stock visibility
- Order processing, assignment, delivery status and tracking
- Payment confirmation, PayLater requests/approval and private proof storage
- Generated receipts and role-scoped reports
- Alerts/notifications, profile management and configurable appearance
- CSV agent import/export with unique temporary passwords and forced password change
- Responsive desktop/mobile sidebar, dark/light theme, security headers and login throttling

## Local setup (Laragon)

1. Put the project folder inside Laragon `www`.
2. Use PHP 8.3 or newer and enable the normal Laravel extensions, including PDO (PDO_MySQL for production), OpenSSL, Mbstring, XML/DOM, Intl, Ctype, Fileinfo and Tokenizer.
3. If `vendor` is missing, run `composer install`.
4. Copy `.env.example` to `.env` if no `.env` exists, then run `php artisan key:generate`.
5. Configure the database in `.env`. The packaged development copy includes a SQLite database for convenience; use MySQL/MariaDB for the client production deployment.
6. Run `php artisan migrate` (or `php artisan migrate --force` in production).
7. Run `php artisan storage:link` if public storage links are required for your hosting setup.
8. Start Laragon and open the application URL configured in `APP_URL`.

## Development demo account

The existing development database may contain the demo administrator created by the original seeder:

- Email: `admin@demo.local`
- Password: `Admin123!`

Change this password immediately. The professional upgrade supports forcing temporary/imported accounts to change their password before accessing protected modules.

## Production notes

Do not deploy the development `.env`, `.git` history, demo credentials, debug mode, or a local SQLite database as-is. Configure HTTPS, production database credentials, backups, mail/support settings, and file permissions first. See `CLIENT_DEPLOYMENT_CHECKLIST.md` before client handover.

## Modern Light UI update (2026-09-15)

This package includes the production AIS backend and database workflows from the professional v2 build, updated with the new modern light interface discussed for Admin, Staff and Agent workspaces.

### Added / updated in this build

- Light theme is now the default application appearance, with dark mode still available from the top bar or Settings.
- Notifications were removed from the sidebar and moved to the top-bar bell with a live unread badge.
- Separate functional Inventory page for Admin and Staff with search, low/out-of-stock filters and direct stock updates.
- Public Sign Up is now **Agent-only**.
- Staff accounts use a separate **Staff Account Setup** form containing Staff ID, full name, phone, email, password and password confirmation.
- Staff Account Setup requires a valid, active, one-time Staff ID created by Admin. The ID is validated server-side and becomes unusable after successful activation.
- Admin-only Staff ID management page for generating, creating and revoking onboarding IDs.
- Consultant management is now database-backed. Admin can create/edit/delete consultants and assign a consultant to Agent accounts.
- Agent dashboard shows the assigned consultant with direct WhatsApp/email actions when contact details are available.
- Updated Login and Sign Up screens plus redesigned Admin, Staff and Agent dashboards.
- Existing AIS functions remain available: products, images, stock, cart, favourites, orders, assignment/tracking, payments, proof review, PayLater, receipts, alerts, profiles, agent categories, reports, agent import/export and role-based access.

### Staff onboarding flow

1. Admin signs in and opens **Management → Staff IDs**.
2. Admin creates a one-time Staff ID and gives it to the intended staff member.
3. The staff member opens **Staff Account Setup** from the Login page.
4. In one form, the staff member enters the Staff ID, full name, phone, email, password and password confirmation.
5. AIS validates the ID on the server inside a database transaction.
6. A successful activation creates the Staff account and marks the Staff ID as **used**, preventing reuse.
7. On future logins, Staff simply selects **Staff** on Login and uses email + password.

Public Sign Up creates Agent accounts only. Admin accounts and consultant records are never created through public Sign Up.
