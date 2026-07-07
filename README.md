# Stock Performance Dashboard

A small web app for exploring how a set of stocks performed over a period. You log in, upload a CSV of daily prices, and the app shows you the five best performers on a chart plus a full, sortable breakdown of every stock.

It was built as a focused exercise, so the emphasis is on clear structure, honest validation, and code that's easy to follow rather than on breadth of features.

## What it does

- **Log in** through an admin panel (Filament).
- **Upload a CSV** of stock prices from the dashboard.
- **Validation happens before anything is stored** — the file's columns are checked, and any malformed rows are skipped and reported back to you (the good rows still import).
- **See the top 5 performers** on a bar chart.
- **Dig into the details** in a table beneath the chart: every stock ranked best-to-worst, with sorting, a search box, a gainers/losers filter, and pagination.

### How "performance" is measured

A stock's performance is its **percentage return** over the period:

```
((last price − first price) / first price) × 100
```

"First" and "last" are chosen by date, not by row order. Percentage return is used deliberately instead of the raw shilling change so that a stock trading at 14 and one trading at 310 are compared on equal footing — a 10% move means the same thing for both.

## The CSV format

The file needs three columns. Column order doesn't matter, but the headers must be named exactly:

| Column  | Example        | Notes                          |
| ------- | -------------- | ------------------------------ |
| `stock` | `Safaricom`    | The company name               |
| `price` | `27.65`        | A non-negative number          |
| `date`  | `2019-01-31`   | `YYYY-MM-DD`                    |

```csv
stock,price,date
Safaricom,25.50,2019-01-02
Safaricom,27.00,2019-01-31
KCB Bank,38.00,2019-01-02
```

Rows with a missing company name, a non-numeric price, or a date in the wrong format are skipped. Re-uploading a file replaces the previous data, so imports are safe to repeat.

## How it's put together

The interesting logic lives in plain PHP services, kept away from the UI so it can be tested on its own.

```
app/
├── Models/
│   ├── StockPrice.php          # Raw imported prices (the source of truth)
│   └── StockPerformance.php    # Precomputed per-stock summary (a read model)
├── Services/
│   ├── StockImportService.php       # Reads, validates and stores the CSV
│   ├── StockPerformanceService.php  # Rebuilds the performance summary
│   ├── Data/                        # Small value objects (import result, skipped rows)
│   └── Exceptions/                  # Import-level failures
└── Filament/
    ├── Pages/StockDashboard.php     # Upload action + the breakdown table
    └── Widgets/TopPerformersChart.php
```

A couple of decisions worth calling out:

- **The import service never throws on a bad row.** Structural problems (an unreadable file, a missing column) stop the import; individual bad rows are collected and reported instead. That keeps a single typo from sinking an otherwise good file.
- **Performance is computed once, at import time, and stored** in its own `stock_performances` table. The dashboard then reads a small, indexed table instead of re-crunching every price on each page load. It keeps the raw prices as the single source of truth and makes sorting, filtering, and pagination cheap and straightforward.

## Getting it running

### Requirements

- PHP 8.3+
- Composer
- MySQL (or MariaDB)
- Node.js 20+ and npm

### Setup

```bash
# 1. Install PHP dependencies
composer install

# 2. Create your environment file and app key
cp .env.example .env
php artisan key:generate

# 3. Create a MySQL database, then set the connection details in .env
#    DB_DATABASE=wizglobal_stock_app
#    DB_USERNAME=root
#    DB_PASSWORD=

# 4. Create the tables and seed the demo login
php artisan migrate --seed

# 5. Build the front-end assets
npm install
npm run build
```

### Log in

The seeder creates a ready-to-use account:

| Email                   | Password   |
| ----------------------- | ---------- |
| `reviewer@example.com`  | `password` |

Prefer your own account instead? Run `php artisan make:filament-user`.

### Start the app

```bash
php artisan serve
```

Then open **http://localhost:8000/admin** and sign in with the account above.

> Using [Laravel Herd](https://herd.laravel.com)? The project is already served at `http://wizglobal-stock-app.test/admin` — you can skip `php artisan serve`.

### Using it

1. Sign in.
2. Open **Stock Performance** from the sidebar.
3. Click **Upload prices CSV** and choose your file.
4. The chart and breakdown table appear once the import finishes.

## Running the tests

The service logic and the page are covered by a Pest test suite.

```bash
php artisan test
```

The tests run against an in-memory SQLite database, so they don't touch your MySQL data and need no extra setup.

## Notes and next steps

- Imports run synchronously, which is perfectly fine for files of this size. For much larger uploads I'd move the work to a queued job and report progress back to the user, rather than holding the request open.
- The performance summary is rebuilt on every import. If prices were ever updated through other means, that rebuild would be the single place to trigger.

## Tech stack

Laravel 13 · Filament 5 · Livewire 4 · MySQL · Tailwind CSS 4 · Pest 4
