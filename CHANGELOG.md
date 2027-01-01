# Changelog

**English** · [Deutsch](CHANGELOG.de.md)

## 0.4.80-dev.1 (2027-01-01)

- Change from Mitgliedsbeitrag: since version 7.0.0 Mitgliedsbeitrag keeps all data as long as Finance is installed. The wizard then recommends the removal and no longer warns about the page “Uninstall”. All warnings stay for older versions, and the wizard advises to update them. The program code is checked, not the version number
- The warning for the removal of Mitgliedsbeitrag now says that the data are kept, but that nobody can collect fees until the step “Switch over” is completed
- Comparison: new hint for families with somebody leaving in the year, because Mitgliedsbeitrag uses the leaving date of the payer only since 7.0.0

## 0.4.79-dev.1 (2027-01-01)

- Comparison with Mitgliedsbeitrag: the page now says that Mitgliedsbeitrag stores one fee per person without a year and that the selected year must be the year of its last calculation. If the selected year is not the current year, a warning is shown. The hints for joining and leaving also name another year as a possible reason. The comparison stays available for every year

## 0.4.78-dev.1 (2026-12-31)

- Change from Mitgliedsbeitrag: the wizard now warns about the page “Uninstall” of Mitgliedsbeitrag for version 7 as well, in the steps “Switch over” and “Complete the change”. This page deletes bank accounts and mandates that Finance needs

## 0.4.77-dev.1 (2026-12-31)

- Associations: the help text of “If somebody joins or leaves during the year” now says that the choice follows the fee rules of the umbrella association. The default is still the full yearly fee

## 0.4.76-dev.1 (2026-12-31)

- Cash settlements with value added tax: the form shows the tax rate next to each category and the resulting tax for each rate before the settlement is confirmed
- If the main organization uses value added tax, the page of the sub-organization reminds it to keep amounts with different rates in separate categories. Without value added tax nothing changes

## 0.4.75-dev.1 (2026-12-31)

- Sub-organizations: the main organization can choose a cost center for each sub-organization with joint finances or its own cash boxes. It is already selected for new entries from there and for its settlements, and can still be changed
- Without a choice everything stays as it was. If the cost center is deleted or hidden, this counts as no choice

## 0.4.74-dev.1 (2026-12-31)

- Cash book: administrators can open a closed month again to add a forgotten entry on its own day. A reason is required and recorded. All closed months after it are opened as well
- Final entries stay final, only new entries can be added. They become final at the latest when the month is closed again. A wrong entry still has to be cancelled
- A month stays closed if its financial year is closed, was released for the audit or is audited, or if it belongs to a settlement that is confirmed or not decided yet
- A bank statement of a month that was closed before cannot be deleted, also after the month was opened again

## 0.4.73-dev.1 (2026-12-31)

- New preference “Assign a member number to accepted registrations”, off by default. If it is on, whoever has a role with member number when the registration is accepted gets the next number. Roles that are only chosen in the dialog afterwards do not trigger a number
- Above the preferences and on the page “Member numbers” Finance shows which roles new registrations get and whether they get a number
- The start page now shows under “To do” how many members have no member number, also without the cash book

## 0.4.72-dev.1 (2026-12-31)

- Membership application: whoever is accepted into a role without a tariff now gets a member number as well, also if only an association was chosen. Before, the number was only assigned with a tariff
- If “Roles with member number” are selected in the settings, still only members of these roles get a number. Existing numbers are not changed

## 0.4.71-dev.1 (2026-12-31)

- Fees: whoever changes during the year between roles with yearly tariffs of the same tariff group now pays only one of them. Before, both were charged in full. The preview names the tariff that is not charged
- New preference “Yearly tariff after a change of the role”: start of the year (the first role of the year, default) or end of the year (the last role of the year)
- Roles that somebody has at the same time are still all charged and reported. Other tariff groups, monthly, quarterly and half-yearly tariffs are calculated as before
- Stored fees do not change by themselves. The next fee run of a year shows the differences first

