# Torna Society Engine — Academic Synthetic Data Package

All files in this folder are **SIMULATED DATA – CREATED FOR ACADEMIC ANALYSIS** or archival snapshots of the local synthetic project database. They are not society survey data, actual financial records or production data.

## Contents and status

| Folder/file | Rows | Status |
|---|---:|---|
| `flats/synthetic-flats.csv` | 322 | Archival database snapshot; do not re-import |
| `owners/synthetic-owners.csv` | 151 | Archival database snapshot; do not re-import |
| `ownership/synthetic-ownership.csv` | 472 | Archival history snapshot; do not re-import |
| `payments/synthetic-payments.csv` | 10,562 | Copied unchanged from `synthetic-payments-preview/synthetic-payments.csv`; already imported |
| `expenses/synthetic-expenses.csv` | 321 | Copied unchanged from `synthetic-expenses-preview-v2/synthetic-expenses.csv`; already imported |

## Importer formats

- Flats: `flat_number,floor_number,flat_type,occupancy_status,society_billing_start_date`
- Owners: `owner_name,owner_type,email,mobile`
- Ownership: `flat_number,owner_email,possession_date,billing_start_date`
- Payments: `flat_number,payer_type,payment_date,amount,payment_mode,reference_no,notes`
- Expenses: `category_code,expense_date,amount,payment_mode,reference_no,description,recorded_by_email`

Dates use strict zero-padded `Y-m-d` where present. Payment and expense amounts are positive decimals. Accepted payment modes are `cash`, `cheque`, `upi`, `bank_transfer`; payer types are `owner` and `tenant`; flat types are `normal` and `refugee`; occupancy values are `self_occupied`, `rented` and `empty`.

## Validation summary

All five files have the exact importer header order, valid CSV parsing, UTF-8-compatible content, no required-field failures, no invalid enums and no duplicate keys under the inspected importer rules. Payments and expenses have zero date failures, positive amounts and zero duplicate keys. Flats and owners have zero duplicate identifiers. Ownership rows resolve to the database-derived flat/owner relationships.

The ownership table has no historical `billing_start_date` column. The archival CSV therefore repeats the flat's current `society_billing_start_date` for the required importer column; historical billing-start dates cannot be reconstructed from this schema. This file must not be re-imported.

## Source and re-import warning

Payments were copied from `G:\Wordpress plugin developement\Major Project\02-Working-Plugin\synthetic-payments-preview\synthetic-payments.csv` and expenses from `G:\Wordpress plugin developement\Major Project\02-Working-Plugin\synthetic-expenses-preview-v2\synthetic-expenses.csv`; SHA-256 hashes match the originals. Flats, owners and ownership were exported from the local `torna_import_test` database with prefix `31_`.

Do not upload any of the five files as a convenience restore. Flats, owners and ownership already exist; re-importing them can trigger duplicate failures, create users or alter ownership history. Payments and expenses are already imported and re-importing them can trigger duplicate detection or duplicate financial records.

See `docs/SYNTHETIC-DATA-PACKAGE-REPORT.md` for detailed validation and limitations.
