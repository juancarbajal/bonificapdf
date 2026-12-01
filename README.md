# Bonifica PDF

CLI tool that queries redeemed benefit orders for a given billing period (`YYYY-mm`), generates one PDF summary report per store, and emails each report as an attachment.

## How It Works

1. Connects to MySQL using the credentials in `config.php`.
2. Queries `orders` (with `status = 'used'`) joined with `suppliers` and `stores` for the requested `YYYY-mm` period.
3. Groups redemptions by store/document number (`<4-digit store_id><YYYYmm>`), calculating unit value (`subtotal`), IGV (18%), and total.
4. Renders:
   - Email body from `var/template/mail-001.tpl`
   - PDF report from `var/template/mail-001.pdf.tpl` saved to `var/pdf/<docNumber>.pdf`
5. Sends the email via SMTP (PHPMailer) to the store's email(s) (with `cc` and `reply` from `config.php`), unless `--dry-run` is enabled.
6. Writes execution logs to `var/log/mail-001-<YYYY-mm>.log`.

## Requirements

- **With Docker (recommended):** Docker & Docker Compose
- **Without Docker:**
  - PHP `>= 7.4` (configured for PHP 8.2 in Docker) with extensions: `pdo_mysql`, `mbstring`, `dom`, `xml`, `gd`
  - Composer
  - MySQL `5.7+`

## Configuration

Edit `config.php` before running:

- `database`: `host`, `name`, `user`, `pass` (use `host => 'db'` when using the included `docker-compose.yml`)
- `appInfo`: company metadata (`appCompanyName`, `appCompanyRuc`, `appCompanyAddress`, `appName`, `appPhone`, `appMail`, `appLogo`)
- `mail`: SMTP settings (`host`, `port`, `charset`, `from`, `nameFrom`, `reply`, `cc`, `password`)

## Setup

### Using Docker

```bash
docker compose build app
docker compose up -d db
```

### Local (without Docker)

```bash
composer install --no-dev --optimize-autoloader
chmod -R a+rw var/smarty var/pdf var/log
```

## Usage

```bash
php bin/mail-001.php <period YYYY-mm> [--dry-run]
```

### Arguments

- `<period YYYY-mm>` *(required)*: Billing period to process (e.g., `2026-11`).
- `--dry-run` *(optional)*: Generates PDFs in `var/pdf/` and logs without sending emails via SMTP.

### Examples

```bash
# Dry-run with Docker (generates PDFs only, no emails sent)
docker compose run --rm app php bin/mail-001.php 2026-11 --dry-run

# Production run with Docker (generates PDFs and sends emails)
docker compose run --rm app php bin/mail-001.php 2026-11

# Local PHP execution
php bin/mail-001.php 2026-11 --dry-run
```

## Output & Logs

- **Generated PDFs:** `var/pdf/<docNumber>.pdf`
- **Execution logs:** `var/log/mail-001-<YYYY-mm>.log`

## Expected Database Schema

`bin/mail-001.php` expects the following tables and columns:

- `orders`: `id`, `redeem_supplier_id`, `redeem_store_id`, `redeem_store_name`, `used_date`, `bonus_short_title`, `consultant_document_number`, `bonus_special_price`, `status`
- `suppliers`: `id`
- `stores`: `id`, `email`
