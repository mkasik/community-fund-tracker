# Community Fund Tracker

A self-hosted donation and expense tracker for community funds (mosque committees, Eid funds, neighborhood collections) — built with vanilla PHP. Every fund's balance is computed live from its donation and expense ledger, and a public page lets anyone verify the numbers without logging in.

## Features

- **Multi-fund tracking** — run several funds (e.g. Mosque Fund, Eid Fund) side by side, each with its own target amount and status
- **Donations & expenses ledger** — every entry tied to a fund, donor, category, date, and optional note
- **Live balance calculation** — balance = total donated − total spent, computed on read, never out of sync
- **Public transparency page** (`/public.php`) — no login required; shows fund balances, progress toward targets, and recent donation/expense activity (donor phone numbers excluded)
- **Role-based auth** — Admin and Viewer roles with session-based access control
- **Reports** — 12-month donations-vs-expenses chart and a fund-wise summary table
- **User management** — admin-only user administration

## Tech Stack

- PHP (PDO, prepared statements)
- MySQL
- Bootstrap 5
- Chart.js
- Vanilla JS (AJAX, JSON endpoints under `/ajax`)

## Architecture

Same flat-file, framework-free pattern as this author's other tools ([Asset Manager](https://github.com/mkasik/asset-manager), [Pond Manager](https://github.com/mkasik/pond-manager)): pages render server-side PHP and talk to `/ajax/*.php` endpoints for mutations. Each AJAX endpoint accepts a POST JSON body and returns a `{ success, message, data }` envelope. Create/edit happens in Bootstrap modals — no separate create/edit pages.

```
├── ajax/            # JSON API endpoints (funds, donations, expenses, users)
├── assets/          # CSS/JS
├── includes/        # shared layout partials
├── config.php       # DB + site config (reads from env, falls back to local defaults)
├── db.php           # PDO connection singleton
├── functions.php    # shared helpers, incl. fundBalance()
├── install.php      # one-time DB installer (creates tables + first admin)
├── auth.php / login.php / logout.php
├── dashboard.php / funds.php / donations.php / expenses.php / reports.php / users.php
├── public.php        # public, no-login transparency page
```

## Setup

1. Create a MySQL database.
2. Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` as environment variables (or edit the defaults in `config.php`).
3. Visit `install.php` once to create the schema and your first admin account, then delete or rename it.
4. Share the `/public.php` link with donors for full transparency.

## Screenshots

_Dashboard, fund balances, and the public transparency page — add screenshots here._
