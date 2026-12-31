# Finance user guide

**English** · [Deutsch](ANLEITUNG.md)

This guide covers Finance for Admidio 6.0 and 6.1. See the [README](../README.md) for requirements and installation and [testing](TESTING.md) for validation. The plugin is still in development; use only a test installation with fictional people and bank data.

## Features and limitations

Administrators and selected finance roles can access the finance menu. Each organization maintains its tariffs. Fixed amounts (including zero and negative amounts), percentages, amount times a profile field and family tiers can be combined with role, age, family composition and year conditions. Family tariffs can replace other tariffs. Tariff groups are intended to contain one applicable tariff per person; different groups add up. The tariff list flags overlaps and gaps. Families use an Admidio relationship type and joining dates use a profile field.

Preview fees for a year, review ambiguous cases, save and repeat the fee run, and make justified manual adjustments. Record payments, partial payments and chargebacks individually or in groups. Close years to prevent changes. Optional modules provide direct debit and payment requests, umbrella organizations and the cash book. Fee analysis shows totals by tariff, paid shares and payment method without names. Excel/CSV exports are available. New member detection, assignment of membership numbers and bulk joining date completion are included. Retention for finance fees and payments is configurable per organization and deletion requires confirmation; it does not delete Admidio profiles.

Payments are recorded manually or when a collection is completed. No direct bank connection exists: the organization submits the SEPA file. Email is sent after confirmation for collections and, when enabled, to the responsible roles for cash audits. The plugin changes member profile data only in the respective confirmed operations. It does not issue tax invoices. The separate German historical plans and [decisions](OFFENE-FRAGEN.md) record limitations and open questions.

## How fees are calculated

1. Determine the applicable tariffs for each month of the year according to role, age, size and composition of the family. Remove tariffs replaced by a family tariff.
2. Prorate fixed amounts and tiers for joining or leaving during the year according to the fee period. Annual amounts and amounts multiplied by a profile field are not prorated. One-time fees occur only in the joining year.
3. Apply percentages sequentially.
4. Apply the maximum amount, rounding down and minimum amount once per payer, in that order.

### Joining date

Create a dedicated date field under Finance → gear → Families and joining or select an existing date field. The field remains when Finance is removed. If it is not selected or is empty for a member, the start of role membership is used. A role change can then cause a prorated fee or a repeated admission fee. A dedicated joining-date field avoids this problem.

Under Families and joining → Add joining dates, the suggested date is the start of uninterrupted membership in a role with a tariff. Only checked rows (up to 200 at a time) are written. Existing dates are never overwritten. Members who later entered another tariff role are flagged and not selected because the date can affect the calculation of that tariff.

### Further rules

The joining date (or role start if absent) is the start; the role end is the end. Family fees use the payer's dates, tiers use each member's dates. The payer is first in a tier, followed by other family members in descending age order. Whoever changes during the year between roles with yearly tariffs of the same group pays only one of them: depending on the preference that of the first role of the year (default) or that of the last one. The preview names the other one. Multiple tariffs in one group at the same time are all calculated, flagged and treated as provisional. Missing dates of birth where required are flagged. Percentages, one-time fees, amount times profile field and negative amounts are not assigned to a group. Ambiguous families are reported rather than estimated.

## Modules

Tariffs, fees, fee analysis, new members and membership numbers are always available. Administrators enable optional modules under Finance → gear → Modules.

| Module | Purpose | Depends on |
| --- | --- | --- |
| Payments | Record payments and view outstanding amounts | – |
| Direct debit | Bank details, mandates and SEPA file | Payments |
| Payment requests | Email to payers who transfer money | Payments |
| Umbrella organizations | Membership levels, numbers and reporting lists | – |
| Cash book | Accounts, categories, cost centers, entries and receipts, numbering, transfers, cash counts, voids, monthly/yearly closing, audit, substitution, handover log, annual/comparative reports, encrypted audit package, cash entries, fee payments, CAMT.053/CSV statements, matching, VAT and DATEV export | – |

New installations start without optional modules; an update to 0.4.40 preserves already-used modules. Disabled modules disappear and cannot be opened directly, but their data is retained. Disabling umbrella organizations affects calculated contributions only in the next fee run. Finance and DeclarationOfMembership also work independently.

