# Design and Data Analytics of a Housing Society Management System

Academic repository for the Amity Online BCA Semester 6 major project using the Torna Society Engine WordPress plugin.

## Purpose

This repository contains the supplied plugin source, a sanitized academic SQL export and synthetic datasets used to demonstrate housing-society administration, financial processing and dashboard analysis. The records are **SIMULATED DATA – CREATED FOR ACADEMIC ANALYSIS** and must not be interpreted as actual society transactions or resident information.

## Features represented by the supplied source

- Flat, owner and historical ownership management.
- Maintenance bills and bill components.
- Payment recording, allocations and advance balances.
- Expense categories and expense ledger records.
- Dashboard KPIs, reports, exports and analytical visualisations.
- CSV upload screens and validation-related workflows present in the supplied source.
- WordPress role and capability controls.

## Technology

- WordPress plugin written in PHP.
- MySQL/MariaDB through the WordPress database layer.
- Chart.js dashboard visualisations where included by the plugin.
- CSV-based synthetic data preparation.

## Repository structure

- plugin/torna-society-engine/ — Core WordPress application.
- database/torna.sql — Sanitized academic SQL export.
- data/ — Five synthetic CSV datasets and their documentation.
- sample-reports/ — Supplementary academic reports and a printable receipt.
- demo-website/ — Optional demonstration child theme, guided evaluation plugin, MU protection and configuration example.

## Optional demonstration website

The demonstration website components provide a public homepage and guided access to the core application. They are optional for using the core plugin. Install the core application first, then follow the [demonstration website instructions](demo-website/README.md) for dependencies, configuration, HTTPS and recovery. The repository contains no hosting configuration or private website backup.

## Installation overview

Install the contents of `plugin/torna-society-engine/` in a local WordPress installation under `wp-content/plugins/torna-society-engine/`. Review the plugin's WordPress and PHP requirements before activation. Use an isolated test database and back it up before importing any SQL.

## Database import

Import `database/torna.sql` only into a separate local academic test database. The export uses the WordPress table prefix present in the supplied SQL. Do not import it into a production or hosted society database without an independent review and backup.

## Synthetic datasets

The `data/` directory contains CSV files for:

- Flats.
- Owners.
- Ownership history.
- Payments.
- Expenses.

Validate headers, relationships, dates, amounts and importer rules before any import. The datasets are supplied for academic demonstration and are not survey data or verified financial records.

## Analytics

The project analyses maintenance demand, payment receipts, bill allocations, outstanding dues, collection efficiency, expense distribution, ownership segments, ageing and a simple pooled historical collection-ratio baseline. Payment receipts, bill-period demand and allocations are separate financial measures.

## Limitations

The project uses synthetic records, academic assumptions and a demonstration application. It is not a statutory accounting system, a bank reconciliation, a formal usability study, a security certification or evidence of actual Torna Society financial performance. The sanitized SQL intentionally excludes WordPress user and usermeta data; it is not a complete website backup.

No new license is added by this repository. Existing copyright and license notices in the supplied source remain authoritative.
