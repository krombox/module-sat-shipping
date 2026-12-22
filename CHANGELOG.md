# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-22

### 🚀 Features

- SAT shipping carrier integration for Magento 2 with branch pickup and door courier delivery methods
- Dynamic real-time shipping rate calculation via the SAT API, fixed-price mode, and optional free shipping thresholds
- Configurable delivery payer (**Sender** or **Recipient**) with checkout messaging when paid on receipt
- Checkout integration with searchable SAT city selector, branch selector, and door address input
- Local database synchronization for SAT cities and branches via CLI (`bin/magento krombox:satshipping:sync`) and daily cron job
- SAT waybill creation and PDF shipping label generation (`100x100`, `80x60`, `40x100` mm) via Magento's standard shipment packaging flow
- Configurable product dimension attribute mapping (length, width, height) and automatic `UAH` currency conversion for non-UAH base currencies
- REST API endpoints for city/branch search and managing SAT shipping details on guest and logged-in quotes
