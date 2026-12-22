<p align="center">
    <a href="https://www.sat.ua/">
        <img src="view/adminhtml/web/images/sat-logo-full.svg" alt="SAT Logistics" width="220" height="56">
    </a>
</p>

<p align="center">
    <a href="https://magento.com/"><img src="https://img.shields.io/badge/Magento-2.4.6%20%E2%80%93%202.4.9-orange.svg?style=flat-square" alt="Magento 2.4 Compatibility"></a>
    <a href="https://php.net/"><img src="https://img.shields.io/badge/PHP-%3E%3D8.2%20%3C8.6-777BB4.svg?style=flat-square" alt="PHP"></a>
    <a href="https://github.com/krombox/module-sat-shipping/tags"><img src="https://img.shields.io/github/tag/krombox/module-sat-shipping.svg?style=flat-square" alt="Latest Version"></a>
    <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square" alt="Software License"></a>
</p>

# SAT Shipping for Magento 2

**English** | [Українська](README.uk.md)

Magento 2 shipping carrier integration for [SAT](https://www.sat.ua/) delivery in Ukraine.

![Checkout SAT Shipping](docs/images/checkout.png)

### Key Features

- **Delivery methods:** branch pickup and door-to-door / branch-to-door courier delivery (dispatch from either a SAT branch or your door address).
- **Flexible pricing:** dynamic real-time rate calculation via the SAT API or fixed-price mode per method, plus optional free shipping thresholds (based on subtotal after discounts).
- **Delivery payer options:** bill shipping to the **Sender** (added to order totals) or **Recipient** (displays `0.00` at checkout with a "delivery paid on receipt" note).
- **Checkout integration:** searchable SAT city selector, branch selector, and door address input synchronized with the customer's shipping address (no postal code required).
- **Local directory sync:** cities and branches are cached in local database tables and refreshed via CLI command or a daily cron job.
- **Waybills & labels:** creates SAT waybills and fetches shipping labels directly through Magento's standard shipment flow.

## Requirements

- **PHP:** `>= 8.2 < 8.6`
- **Magento:** 2.4.6+
- **Currency:** If your store base currency is not `UAH`, configure a currency conversion rate for `UAH`
- **SAT API key:** Required for Production mode (available at [cabinet.sat.ua](https://cabinet.sat.ua/))

## Installation

```bash
composer require krombox/module-sat-shipping
bin/magento module:enable Krombox_SatShipping
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f
bin/magento cache:flush
```

## Directory Synchronization

Populate the local SAT cities and branches tables:

```bash
bin/magento krombox:satshipping:sync
```

When **Enable Scheduled Directory Sync** is enabled in the configuration, the `krombox_satshipping_sync_directory` cron job runs daily at **03:00** (`0 3 * * *`).

## Configuration

Navigate to **Stores > Configuration > Sales > Delivery Methods > SAT** in the Magento Admin:

1. **API & Directory Sync** — choose **Mode** (`Sandbox` or `Production`), enter your **API Key** (required in Production; optional in Sandbox), and select **Delivery Payer** and **Shipping Label Size** (`100x100`, `80x60`, or `40x100` mm). Run `bin/magento krombox:satshipping:sync` after switching modes.
2. **Sender Settings** — choose **Send From** (`Branch` or `Door Delivery`), select **Sender City** (required), and set **Sender Branch** (when dispatching from a branch) or **Sender Address** (when using courier pickup).
3. **Branch / Door Delivery Methods** — enable the desired delivery methods and configure dynamic or fixed pricing.

<!-- ![SAT Shipping Configuration](docs/images/admin-config.png) -->

## Creating Waybills & Shipping Labels

SAT waybills and PDF labels are created through Magento's standard shipment packaging flow (**Sales > Orders > [Order] > Ship > Create Shipping Label**).

Before generating a waybill, make sure the following prerequisites are configured:

1. **Magento Store Information** (**Stores > Configuration > General > Store Information**)
   - **Store Name**
   - **Store Phone Number**
2. **Magento Shipping Origin** (**Stores > Configuration > Sales > Shipping Settings > Origin**)
   - **Country**
   - **ZIP/Postal Code**
   - **City**
   - **Street Address** (Line 1)
3. **Admin User**
   - The admin account creating the shipment must have **First Name** and **Last Name** set.
4. **Currency** (required if your store base currency or order currency is not `UAH`)
   - **Stores > Configuration > General > Currency Setup > Currency Options**: add **Ukrainian Hryvnia (`UAH`)** to **Allowed Currencies**.
   - **Stores > Currency > Currency Rates**: set a conversion rate between your store/order currency and `UAH` (used to convert declared value to `UAH`).

> **Note:** If Store Information, Shipping Origin, or the Admin User's first/last name is empty, Magento blocks label generation before calling SAT with: *"Shipping labels can't be created. Verify that the store information and settings are complete and try again."*

### Dimensions, Rate Calculation & Packaging

- **Checkout rate calculation:**
  - When product dimension attributes (**Length / Width / Height**) are mapped in configuration, each shippable item with dimensions is sent as a separate cargo unit per quantity (up to 50 units per cart). Items without dimensions are combined into a single weight-only unit.
  - When no dimension attributes are configured (or the 50-unit cap is exceeded), the entire cart is calculated as a single weight-only unit.
- **Waybill creation:**
  - Each Magento package created in the **Create Packages** popup generates its own SAT waybill (ТТН) and label PDF.
  - **Popup dimensions entered (`Length × Width × Height`):** the entire package is sent as **1 cargo unit** (1 barcode) using the entered box dimensions, total package weight, and total declared value—overriding individual product dimensions.
  - **Popup dimensions left empty:** the package uses the same per-item product dimension logic as checkout rate calculation, producing **1 barcode per cargo unit** on that waybill (matching the checkout rate quote).

## Current Limitations

- Only standard parcels (**`Базовый`**) are currently supported.

## License

This module is licensed under the MIT License. See [LICENSE](LICENSE) for details.
