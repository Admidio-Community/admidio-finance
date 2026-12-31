# Development

**English** · [Deutsch](ENTWICKLUNG.md)

## Working principles

- Source code and technical identifiers are in English. Project documentation is provided in English and German; interface texts belong in the three language files. Official German forms and formats such as DATEV are exceptions.
- Use only fictional data in examples and tests. Never use actual member data, bank details or passwords.
- Work on an isolated branch; submit changes for review. Do not tag or publish a release before the project leads approve it.

## Versioning

During development increase the patch number with the suffix `-dev.1` (for example 0.4.65-dev.1 to 0.4.66-dev.1) for changes to the plugin. A higher minor version or 1.0 requires the project leads' approval. Never decrease a plugin version. DB changes use the next step number in the current minor version's update file, currently `db_scripts/update_0_4.xml`. Documentation and CI-only changes do not change the installable plugin version.

Keep the version in `plugin.json`, both READMEs and both changelogs aligned. The English changelog is the primary release text; the German changelog mirrors its version headings. A dedicated check verifies the version heading parity.

## Automated checks

| Workflow | Trigger | Purpose |
| --- | --- | --- |
| `php-check.yml` | Every push, manual run | PHP syntax, 8.2 and 8.6 |
| `code-check.yml` | PR to main, push to main, manual run | Language parity and PHPStan level 2 with installed core dependencies |
| `code-check-central.yml` | Manual diagnostic | Central language parity/PHPStan without installed core dependencies |
| `security-scan.yml` | PR to main, push to main, weekly, manual run | Gitleaks and Semgrep; Semgrep findings currently advisory |
| `plugin-tests.yml` | PR to main, push to main, manual run | Metadata, unit tests and parallel MariaDB / PostgreSQL integration tests |
| `sepa-schema.yml` | PR to main that changes the direct debit file, monthly, manual run | Direct debit file against the official schema |
| `release.yml` | Version tag | Changelog parity, release metadata, ZIP validation and publication |

All four reusable calls use the version-specific central workflow release `v1.3.0`. Core-based tests and static analysis run against two Admidio revisions: 6.0.0 Beta 3 (`741cf9d1e1b8523f55a2cec2f725bff7ba67a556`), the lowest supported version, and the 6.1 development state (`ac0a608ec649d50b4ab75b6f9df2426a50e6b62d`). Do not use core functions that are missing in 6.0. Updating a revision requires checking the results again. Use the local code check for the regular gate and the central diagnostic to assess upstream workflow compatibility. See [quality and release assurance](QUALITY.md).

## Removing the migration code

The change from Mitgliedsbeitrag belongs to the releases 1.x. It can be removed in 2.0:

1. Delete `src/Migration/`, the services `MigrationService`, `SuggestedTariffService`, `FamilyService`, `ComparisonService`, `PaidFeeService`, the presenters `MigrationPresenter`, `FamilyPresenter`, `ComparisonPresenter`, `PaidFeePresenter`, the templates `finance.migration*.tpl`, `finance.wizard*.tpl` with their includes, `finance.families.tpl`, `finance.comparison.tpl`, `finance.paid.tpl` and their tests.
2. `modules/index.php`: the modes `migration*`, `families*`, `compare*`, `paid*`, the lock with `ProgressService` and `$isLocked`, `$wizard` and `urlMigration` on the start page.
3. `src/Extension.php`: the notes in `addRemovalWarning()` and the lock in `createAcceptanceService()`. `src/Service/RegistrationHintService.php`: the same lock.
4. `$isLocked` in `CollectionPresenter` and the three templates `finance.collection*.tpl`, `$withMembershipFee` in `AdmissionPresenter` and `MemberNumberPresenter`, the entry `migration` in `Menu`, the hint in `finance.overview.tpl`.
5. Texts: `PLG_FINANCE_WIZARD_*`, `PLG_FINANCE_MIGRATION*` and everything that `ManifestTest` reports as unused afterwards.
6. Delete the tables `finance_family_links` and `finance_comparison_notes` and the preferences `finance_migration_*` with an update step and adjust `db_scripts/uninstall.sql`. Check first whether undoing payments that were taken over is still needed.

**A small detection has to stay:** if `plugin_preferences` still contains names with `PMB__` and `finance_migration_finish` is not set, Finance shows “Install Finance 1.x first and complete the change” and locks collecting as long as `finance_migration_switch` is missing. Therefore keep these two preferences in step 6.

## Local tests

Place the plugin in `plugins/finance` in the matching Admidio source tree, install Composer development dependencies and use Admidio's dedicated test environment. See [testing](TESTING.md). Do not run destructive integration tests close to production data.

## Packaging

The Git archive excludes CI configuration, documentation, tests, validation tools and repository-only files via `.gitattributes`. The plugin ZIP is built only by an explicitly pushed version tag; the release must not be used in production while the project remains in development.

## README presentation

The private repository uses a single relative Markdown image so the GitHub app can display the banner without theme-specific HTML. The shared artwork is intended for both themes. Native workflow status badges are an approved design exception; their status is not a production or security certification.