## 0.4.70-dev.1 (2026-12-31)

- Change from Mitgliedsbeitrag: every page behind the steps now shows its step and leads back and on to the next page. “Next” is highlighted as soon as nothing is left to do on the page, a step is still only completed on the overview
- The breadcrumb of these pages always begins with Finance and the change, no matter which pages were opened before

## 0.4.69-dev.1 (2026-12-31)

- Package for the auditors: receipts are now named by financial year, number of the entry and a counter, for example `2026-0042-1.pdf`. Before, the original names could be read without the password
- The original names are in a new column of the encrypted list of the entries. `SHA256.txt` and `MISSING.txt` use the new names

## 0.4.68-dev.1 (2026-12-31)

- Receipts: the server now removes the place and other metadata from JPEG, PNG and WebP images before they are stored, also if the browser could not do it. Photos are stored upright
- An image whose metadata cannot be removed is rejected, and the message names the possible formats
- Receipts that are already stored and PDF files are not changed

## 0.4.67-dev.1 (2026-12-30)

- Assistant for the change from Mitgliedsbeitrag: six steps from the preparation to the cleanup, the progress is stored per organization
- Settings and the format of the member numbers are taken over with one click, unclear values are only reported
- Several family roles can become one common role with a tariff, the previous begin of the membership is kept
- Collecting is locked as long as Mitgliedsbeitrag is responsible. The step “Switch over” unlocks it
- Finally the assistant deletes after confirmation what Mitgliedsbeitrag has left behind. Bank accounts, mandates, member numbers and the date of accession are kept

## 0.4.66-dev.1 (2026-12-30)

- Finance can now also be enabled in Admidio 6.0, tested with 6.0.0 Beta 3. Before, 6.1 was required

## 0.4.65-dev.1 (2026-12-29)

- Menu rearranged: “Fees”, “Cash book” and “Reports” with at most seven entries each, direct debit is now under “Fees”
- New page “Settings” behind the gear icon on the start page with everything that is rarely changed. Everybody only sees what they may open
- A link in the preferences of Admidio leads to this page

## 0.4.64-dev.1 (2026-12-29)

- VAT: tax rate per category, report by month, quarter or year and comparison with the limits for small businesses
- DATEV export: entries as a posting batch for the tax office of the club
- The list of entries in Excel and CSV shows the tax rate and the included tax if VAT is switched on

## 0.4.63-dev.1 (2026-12-29)

- Donations: mark categories and print donation receipts following the official German template, individually or as a collective receipt

## 0.4.62-dev.1 (2026-12-29)

- Expenses: members of selected roles submit them with a receipt, another person approves or declines them

## 0.4.61-dev.1 (2026-12-29)

- Open items: record what the club still has to receive or pay and connect it with entries
- Recurring entries: create drafts for rent and the like with one click

## 0.4.60-dev.1 (2026-12-29)

- Sub-organizations with their own cash boxes: settle, confirm and book as totals in the main organization

## 0.4.59-dev.1 (2026-12-29)

- Sub-organizations: the main organization decides whether they use Finance separately, together or not at all

## 0.4.58-dev.1 (2026-12-29)

- New start page with the fees of the year, account balances and open tasks. The tariffs have their own menu item

## 0.4.57-dev.1 (2026-12-29)

- Reports: letterhead and club logo in the print view. The logo comes from the design settings of Admidio

## 0.4.56-dev.1 (2026-12-29)

- Cash book: package for the auditors as an encrypted ZIP file with the list of entries, receipts and checksums

## 0.4.55-dev.1 (2026-12-29)

- Cash audit: report for the general meeting with scope, balances, queries and result, to print or save as PDF

## 0.4.54-dev.1 (2026-12-29)

- Cash book: cash report with accounts, tax areas, cost centers, categories, transitory amounts and the previous year, also up to a key date. To print or save as PDF
- The handover record is printed without the menu

