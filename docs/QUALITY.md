# Quality and release assurance

**English** · [Deutsch](QUALITAET.md)

## Review and scope

Finance remains under development. The checks are evidence of the tested revision, not a production release, regulatory approval, or guarantee of security. Use fictional data only.

| Gate | Expected evidence |
| --- | --- |
| Documentation | Version and both changelog histories match; README language links, license, badge contrast and banner alternative text reviewed |
| PHP syntax | PHP 8.2 and 8.6 jobs pass |
| Static analysis | Language parity and PHPStan results reviewed; no unresolved blocking errors |
| Security | Secret scan and scanner execution succeed; review advisory Semgrep findings rather than interpreting a green run as no findings |
| Plugin unit tests | All plugin unit tests run; no unexpected skip, failure, error or risky test |
| MariaDB integration | Isolated MariaDB 10.11 run passes |
| PostgreSQL integration | Isolated PostgreSQL 15 run passes |
| Manual acceptance | Installation, upgrade, database isolation, role checks, backup/restore and accessibility tests documented on both supported database engines where applicable |
| Release | Approved version and tag; matching manifest and changelogs; verified ZIP and checksum; no private data |

## Governance

Use a separate branch and PR. Review the diff, the CI results and known limitations before merging. Changes to release tags, security exposure, membership roles and paid features require project-lead approval. Do not publish development versions as production releases. Keep release immutability enabled; do not move immutable version tags. If enforced branch protection is unavailable on the current private repository plan, the review gate is procedural, not technically enforced. Do not claim otherwise.

Use least privilege for repository and Actions permissions. Only the release job receives contents write permission. Keep the repository private until the project leads decide otherwise. Handle security findings via the private route in [SECURITY.md](../SECURITY.md), never through public disclosure of member or bank data.

## Test environment

Unit and integration tests use the two fixed Admidio revisions documented in [development](DEVELOPMENT.md). Integration jobs run on separate ephemeral runners, each with a fresh `admidio_test` database and local Mailpit; no production or external SMTP credentials are used. All service passwords are disposable run-specific values. The test scripts deliberately delete and recreate test tables. Core dependencies come from its lock file. Database image minor-series tags and Mailpit follow the upstream test setup; record the actual image versions when diagnosing a run.

The regular local code check installs the core development dependencies and loads analysis-only equivalents of runtime constants. It also checks XML keys, duplicates and empty values using a hash-pinned, hardened XML parser that rejects DTDs. The central v1.3.0 workflow remains available as a manual diagnostic because it does not yet install these core dependencies. Only the eight verified runtime global names are exempted from undefined-variable warnings in modules/index.php, because the required core system/common.php initializes them. No other error category or file is exempted. Semgrep remains advisory until its findings are reviewed. Unit tests also validate the manifest and language placeholders.

The JSON response header smoke test runs the real header helper over loopback HTTP for fee and payment success/error fixtures and an unaffected HTML fixture. It does not execute the authenticated Finance controller or verify production web server/proxy headers.

## Evidence and outstanding tests

Use [Actions](https://github.com/Admidio-Community/admidio-finance/actions) and the [pull requests](https://github.com/Admidio-Community/admidio-finance/pulls) as the current evidence. Record the tested commit, actual results and outstanding findings on the PR. No test result or production approval is implied merely by adding a workflow.

Manual mobile/iOS appearance, screen readers, keyboard navigation, zoom, actual bank processing, external accounting import and legal suitability remain separate acceptance activities.
