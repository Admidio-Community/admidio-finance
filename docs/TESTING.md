# Testing Finance

**English** · [Manual checklist (EN)](TESTING-MANUAL.md) · [Deutsche Prüfanleitung](PRUEFUNG.md)

## Safety

Use a disposable Admidio source checkout and an isolated database whose name contains a separate `test` token. Never connect these tests to a real club or reuse its member, bank or email data. Tests can delete all tables in the configured database. Use the local Mailpit SMTP and HTTP API so no email goes to real recipients. The integration workflow uses only ephemeral GitHub-hosted services and a dedicated test file path.

## Automated tests

Check out one of the two pinned core revisions from the [development guide](DEVELOPMENT.md), install its Composer development dependencies and copy the plugin to `plugins/finance`. Configure the core's `.env.test.example` for dedicated MariaDB or PostgreSQL services and Mailpit. The core checks its test environment before running destructive work:

```bash
composer install --prefer-dist --no-progress --no-interaction
php tests/bin/setup-test-env.php
vendor/bin/phpunit plugins/finance/tests/Unit --fail-on-warning --fail-on-risky --fail-on-skipped
vendor/bin/phpunit plugins/finance/tests/Integration --fail-on-warning --fail-on-risky --fail-on-skipped
```

Repeat integration for each database backend with its own credentials, never the production environment. View results in the repository's [Actions](https://github.com/Admidio-Community/admidio-finance/actions). An individual successful syntax or security check does not replace the complete test suite.

## SEPA schema

Finance writes `pain.008.001.08`. The files are checked against `pain.008.001.08_GBIC_5.xsd`, the schema of the German Banking Industry Committee for Appendix 3 of the DFÜ agreement. It allows less than the general ISO 20022 schema of the same version. The publisher reserves all rights, therefore the schema is not part of this repository. The script gets it from [ebics.de](https://www.ebics.de/de/datenformate/ergaenzende-dokumente) and compares its checksum:

```bash
python tools/fetch-sepa-schema.py /tmp/pain.008.001.08.xsd
FINANCE_SEPA_XSD=/tmp/pain.008.001.08.xsd vendor/bin/phpunit --no-configuration plugins/finance/tests/Schema
```

| Case | Result on 2026-12-31 |
| --- | --- |
| Single direct debit, several direct debits | valid |
| Debtor address, complete or only city and country (accounts outside of the European Economic Area, e.g. Switzerland) | valid |
| New mandate reference, new account at the same or another bank, both together | valid |
| With and without BIC, without purpose, replaced letters, longest possible texts | valid |
| Files with a deliberate mistake (5 cases) | rejected as expected |

Several sequence types do not occur: Finance marks every direct debit as recurring (RCUR). Accounts outside of the SEPA area are refused before a file is created. The schema only covers structure, lengths and permitted values. Whether a bank accepts the file needs a separate test with that bank.

## Manual acceptance scope

The detailed manual checklist is available in [English](TESTING-MANUAL.md) and [German](PRUEFUNG.md). This index and the translation do not claim that those steps have been executed. Record expected vs observed behavior and evidence for each category.

| Section | Scope |
| --- | --- |
| 1–3 | Admission with payer, email membership number and completing joining dates |
| 4–6 | Role checks, old-plugin tariff migration, mandate reference and purpose |
| 7–10 | Umbrella organizations, admission choices and reporting list |
| 11–12 | Module controls and financial year |
| 13–18 | Cash accounts, entries, receipts, transfers, voids, fees and custom receipt numbering |
| 19–21 | Bank statement import, allocation, name matching and retention |
| 22–26 | Cash audit, annual closing, notification, deputy role, handover, reports and audit package |
| 27–29 | Dashboard and sub-organizations, cash settlements |
| 30–34 | Open items, recurring drafts, expenses, donations, VAT/DATEV and menu |
| 35 | Responsive appearance, light/dark theme, keyboard access and readable labels |

For an upcoming release, additionally test clean install, upgrade from the supported previous version and backup/restore on both databases. Test permissions using ordinary finance users, bank-data users, auditors and administrators. Confirm that forbidden direct access is rejected and exports do not disclose full bank details to unauthorized users. Use sample data and bank test files only; real SEPA processing, actual DATEV import, legal validation and manual accessibility checks need separate evidence and approval.

## Record test results

For each execution record plugin and core revision, database engine/version, PHP version, commands, results, deviations and evidence links. Distinguish passed, failed, skipped and not tested. See [quality and release assurance](QUALITY.md).