## 0.4.53-dev.1 (2026-12-29)

- Cash book: deputy of the treasurer. A separate role sees everything and can book for a limited time after giving a reason, each entry is marked with “i. V.”
- Cash book: record for the handover of the office with balances, open points and a checklist to print

## 0.4.52-dev.1 (2026-12-29)

- Cash book: closing of the year with or without a cash audit. It records the balances of all accounts, warns about open transitory items and reports later deviations
- Cash audit: e-mails for release, query and answer if the setting is on

## 0.4.51-dev.1 (2026-12-29)

- Cash book: cash audit on screen. A closed financial year is released, a separate role checks entries and receipts, ticks them off, asks questions and completes the audit, in full or as a sample

## 0.4.50-dev.1 (2026-12-29)

- Cash book: own rules suggest category and cost center when booking from the bank statement
- Cash book: names, IBANs and purposes of processed transactions can be removed after an adjustable period. The entries remain

## 0.4.49-dev.1 (2026-12-29)

- Cash book: a credit from the bank statement can be assigned directly to an open fee. The payment is then recorded and booked. Suggestions come from the IBAN, the mandate reference and the name
- Cash book: the collective credit of a collection can be assigned to all payments with one tap if the amount matches
- Cash book: a returned direct debit reopens the fee. The bank charge is booked as a separate part

## 0.4.48-dev.1 (2026-12-29)

- Cash book: import bank statements as CAMT.053 (XML or ZIP) or CSV. Known transactions are skipped, even if files overlap
- Cash book: book each transaction as a new entry, assign it to an existing entry or mark it as not to be booked. The plugin assigns unambiguous matches itself. When booking, it suggests the categories of the last entry for the same counterparty
- Cash book: comparison with the balance of the bank, with missing statements and entries that are on no statement
- If an entry is reversed, its transaction is open again
- Two new tables in the database

## 0.4.47-dev.1 (2026-12-29)

- Cash book: receipt numbers in your own format. The format can contain the code of the cost center, the year and a running number, for example `{KS}-{NNN}` for 100-001. Without a format everything stays as before
- Cash book: cost centers have an optional code
- Cash book: receipt numbers are shown in the entry, the list and the export and are part of the checksum. Entries without a receipt number keep their previous checksum
- One new table and two new columns in the database

## 0.4.46-dev.1 (2026-12-29)

- Cash book: payments for fees go into the cash book as an entry as soon as they are recorded if payments and cash book are switched on
- Cash book: new page “Book fees” with all payments that are still missing there. A direct debit collection can be booked as one total, just as the bank credits it
- Cash book: the share of an umbrella association is booked as a separate part. With a partial payment it counts as paid first, with a chargeback it is returned last
- Cash book: the list of entries shows for each transitory category what came in, went out and is left
- A booked payment can only be deleted once its entry has been reversed
- Security: stored texts such as names of accounts and categories, purpose of an entry, account holder or numbers of associations are escaped in all forms. Before, somebody with access to these fields could inject their own code into a form with a quotation mark
- Five new columns in the database

## 0.4.45-dev.1 (2026-12-29)

- Cash book: transfers between two accounts. Both sides are booked and reversed together and do not count as income or expense
- Cash book: cash count with a counting aid for notes and coins. A difference is booked immediately
- Cash book: field “No receipt necessary because”. Entries without a receipt and without a reason are marked in the list
- Cash book: download the list of entries as Excel and CSV
- Two new columns in the database

## 0.4.44-dev.1 (2026-12-29)

- Cash book: attach receipts to an entry as PDF or image, on a mobile phone also directly as a photo. The browser reduces large images before the upload
- Cash book: receipts of a final entry cannot be removed. Adding them later is possible and is marked. The check reports missing and changed files
- One new table in the database. The files are stored under `adm_my_files/finance/receipts`

## 0.4.43-dev.1 (2026-12-29)

