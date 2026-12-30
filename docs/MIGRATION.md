# Migration from Mitgliedsbeitrag to Finance

**English** · [Deutsch](UMSTIEG-MITGLIEDSBEITRAG.md)

Based on Finance 0.4.65-dev.1 and Mitgliedsbeitrag 7.0.0-beta.5 (German guide dated 28 December 2026). All data in examples must be fictional.

## First: do not switch a running club yet

Both plugins may coexist in a test installation. Finance can calculate and save trial fees and payments without modifying Mitgliedsbeitrag data. Until migration is approved, only Mitgliedsbeitrag is authoritative for payment status and direct debit. Finance is not approved for production.

## The assistant

Since 0.4.67-dev.1 “Change from Mitgliedsbeitrag” (Finance → gear icon, administrators only) guides through six steps: prepare, settings, tariffs and families, compare, switch over, complete. Steps without content count as done and the progress is stored per organization.

- **Collecting in Finance is locked until “Switch over” is completed** and Mitgliedsbeitrag is disabled, also for administrators, but only where data of Mitgliedsbeitrag exist. Afterwards Finance is fully usable, even if the old plugin is only disabled.
- Remove version 6 only in Administration → Extensions, never with its own uninstall page, which deletes accounts and mandates. Remove version 7 only when the assistant says so; it checks whether the installed version keeps the profile fields for Finance.
- The last step lists and, after confirmation, deletes the settings, e-mail texts, access role and menu entry of the old plugin and the profile fields for fee, fee text, paid and due date of the current organization. Accounts, account holders, all mandate fields, member numbers and the date of accession are always kept.
- The change is available in all releases 1.x of Finance. For 2.0 and later install 1.x first, complete the change and update afterwards.

## Migration checklist

1. Back up Admidio. Run the existing plugin's checks and fix errors. Install Finance in a test copy as an administrator. Open the migration page; suggestions require confirmation before tariff creation, and settings are taken over with one click.
2. Transfer the age reference date and offset, minimum and rounding settings. Mitgliedsbeitrag uses 31 December of the previous year; use 31 December with a −12 month offset in Finance, accounting for an existing offset.
3. Select and create proposed tariffs. Put age roles in one group and additive roles in their own groups. For multiple family roles create the common role and its tariff on the page with the preview. Leave old fees and fee periods in place for the old plugin.
4. Create the payer relationship under Families and joining. Open Import families, review unambiguous groups in bulk and confirm or select payers for the remaining rows. Review roles containing more than one family; multiple leaders are the only automatic indication. Undo if needed; only relationships created by that migration are removed. Retain the old family roles until migration is complete.
5. Check dates of birth for age-based tariffs, tiers and family composition. Configure the joining-date field (type date) or use role start only when appropriate. For an empty joining date, Mitgliedsbeitrag uses the full year while Finance uses role start. Complete missing dates; if a field is not suggested, choose it after comparing amounts.
6. In the **test copy only**, recalculate and save old fees using overwrite mode, including individual contributions. Leave selection filters empty. Never recalculate live stored fees merely for comparison. Preview Finance for the same year, resolve warnings, compare the stored old amounts against Finance and explain every justified discrepancy.
7. Only after review and project/board approval: enable payments and direct debit in Finance and review incomplete mandates. Both use the same profile fields, so edits affect the old plugin while it remains active. Transfer the membership-number format and issue new numbers in only one plugin. Have the bank validate a test SEPA file. Transfer notification text manually; placeholders for address, phone, birth date, bank and membership number from the old plugin do not exist in Finance notification text. Only the old plugin may collect until migration, to prevent double debits. Save the current year's Finance fee run. After the final old collection, import paid fees for the year last calculated by the old plugin, reviewing mismatches individually. Reconcile outstanding totals before collecting or requesting payment. Disable the old plugin, **do not remove it**: removing it can delete bank-data/mandate profile fields unless CashBook is installed.

## Role mapping

| Old role | Finance tariff | Notes |
| --- | --- | --- |
| Age role | Fixed amount per member | Initially retain old roles without age conditions for exact comparison; later consolidate into one role with age bands. |
| Family role | Fixed amount per family | One shared role, with payers enrolled. Do not set replacement tariffs when the old family amount was additive; separate tariff group. |
| Multiplier role | Percentage | Common payer role; do not apply to individual contributions when old behavior excluded them. |
| Fixed additive fee role | Fixed amount per member | Preserve zero amounts and negative reductions, use a separate group for additive fees. |
| Individual fee without profile field | Annual fixed amount | Retain the same role. |
| Individual fee with profile field | Amount × profile field | Retain the same role and field. |

Four family members at €50 each plus an additive €60 family tariff give €260. A 60% multiplier on €200 gives €120. Both plugins agree on those examples.

## Why amounts can differ

| Case | Mitgliedsbeitrag | Finance |
| --- | --- | --- |
| Left during year | Current members at calculation date | Full year up to departure |
| Joined later in year | After joining only | Already in yearly preview |
| One-time fee | As long as role is assigned when recalculating | Joining year only |
| Missing joining date | Full year | Role start |
| New common role without joining date | Not applicable | New role start; preserve original date |
| Multiplier for part of year | Whole amount | Months with role membership |
| Individual contributions | Separate calculation/minimum/rounding, not assigned to family payer | One combined calculation per payer |

## Limits of the migration suggestions

Tariffs and payer relationships are created only after confirmation; existing tariffs are not changed, and a common role is only created on its own page with a preview. Relationships apply installation-wide and have no start/end dates. The comparison reads stored old amounts, not a recalculation. Only active roles with fees and fee periods in the current organization are read. Age and family roles are recognized by name; an empty family prefix is flagged as ambiguous. Reconfigure role obligation and exclusion checks in Finance. Fee texts, mandates, invoices and SEPA data are not imported by the suggestion page.

See the [detailed German migration guide](UMSTIEG-MITGLIEDSBEITRAG.md) and [historical takeover plan](UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md).