- For sub-organizations, the main organization's settings determine separate, shared, own cash accounts only, or no Finance access; default is separate. Shared mode does not offer Finance tariffs to a sub-organization's admission application. Completely independent clubs in one installation are outside scope because Admidio organizations can share contacts.
- On the same page, a cost center can be suggested for shared mode and for own cash accounts. It is already selected for new entries from the sub-organization and when its cash settlements are confirmed, and can be changed.
- A sub-organization with its own cash accounts closes each month and sends a cash settlement to the main organization, which accepts it and posts category totals or returns it with a reason. Detailed entries and receipts are visible to the main organization only when enabled. The main organization maintains an aggregated cash account with the same opening balance; both parties record cash transfers, as a transfer in the main organization.
- Before an image is stored as a receipt, the place where it was taken and other metadata are removed. An image that cannot be cleaned is rejected. PDF files are stored unchanged, so their metadata, such as the author, is kept. Receipts stored before 0.4.68 are not changed either and can still contain the place.
- In the audit package, receipts are named by financial year, entry number and a counter, for example `2026-0042-1.pdf`, because the filenames in an encrypted ZIP file can be read without the password. The original names are in the encrypted list of entries. Packages created before 0.4.69 still contain the original names.
- Administrators can open a closed month again under Closing and check to add a forgotten entry. A reason is required, and all later months are opened as well. Final entries stay final, and errors still have to be cancelled. This is not possible if the financial year is closed, was released for the audit or is audited, or if the month belongs to a settlement that is confirmed or not decided yet. A release has to be withdrawn and a settlement returned first.
- Open items represent amounts due to or from the organization; linked postings establish the outstanding balance. Recurring entries are created as drafts only on a deliberate click.
- Members of designated roles can submit their own expenses. Another authorized person must approve before reimbursement can be posted. No email is sent.
- Mark donation categories to enable donation receipts. The German official form from 7 November 2013 is printed and signed manually. Membership fees and in-kind donations are not certified. The original receipt data remains stored even after invalidation.
- With VAT enabled, the form for confirming a cash settlement shows the rate of each category and the tax contained for each rate. The sub-organization uses separate categories for amounts with different rates, because only sums for each category arrive.
- VAT is stored at the rate in effect on the entry; future category changes do not affect existing entries. The view reports tax and input tax for months, quarters and years by payment date, and compares turnover with configured small-business limits. The plugin does not determine tax liability or submit VAT returns.
- DATEV export produces posted entries in batch format (format 700, booking batch 13). The accountant supplies account numbers. Opening balances and receipts are not included. No import into DATEV has yet been validated.

## Bank details and mandates

Available with direct debit. Bank data is stored in the same profile fields used by Mitgliedsbeitrag and remains after Finance is removed. All finance users see masked IBANs; full IBANs and editing require permission to edit all profiles or a designated bank-data role in addition to finance access. The latter does not allow editing unrelated profile data.

IBAN structure, length and checksum are checked; only the bank can confirm the account exists. A changed account under an existing mandate retains the previous IBAN or bank-change indication for the next collection. For German accounts a bank code identifies the change; other accounts are treated as bank changes. Mandate references consist of a fixed prefix and internal person ID or, optionally, membership number. A reference is never reused and does not replace a signed mandate.

## Collect direct debits

Configure the organization's creditor ID and IBAN. Only people with bank-data permission may access the collection page and full-IBAN export.

1. Prepare: choose the year and due date. Weekends or bank holidays are moved to the next banking day. Only outstanding saved fees are included. The optional names-in-purpose setting adds the people covered.
2. Notify payers: send email with amount, date, mandate reference and creditor ID through Admidio's mail settings. The standard notice interval is normally 14 days; confirm the applicable mandate terms independently. Text is configurable; the IBAN placeholder is always masked. Invalid addresses are listed. Sent means accepted by the mail server, not read.
3. Submit the file: pain.008.001.08 SEPA Core Direct Debit, recurring indicator (RCUR) including the first debit. Repeated downloads produce the same file.
4. Complete after the due date when money has arrived. Payments are recorded and returned debits are handled individually.

The 36-month mandate interval is counted from the last completed collection in Finance; collections performed elsewhere are unknown and generate a warning. Before any real collection, have the bank validate a test file.

## Payment requests

Enable payments and payment requests and enter the organization's IBAN. Select stored outstanding fees, excluding collections in progress. Payers not yet notified are selected by default; previously notified payers, people with an IBAN when direct debit is enabled, and previous failed deliveries are not preselected. A payer with a returned debit can still be selected. Send only after a click, at most 300 people per operation, with the amount outstanding at that moment. Configure the text to include amount, payment date and organization IBAN. Invalid email addresses appear in the mail-merge list. These are payment requests, not reminders with stages, charges or due-date enforcement.

## New members