- Cash book: book income and expenses, as a draft or immediately. Each entry gets a number without gaps per financial year, even if two people book at the same time. Amounts can be split across several categories
- Cash book: final entries can only be reversed. In the settings the club chooses whether this applies immediately when booking or only when the month is closed. Until then every change is recorded with the old and the new value
- Cash book: create categories and cost centers, close months, check the entry numbers and checksums of a year
- Cash book: a cash box can never contain less than zero on any day. Accounts with entries can no longer be deleted
- Anyone who only has rights to one account only sees its entries in Finance
- Four new tables in the database

## 0.4.42-dev.1 (2026-12-29)

- New module “Cash book”, off by default: create bank accounts, cash boxes, reserves and other accounts with opening balance, purpose and maximum balance
- For each account you can define which roles may book and which may only view. The rights apply as soon as there are entries
- Two new tables in the database
- Bug fixed: with associations an error message replaced the whole form. Now it appears in the form as everywhere else and the input is kept

## 0.4.41-dev.1 (2026-12-29)

- Financial year: the first month can be chosen in the settings, January by default. The list “Payments in the financial year” follows it and states the exact period. The fee year remains the calendar year, and the key date for the age is independent of it
- No change to the database

## 0.4.40-dev.1 (2026-12-29)

- New page “Modules” under “Setup”: administrators switch payments, direct debit, payment requests and associations on and off individually. Switched off areas disappear from menu, pages and lists and cannot be opened directly either, their data is kept
- New installations start with tariffs, fees and member numbers, everything else is off. With an update, whatever is already in use stays on
- The switches for direct debit and payment requests have moved from the settings to the page “Modules”
- Without associations Finance does not calculate association fees, and the membership application does not offer any
- No new table, only two new settings

## 0.4.39-dev.1 (2026-12-29)

- Associations: the report list states for each person whether it is an entry, a change or an exit. For changes it shows which data has changed, for exits the last day
- Associations: exits can be reported before the last day. Anyone who is no longer in the club but has no last day in the association is named in the list
- Two new columns in the database

## 0.4.38-dev.1 (2026-12-29)

- Membership application: tariffs for both cases with the same amount, for example for children and young people, are shown with two lines in the application: “no family in the club” and “family is in the club”. Only the second one asks for the payer, who is mandatory there
- No change to the database

## 0.4.37-dev.1 (2026-12-29)

- Membership application: tariffs for both cases with the same amount, for example for children and young people, are only shown once in the application. A payer from the club can be named there voluntarily
- Membership application: with a graduated tariff the two lines are now called “first person of the family” and “further person of the family”
- No change to the database

## 0.4.36-dev.1 (2026-12-29)

- Tariffs: a family tariff can be offered in the membership application for both, for the payer and for further family members, each with the matching amount of the graduated tariff
- No change to the database

## 0.4.35-dev.1 (2026-12-29)

- Membership application: the age is checked there on the same key date that is used to calculate the fee
- No change to the database

## 0.4.34-dev.1 (2026-12-29)

- Membership application: if the custom text of an association does not end with a full stop, one is added so that it does not merge with the next sentence
- No change to the database

## 0.4.33-dev.1 (2026-12-29)

- Associations: for each association you can set whether the full fee applies when somebody joins or leaves during the year or only a share by months. Without a change the full fee still applies
- New column in the database

## 0.4.32-dev.1 (2026-12-29)

- “Check roles” is only shown in the menu if roles for it are selected in the settings
- No change to the database

## 0.4.31-dev.1 (2026-12-29)

- Report lists per association as Excel and CSV: new members not yet reported, new members since a date and a complete list for the annual comparison
- Reported people can be marked. If the level or the main member changes, the person counts as not reported again
- No change to the database

## 0.4.30-dev.1 (2026-12-29)

- Tariffs and levels of associations can be offered in the membership application, with amounts from Finance
- Admission: Finance only enters tariff, payer and association level after confirmation by the board
- Note for the board whether the payer named in the application is known in the club

## 0.4.29-dev.1 (2026-12-29)

