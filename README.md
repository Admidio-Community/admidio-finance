![Admidio Finance – membership fees and cashbook, with an illustrative fee list and cashbook without personal data](docs/images/banner.webp)

# Finance – plugin for Admidio

**English** · [Deutsch](README.de.md)

[![Admidio 6.0+](https://img.shields.io/badge/Admidio-6.0%2B-237887?style=flat-square&labelColor=555555)](https://www.admidio.org/)
[![PHP 8.2 or newer](https://img.shields.io/badge/PHP-8.2%2B-61659A?style=flat-square&labelColor=555555)](#requirements)
[![License GPL-2.0](https://img.shields.io/badge/License-GPL--2.0-20753A?style=flat-square&labelColor=555555)](LICENSE)

[![PHP syntax check](https://github.com/Admidio-Community/admidio-finance/actions/workflows/php-check.yml/badge.svg?branch=main)](https://github.com/Admidio-Community/admidio-finance/actions/workflows/php-check.yml)
[![Security scan](https://github.com/Admidio-Community/admidio-finance/actions/workflows/security-scan.yml/badge.svg?branch=main)](https://github.com/Admidio-Community/admidio-finance/actions/workflows/security-scan.yml)
[![Plugin tests](https://github.com/Admidio-Community/admidio-finance/actions/workflows/plugin-tests.yml/badge.svg?branch=main)](https://github.com/Admidio-Community/admidio-finance/actions/workflows/plugin-tests.yml)

Membership fees and cash book for clubs and associations that use [Admidio](https://www.admidio.org/): calculate fees from a tariff list, record payments, collect SEPA direct debits and keep the club's accounts.

> **Under development:** not approved for production use. Please try it in a test installation only.
> Part of the independent [Admidio Community](https://github.com/Admidio-Community). This is not an official project of the Admidio team.

## Project status

| Item | Details |
| --- | --- |
| Version | Version 0.4.77-dev.1 |
| Plugin ID and folder | `finance` |
| Name in the menu | Finance |
| Interface languages | English, German (informal and formal) |
| Changes | [CHANGELOG.md](CHANGELOG.md) |
| CI | [Workflow runs](https://github.com/Admidio-Community/admidio-finance/actions) |

The native CI badges describe the corresponding workflows on `main`; they do not certify production readiness or guarantee security.

## Contents

[Features](#features) · [Limitations](#limitations) · [Requirements](#requirements) · [Installation](#installation) · [Documentation](#documentation) · [Security](#security) · [For developers](#for-developers) · [Contributing](#contributing) · [License](#license)

## Features

Always included are tariffs, fees, fee analysis, new members and membership numbers. Administrators switch on everything else as a module.

| Area | What it does |
| --- | --- |
| Tariffs and fees | Fixed amounts, percentages, amount × profile field and tiers within a family. Conditions by role, age and family. Preview, repeatable fee run and closing of years |
| Members | Complete missing details of new members, assign membership numbers |
| Payments | Record payments, part payments and chargebacks, see open amounts |
| Direct debit | Bank details, mandates and a SEPA file (pain.008.001.08) that the club submits to its bank |
| Payment requests | E-mails to members who pay by bank transfer |
| Umbrella organizations | Additional memberships with their own levels, numbers and reporting lists |
| Cash book | Accounts, bookings with receipts, bank statements (CAMT.053 and CSV), month-end and year-end closing, cash audit, reports. Optional: open items, donations, VAT and DATEV export |
| Lists | Fees, payments and collections as Excel or CSV |

## Limitations

- The cash book is built but not yet fully tested. The pictures in the banner show sample data.
- There is no connection to a bank. The club submits the SEPA file itself.
- It does not issue invoices for tax purposes and has no reminder levels or reminder fees.
- Donation receipts, VAT and DATEV export follow German rules.

**Built, but not checked externally.** Have these parts checked by the party named here before you rely on them:

| Part | Status | To be checked by |
| --- | --- | --- |
| DATEV export | No file has been imported into DATEV yet | Accountant |
| Donation receipt | Not reviewed by anyone outside the project yet | Tax authority or tax adviser |
| VAT | Not reviewed by anyone outside the project yet | Tax adviser |
| SEPA file | Follows the [schema of the German Banking Industry Committee](docs/TESTING.md#sepa-schema). No bank has accepted one yet | Bank |

**Servers with nginx:** Finance stores receipts in the folder `adm_my_files` of Admidio. Apache blocks it with the file `.htaccess`, nginx ignores this file. There you have to block access to `adm_my_files` in the server configuration yourself. Check this with the address of a test file in this folder. The address of the folder alone is not enough, because nginx normally refuses it without a block as well.

## Requirements

- Admidio 6, from version 6.0. The automated tests run with 6.0.0 Beta 3 and a development state of 6.1. Earlier versions are not supported.
- PHP 8.2 or newer
- PostgreSQL or MariaDB

## Installation

Only in a test installation, and with a backup.

1. Copy the contents of this repository into the folder `plugins/finance` of your Admidio installation.
2. Enable the plugin in the plugin manager.
3. In the preferences of Finance, choose the roles and rules. Anyone who has one of these roles sees the calculated fees of all members.
4. In Finance, open the gear icon and then the page for families and joining. Create the relationship type for payers and create or choose the profile field for the joining date.
5. Behind the same gear icon, switch on the modules your club needs.
6. In the profile of everyone who does not pay for themselves, add the relationship to the person who pays.

**Disabling** keeps all data. **Removing** the plugin deletes everything it has stored in the database, for all organizations: tariff lists, fees, payments, collections, closed years, umbrella organizations and the **complete cash book**. The relationship type and the relationships stay in Admidio.

## Documentation

The following documentation is available; detailed historical planning documents remain in German until their translations are reviewed:

- [English user guide](docs/GUIDE.md) · [Detailed German guide](docs/ANLEITUNG.md)
- [Migration overview](docs/MIGRATION.md) · [Detailed German migration guide](docs/UMSTIEG-MITGLIEDSBEITRAG.md)
- [Automated testing guide](docs/TESTING.md) · Manual checklist [English](docs/TESTING-MANUAL.md) / [Deutsch](docs/PRUEFUNG.md)
- [Open questions and decisions](docs/OFFENE-FRAGEN.md) (German historical record)
- [Documentation index and translation status](docs/INDEX.md)

## Security

Finance works with personal data and bank details. On the direct debit pages, only people who may manage bank details see the full IBANs of members. Please report vulnerabilities privately as described in [SECURITY.md](SECURITY.md), never in a public issue.

## For developers

| Folder | Contents |
| --- | --- |
| `src/` | Classes, namespace `AdmidioPlugin\Finance` |
| `modules/` | Entry page of the plugin |
| `templates/` | Smarty templates |
| `languages/` | Texts in `en.xml`, `de.xml` (informal) and `de-DE.xml` (formal) |
| `db_scripts/` | Installation, update and removal of the tables |
| `tests/` | Unit and integration tests |
| `docs/` | Documentation and banners |

The tests run in the test environment of Admidio. The plugin has to be in `plugins/finance` of an Admidio source tree with its development packages:

```bash
vendor/bin/phpunit plugins/finance/tests/Unit
vendor/bin/phpunit plugins/finance/tests/Integration
```

The integration tests need their own test database, see `.env.test.example` of Admidio. **They delete all tables in this database.** All test data is invented.

Versioning, automated checks and packaging are described in the [development guide](docs/DEVELOPMENT.md). For the automated test scope, database isolation and release gates, see [Quality and release assurance](docs/QUALITY.md).

## Contributing

Report bugs and ideas as an issue in this repository or send a pull request. Please keep both READMEs and all three language files aligned, add tests for changed calculations and use invented data only.

## License

GNU General Public License, version 2. See [LICENSE](LICENSE).