View members who joined a tariff role in the last 3 or 12 months and missing details, independently of DeclarationOfMembership. People allowed to edit all profiles may complete date of birth, payer, joining date, membership number, email, address and the numeric profile field needed by amount-times-field tariffs in one step. Existing values are never overwritten. Role start is suggested; a tariff change alone does not count as joining.

A missing payer is flagged only for minors; eligible current members who pay for themselves and are adults may be chosen. Email, address and direct-debit details are checked for payers only, respecting enabled modules. No bank account is merely an indication of possible transfer payment; an incomplete started mandate is flagged. A payer can also be added where no fields are missing. Unused features are not checked.

With a compatible DeclarationOfMembership version, the admission officer can choose the payer; Finance records payer, membership number and joining date. For payer and joining date, the membership role must have a tariff and the payer relationship must be configured. The membership number is also assigned without a tariff. Select admission date or board-decision date as joining date. Failed additional data entry does not reverse admission; the new-members view shows missing details. If data of Mitgliedsbeitrag exist, Finance only issues membership numbers during admission once the step “Switch over” of the [change](MIGRATION.md) is completed and Mitgliedsbeitrag is disabled. The email placeholder is `#member_number#`; an applicant's suggested payer is only advisory.

## Membership numbers

The page shows missing numbers and the next number. Eligible users with all-profile editing permission assign numbers only after confirmation to current members of the configured number roles or, by default, tariff roles. Formats include `#` (1, 2, 3) and `M-####` (M-0001). A new prefix or suffix starts a new sequence. Existing numbers do not change; gaps are not filled and deleted members' last numbers are not reused. The profile field is shared with Mitgliedsbeitrag, so assign new numbers in only one plugin.

If “Assign a member number to accepted registrations” is on (off by default), whoever has a role with member number when a registration is accepted in Admidio gets the next number. Roles chosen only in the dialog after the acceptance do not trigger a number. If Admidio activates registrations without a check, spam registrations use up numbers too. Above the preferences Finance shows which roles new registrations get and whether they get a number. Independently of this preference, the start page shows under “To do” how many members have no number.

## Umbrella organizations

Enable the module and configure each organization under Finance → gear → Umbrella organizations; then use the Fees menu. Define membership levels, contribution, age limit, required proof or main member. A person has one level per umbrella organization.

For collection, the level amount is added to the fee. Per organization, choose full annual charge or monthly prorating. Club reductions, caps and rounding do not change the umbrella fee; fee analysis separates it. Reporting-only levels have no amounts; consent to reporting is recorded. Umbrella membership numbers may remain empty until assigned. Import members from an existing tariff role, then remove the old tariff to avoid double charging.

Reporting lists (Excel/CSV) include unreported, joined/left since a date or all for annual reconciliation, optionally one level. They contain selected data, level, membership number and main member. Pending changes indicate admission, change or departure; end date records departure. Mark records as reported after transmission. Finance stores checksums to detect later changes and does not send the list itself. Finance access is needed to configure organizations; entry and export require permission to edit all profiles.

## Choose membership in an admission application

With a compatible DeclarationOfMembership version, offered tariffs and umbrella memberships appear with amounts from Finance. Offer a tariff for self-payers, family members or both; tiers can display first and further person amounts, or membership without/with family if equal. Only the family option asks for the payer. Do not offer honorary tariffs unnecessarily. For each umbrella level, select whether offered; required main-member names and membership number are mandatory when applicable, and reporting-only selection acts as consent.

The application reviewer confirms or changes the selection; Finance records the tariff, payer and level only after that. A suggested payer is never linked automatically. If the tariff uses a different role than the admission role, it is added. Administrative roles cannot be offered. The next member number is assigned on acceptance with or without a tariff; if roles with member number are selected in the settings, only their members get one.

## Check roles

Under Finance → Reports → Check roles, the current status is read without modifications. Administrators select roles to check. Fee-obligation roles flag members without a tariff role for the year; mutually exclusive roles flag membership in more than one selected role. The menu page is absent when no roles are selected.

## Downloads

| List | Location | Access |
| --- | --- | --- |
| Annual fees with paid/outstanding amounts | Fees | Finance access |
| Payments allocated to the fee year, regardless of payment date | Fees | Finance access |
| Payments in the financial year, including other fee years | Fees | Finance access |
| Payment-request mail merge | Payment requests | Finance access |
| Debit control list with full IBAN | Collection | Bank-data permission |
| Mail merge for payers not reachable by email | Collection | Bank-data permission |

Membership number is included when the profile field exists. The financial year uses payment date and configured starting month; July 2026 starts the period 1 July 2026 to 30 June 2027. A negative outstanding amount means overpayment. Prefer Excel over CSV when retaining leading zeros such as postcodes.