- New: associations in which members are additionally members or to which the club reports them, with any number of levels
- Association number, main member, proof and consent per person, taking over all members of a role
- The club can collect the association fee as well. Maximum amount, rounding down and discounts do not change it
- Report: amounts for associations are shown separately from the income of the club
- Three new tables in the database

## 0.4.28-dev.1 (2026-12-28)

- Direct debit: new mandate references can contain the member number instead of the internal number (new setting, by default as before)
- Direct debit: names of the people in the purpose (new setting, off by default)
- References from stored collections are not assigned again, even if they are no longer in any profile
- No change to the database

## 0.4.27-dev.1 (2026-12-28)

- Change from Mitgliedsbeitrag: suggested tariffs can be selected and created together, existing ones are recognized
- Warning in the plugin manager before Mitgliedsbeitrag is removed
- No change to the database

## 0.4.26-dev.1 (2026-12-28)

- New page “Check roles”: reports members without a role with a tariff and people in several roles that exclude each other
- Two new settings for this, both switched off if nothing is selected
- No change to the database

## 0.4.25-dev.1 (2026-12-28)

- New page “Enter missing dates of accession”: suggests the beginning of the membership for all members without a date of accession and enters it after confirmation
- No change to the database

## 0.4.24-dev.1 (2026-12-28)

- Membership application: the admission e-mail can contain the member number, placeholder `#member_number#`
- Together with the matching version of the membership application, a fee payer can be named voluntarily in the application
- No change to the database of Finance

## 0.4.23-dev.1 (2026-12-28)

- Connection with the membership application (DeclarationOfMembership): on admission Finance enters fee payer, member number and date of accession. This also requires a version with this connection there
- New setting: the day of admission or the date of the board decision counts as the date of accession
- Both plugins still work on their own
- No change to the database

## 0.4.22-dev.1 (2026-12-28)

- Account and mandate: the question “What has happened?” only appears if there is already a mandate and therefore something to choose
- No change to the database

## 0.4.21-dev.1 (2026-12-28)

- “New members” now also checks and completes e-mail, address and the number in the profile field if a tariff uses it
- If the club uses direct debit, the page shows missing or incomplete bank details and leads directly to account and mandate
- E-mail, address and account are only checked for people who pay themselves
- No change to the database

## 0.4.20-dev.1 (2026-12-28)

- “New members”: a missing date of birth can be entered there too. The form now shows everything that is reported as missing
- For complete people the button is called “Set payer” instead of “Complete”
- No change to the database

## 0.4.19-dev.1 (2026-12-28)

- “Families and accession” creates the profile field for the date of accession itself on request
- Mandate date, due date and payment date are no longer offered there unless one of them is already selected
- No change to the database

## 0.4.18-dev.1 (2026-12-28)

- New page “New members” in the menu “Fees”: who has recently joined a role with a tariff and what is still missing
- Fee payer, date of accession and member number can be completed there in one step without overwriting existing data
- If two people assign member numbers at the same time, the second one waits until the first one is finished
- No change to the database

## 0.4.17-dev.1 (2026-12-28)

- New page “Fee analysis” in the menu “Fees”: how much each tariff brings in, how much of it is paid and how much is open, also as Excel and CSV
- If the club uses direct debits, payers with and without an IBAN are shown separately
- The page only shows totals and no names
- No change to the database

## 0.4.16-dev.1 (2026-12-28)

- New page “Take over paid fees” under “Change from Mitgliedsbeitrag”: payments from Mitgliedsbeitrag are recorded with the stored fees after confirmation
- If the amount differs or the payment was made in another year, it is not preselected. Fees that already have payments are not recorded again
- Each takeover can be undone as long as the year is open and there is no chargeback for it
- Database: one new column for payments that marks takeovers belonging together

## 0.4.15-dev.1 (2026-12-28)

