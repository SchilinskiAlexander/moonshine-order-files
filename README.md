# moonshine-order-files

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Order files for the MoonShine shop (`schilinskialexander/moonshine-shop`), MoonShine v5 / Laravel 13.

Finished files are attached to the order in the admin, and the customer downloads them via a protected link.

![moonshine-order-files: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-order-files/main/docs/images/order-files.png)

## Features

- “Order files” section in the order view in the admin (upload, delete, download counter)
- Files are stored on a non-public disk (default `local`, folder `order-files`)
- Download at `/download/{order key}/{file}`, only with the secret order key, rate-limited
- Optional: download only after payment has been received, maximum number of downloads, expiry after X days
- Download links in the “order completed” email (design finished)
- List of the files on the order page and in the customer account

The integration with the shop uses its extension points `OrderAdminExtension`, `MailSectionProvider` and `order_view_partials`. The order model has the relation `designFiles()`.

## Proof

For orders in which a line item has the `proof_required` flag (e.g. the surcharge option “with proof” from `moonshine-product-options`).

1. When the order is placed, version 1 “In preparation” is created (listener on `OrderPlaced`).
2. Admin, order view → “Proof”: upload PDF, PNG, JPG or SVG (several possible, type detected from the content) or “Generate from design”, optionally with a message, and send. The customer receives an email with a link.
3. The customer opens `korrektur/{order key}` in the shop of the order, approves (with confirmation) or describes changes. The operator receives an email (`proofs.notify_address`, otherwise `moonshine-shop.mail.admin_address`).
4. After a change request the admin sends a new version. “Approved” is final.

Every step is recorded as a note on the order. Order confirmation and customer account show the current state with a link. Admin, Sales → “Proofs” lists the current version per order with a status filter. The menu item shows the number of proofs on which the operator has to act.

Files are stored on the private disk (`proofs.directory`, default `order-proofs`) and are only delivered with the order key (customer) or the MoonShine login (admin), with `nosniff` and a sandbox CSP.

Further sources for “Generate from design” register `Contracts\ProofGenerator` with the tag `ProofGenerator::TAG`; `moonshine-product-designer` does this automatically.

## Installation

```bash
composer require schilinskialexander/moonshine-order-files
php artisan migrate
```

The ServiceProvider is detected automatically (package discovery).

### Configuration

```bash
php artisan vendor:publish --tag=moonshine-order-files-config
php artisan vendor:publish --tag=moonshine-order-files-lang
```

| Key | Default | Meaning |
|---|---|---|
| `disk` | `local` (`ORDER_FILES_DISK`) | Storage location, not public |
| `directory` | `order-files` | Folder on the disk |
| `require_paid` | `true` | Download only after payment has been received |
| `max_downloads` | `null` | Maximum downloads per file |
| `expires_after_days` | `null` | Validity in days from upload |
| `allowed_extensions` | zip, png, psd, … | Allowed file extensions |
| `max_size_kb` | `204800` | Maximum file size (also mind `upload_max_filesize` in PHP) |
| `proofs.directory` | `order-proofs` | Folder for the proofs |
| `proofs.max_size_kb` | `20480` | Maximum size per proof file |
| `proofs.notify_address` | `null` (`ORDER_PROOFS_NOTIFY_EMAIL`) | Recipient of the customer's replies, empty = shop address |

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Downloads only in the customer account

`'account_only' => true`: download only when logged in and only for the customer account of the order (otherwise login first, then on to the download). The “your order is ready” email and the order page without login link to the order in the account instead of the files (`OrderFile::accountUrl()`).

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | required |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable) | Translatable fields, slugs and locale prefixes for MoonShine | required |
| [moonshine-product-designer](https://github.com/SchilinskiAlexander/moonshine-product-designer) | Product designer: templates, customer designs and logo uploads | optional integration |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