- Payment requests by e-mail for payers who transfer their fee: selection of people, date “Please pay by”, customizable text, sent only after confirmation
- Anyone who has already been asked or pays by direct debit is not preselected, but can be selected
- List for form letters to payers without a valid e-mail address
- New setting to use payment requests, off by default
- The settings for name, IBAN and BIC of the club now apply to direct debit and payment requests, so their names no longer start with “Direct debit”
- Database: two new columns for fees (last request, last error)

## 0.4.14-dev.1 (2026-12-28)

- The menu of the start page is divided into the groups “Fees”, “Direct debit” and “Setup”
- No change to the database

## 0.4.13-dev.1 (2026-12-28)

- New page “Member numbers”: shows who does not have a number yet and assigns the missing ones after confirmation
- An administrator creates the profile field if it is missing. It is the same as in Mitgliedsbeitrag and is kept when Finance is removed
- New settings “Roles with member number” and “Format of the member number”
- Duplicate numbers are reported but not changed
- No change to the database

## 0.4.12-dev.1 (2026-12-28)

- Payments are now available as two lists: “Payments for the fee year” and “Payments in the financial year” (1 January to 31 December)
- The member number of the payer is in all lists as soon as the profile field exists. Finance does not create it yet and does not assign numbers yet
- No change to the database

## 0.4.11-dev.1 (2026-12-28)

- Download lists as Excel and CSV: fees and payments of a year, control list for a collection and a list for form letters to everybody who could not get an e-mail
- Only people who may manage bank details get the lists for a collection. The full IBAN is only in the control list, and is shortened there too after the collection has been completed
- Texts in the lists can never be executed as a formula
- No change to the database

## 0.4.10-dev.1 (2026-12-28)

- New first step of the collection, “Inform the payers”: sends each payer an e-mail with amount, day, mandate reference and creditor ID after confirmation. Nobody gets it twice, failed ones can be repeated
- Anyone without a valid e-mail address is in a separate list
- Each club can change subject and text. If a mandatory detail is missing in the text, it is not saved. The IBAN is always shortened in the e-mail
- Note if fewer than 14 days remain until the debit or if a collection is discarded that people have already been informed about
- Two new columns in the table of direct debits

## 0.4.9-dev.1 (2026-12-28)

- New page “Collect by direct debit”: choose the due date, check who can be collected from and download the SEPA file for the bank (format pain.008.001.08)
- If something is missing for somebody, only this person is left out of the file. If a mandate has not been used for more than 36 months, the person is skipped. If the last collection is unknown, Finance only warns
- Changes of account and changed mandate references are in the file and are deleted from the profile after completion
- Complete a collection: records all fees as paid. After that, only the last four digits of the IBAN stay stored with the collection
- While a collection is running, its fees are protected against changes and a second collection. A collection can be discarded as long as it is not completed
- Page and file are only for people who may manage bank details
- Four new settings for name, creditor ID, IBAN and BIC of the club, two new tables
- Finance does not send the advance notice to the payers yet. The file has been checked neither against the official schema nor with a bank

## 0.4.8-dev.1 (2026-12-28)

- New setting “Roles that manage accounts”: these roles see the full IBAN and can change account and mandate, but no other profile data. No role is selected by default

## 0.4.7-dev.1 (2026-12-28)

- New page “Accounts and mandates”: shows for each payer whether a direct debit is possible and what is missing. IBAN, BIC, mandate reference and date of the mandate are checked
- Edit account and mandate, separately for a correction, a new account with the mandate still valid and a new mandate. When the account changes, Finance remembers the details the bank needs for the next collection
- Assign missing mandate references together, existing ones stay unchanged
- The same profile fields as in Mitgliedsbeitrag are used. If they are missing, an administrator creates them at the push of a button
- Two new settings: use direct debit, off by default, and “Beginning of the mandate reference”
- No new tables. Finance does not create a file for the bank yet

## 0.4.6-dev.1 (2026-12-28)

- Record payments per fee: in full, in parts and as a chargeback. “Fees” shows what is open, paid or overpaid
- Collective recording for everybody who has paid their open amount in full
- The fee run no longer changes fees with payments by itself, it reports them. They cannot be deleted
- Close a year: fees are then locked against changes, payments can still be recorded. Only administrators reopen a year, with a reason
- New setting “Keep fees (years)”, default 10. Finance shows expired fees and only deletes them after confirmation by an administrator
- Two new tables, the update creates them

## 0.4.5-dev.1 (2026-12-28)

- New fee run: shows before saving which fees are new, changed, unclear, changed by hand or no longer calculated
- The fee run can be repeated as often as you like. There is only one fee per payer and year, fees changed by hand are kept, nothing is deleted
- Unclear fees are not saved. If a tariff or the relationship to the payer is incomplete, nothing is saved at all
- New page “Fees” with the stored fees per year. Amount and fee text can be changed by hand with a reason and reset again
- The fee text is made up of the texts of the tariffs and the year
- One new table, the update creates it. When the plugin is removed, the stored fees are deleted

## 0.4.4-dev.1 (2026-12-28)

- New page “Take over families” for clubs with Mitgliedsbeitrag: suggests the fee payer for each family role, connects unambiguous families together and lets you undo each takeover
- Unclear families are never guessed: several leaders, nobody with an IBAN, two family roles or already another payer
- New page “Comparison with Mitgliedsbeitrag”: stored fee next to the preview, per payer the same, explained or open
- Both pages are found under “Change from Mitgliedsbeitrag” and only for administrators
- Two new tables, the update creates them. Tariffs and fees do not change

## 0.4.3-dev.1 (2026-12-28)

- “Families and accession” explains which profile fields are available for the date of accession and leads to the profile fields. The empty entry is now called “Begin of the role”
- Help text and documentation recommend a separate profile field for the date of accession because the beginning of the role can differ after a change of role

## 0.4.2-dev.1 (2026-12-28)

- New field “Tariff group”, for example club and association. Within a group only one tariff should apply per person, between groups the amounts are added. After the update existing tariffs belong to the group “Verein” (club), the amounts do not change
- The tariff page warns if age limits in a group overlap or leave gaps
- The preview reports if several tariffs of a group apply to one person
- Missing date of birth: one line per person with the group concerned, a separate text if the place in the graduated tariff is uncertain. The place is only reported if it can change the amount
- Unclear totals are marked as “provisional”

## 0.4.1-dev.1 (2026-12-28)

- Cards are only as high as their content, even in themes that give the content area a fixed height
- Even spacing between the tariff cards and the rules for all tariffs

## 0.4.0-dev.1 (2026-12-28)

- New setting for the family tariff: “Applies from 2 people”. Single people then pay their other tariffs, for example the membership fee, even without a date of birth
- For existing tariffs the setting is off after the update, so nothing changes

## 0.3.1-dev.1 (2026-12-28)

- Notes on unclear payers name the recorded payers for each person and the solution
- Separate note if two people have entered each other as payer
- With two possible payers neither of them is calculated until it is clear who pays
- Note if the selected relationship type has been deleted
- The option to create the relationship type for fee payers stays available if another relationship type is already selected

## 0.3.0-dev.1 (2026-12-28)

- Guide and checklist for the change from Mitgliedsbeitrag
- Page with suggestions for tariffs and settings from the roles of Mitgliedsbeitrag, read only
- The card of a family tariff always shows which tariffs it replaces, even if there are none
- Help texts speak of the fee payer instead of the main member

## 0.2.0-dev.1 (2026-12-28)

- Fee preview for real members without saving anything
- Families through the relationship type for fee payers, date of accession from a profile field
- Actual birthday as key date, calculation by months
- Exit and end of a role pro rata, one-time fees only in the year of accession
- Family tariffs can replace other tariffs
- The setting for the beginning of the fee is dropped

## 0.1.0-dev.1 (2026-12-28)

First framework: menu, settings, tariff list, calculation core, tests, German and English.
