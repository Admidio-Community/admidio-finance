# Manual test guide for 0.4.23-dev.1 to 0.4.63-dev.1

**English** · [Deutsch](PRUEFUNG.md) · [Automated tests](TESTING.md)

Status: 29 December 2026. Each section tests a new feature independently and can be ticked off. Nothing here is approved for production. The historical heading is retained; sections 33 and 34 also cover 0.4.64 and 0.4.65.

## Preparation

1. Test only in a test installation, with a backup and without real bank details.
2. Disable or redirect outgoing email to avoid contacting real people.
3. Install `finance-0.4.63-dev.1.zip`. It includes all steps. For incremental testing, install the packages in order. Rolling back requires the backup.
4. For sections 1, 2, 8 and 9, also install the membership application test package. Its version number is unchanged. If version 4.0.0-beta.3 is already installed, replace its files.
5. Under Finance → gear → Families and joining, select the payer relationship and a profile field for the joining date.

## 1. Accepting an application with a payer (0.4.23)

- [ ] Submit a test membership application and open it as an approver. A payer selection is available.
- [ ] Choose a payer and accept the application. Under Fees → New members, the person appears with payer and joining date; the profile also contains the membership number.
- [ ] Change the Finance setting for the joining date when accepting a membership application and accept another person. The joining date now corresponds to the board decision, if the application asks for it.

If data of Mitgliedsbeitrag exist, Finance only assigns a number on acceptance after the switch, once Mitgliedsbeitrag is disabled. This is intentional.

## 2. Payer name and membership number in email (0.4.24)

- [ ] The application form shows the optional field for the payer's name. Enter a name and submit.
- [ ] The application displays the name as a hint. No payer is selected automatically; the approver always decides.
- [ ] Insert `#member_number#` into the acceptance email and accept the application. The email contains the membership number.

## 3. Adding joining dates (0.4.25)

- [ ] Open Finance → gear → Families and joining and choose to add missing joining dates.
- [ ] The list shows everyone without a joining date and suggests the start of membership. Compare several dates with the profiles.
- [ ] Leave only two people selected and save. Both disappear from the list; all others remain.
- [ ] Review the fee preview. People whose role started later are marked and not selected because their fee could change.

## 4. Checking roles (0.4.26)

- [ ] In Finance preferences, select appropriate roles for mandatory fees and mutually exclusive roles.
- [ ] Open Finance → Analysis → Check roles. It lists people without a role with a tariff and people in mutually exclusive roles. It changes nothing.
- [ ] Clear both settings. The menu item disappears (since 0.4.32).

## 5. Creating tariffs during migration (0.4.27)

The Mitgliedsbeitrag plugin must be configured in the test installation.

- [ ] Open Finance → gear → Change from Mitgliedsbeitrag, complete the first two steps, open the suggested tariffs, select a suggestion and create the selected tariffs.
- [ ] The tariff is listed. Compare amount, period and age limits with Mitgliedsbeitrag.
- [ ] Reopen the suggested tariffs. This tariff is marked as existing and is not created again.
- [ ] Initiate removal of Mitgliedsbeitrag in the plugin manager, read the warning and **cancel**.

Several family roles become one common role on a page of their own with a preview. The payers have to be confirmed first.

## 6. Mandate reference and payment purpose (0.4.28)

Only with direct debit enabled and fictional account details.

- [ ] Set the number in the mandate reference to membership number and enable names in the payment purpose.
- [ ] Under Fees → Bank details and mandates, assign missing references. New references contain the membership number; existing references do not change. People without one receive the internal number as before.
- [ ] Prepare a collection. The payment purpose contains the names, including all people covered by a family payment. Long texts are truncated.
- [ ] Discard the collection. Do not submit the file to a bank.

## 7. Configuring an umbrella organization (0.4.29)

- [ ] Open Finance → gear → Umbrella organizations and create one, e.g. Member (€40) and Family (€20, main member required).
- [ ] Assign a person to the Family level. Without a number, a hint appears with the organization's name.
- [ ] The fee preview includes the umbrella organization fee as a separate line.
- [ ] Choose monthly pro-rata calculation (since 0.4.33). A person who joined in October pays 3 of 12 months in the preview.
- [ ] Disable collection for the umbrella organization. The amounts disappear; the consent date is now missing.

If a separate tariff has calculated this fee previously, delete it afterwards to avoid duplicate charges.

## 8. Choosing membership in the application (0.4.30)

- [ ] Set one tariff to offer self-payment in the membership application, and the family tariff to offer both. The latter appears twice, for the first and further family members. Also offer both variants for child and youth tariffs, shown as without family in the club and family already in the club. Enable the offer option for the umbrella organization levels.
- [ ] The form shows both tariffs with amounts and a toggle for the umbrella organization, but does not show the honorary membership tariff.
- [ ] Choose family membership and the Family organization level. The form asks for payer and main member; it cannot be submitted without the main member's umbrella membership number.
- [ ] Offer a tariff with an age limit, e.g. youth up to 17. If date of birth is required, the application rejects an unsuitable age. Otherwise it only displays a hint.

If all members pay through the same role, age and family still determine the fee. The family-member choice ensures a payer is recorded.

## 9. Reviewing acceptance (0.4.30)

- [ ] Open the application using the acceptance review option. The submitted information appears beside the selections, together with a hint about whether the payer was found.
- [ ] Attempt acceptance without a payer. A message appears and the person remains an applicant.
- [ ] Choose a payer, change the level and accept. Finance contains the confirmed data, not the original application values.
- [ ] Disable all offers. The application and application list look as before.

## 10. Reporting list (0.4.39)

- [ ] Open the reporting list for the umbrella organization and download pending reports as Excel. New people appear as joins, with a blank number if none was assigned.
- [ ] Mark as reported. Pending reports are empty; the full list shows everyone with reporting dates.
- [ ] Change a person's level or reported profile field, e.g. address. They appear as a change, with the changed field named.
- [ ] Enter an end date for a person. They appear as a departure with the last day.

## 11. Modules (0.4.40)

- [ ] After updating, open Finance → gear → Modules. Everything previously used is enabled.
- [ ] Disable Payments. Direct debit and Payment requests are also disabled. Save.
- [ ] The corresponding pages are absent from the menu, and Fees no longer shows outstanding amounts.
- [ ] Disable Umbrella organizations. The fee preview no longer includes those fees and the application contains no organization.
- [ ] Re-enable everything. Payments, collections and organizations remain unchanged.

## 12. Financial year (0.4.41)

- [ ] Under Fees, read the Payments in the financial year description. The default is 1 January to 31 December.
- [ ] In preferences, set the financial year start month to 7. The period is now 1 July to 30 June, and the list contains only payments from that period.
- [ ] Restore your own starting month, or 1 for the calendar year.

## 13. Cash book accounts (0.4.42)

- [ ] Enable Cash book in Finance → gear → Modules. Accounts and cash boxes appears behind the gear.
- [ ] Create a bank account with opening balance and select it for fee payments.
- [ ] Create a cash box. The IBAN field disappears and a maximum balance appears. A negative opening balance is rejected.
- [ ] Create a reserve with a purpose.
- [ ] Select a role permitted to book entries for the cash box. It then appears beside the account.
- [ ] Hide one account and delete a test account.

## 14. Cash book entries (0.4.43)

- [ ] Under Finance → gear → Categories and cost centers, create an income category, an expense category and one for pass-through amounts.
- [ ] Save an income entry with immediate booking. It receives number 1 and the closing balance increases.
- [ ] Save an entry without immediate booking. It appears at the top as a draft and is not counted. Booking it assigns the next number.
- [ ] Split €100 into €60 income and the rest pass-through. The overview shows both separately.
- [ ] Attempt to spend more than the cash box contains. This is rejected.
- [ ] Reverse a posted entry and use the draft. The original remains and a reversing entry is added.
- [ ] Choose finalization at month-end in preferences, book an entry and edit it. History shows old and new values.
- [ ] Close a past month under Closing and audit. No further entries can be booked in it. **Only try in the test installation; month-end closing cannot yet be reversed.**
- [ ] Sign in as someone with rights only to the cash box. They see only its entries and nothing else in Finance.

## 15. Cash book receipts (0.4.44)

- [ ] Select a PDF when recording an entry and book it immediately. The receipt appears and opens but can no longer be removed.
- [ ] On a phone, open an entry and photograph a receipt. A posted entry marks it as submitted later.
- [ ] Attach a receipt to a draft and remove it again.
- [ ] Rename a text file to `.jpg` and upload it. This is rejected.
- [ ] Since 0.4.68: switch off JavaScript in the browser and upload an upright phone photo that contains its location. Open the receipt, save it and look at its properties: the photo is upright and contains no location.
- [ ] Check that the web server does not serve the receipt directory: put a text file `test.txt` without real data into the folder `adm_my_files/finance/receipts/`. The installation URL ending in `/adm_my_files/finance/receipts/test.txt` must be denied. Delete the file afterwards. The URL of the folder alone is not enough, because nginx normally refuses it without a block as well. Apache blocks the folder with the file `.htaccess`. **With nginx, the operator must block access to `adm_my_files`**, e.g. `location ^~ /adm_my_files/ { deny all; }`.
- [ ] Backups must now include the database **and** the `adm_my_files/finance` directory.

## 16. Transfers, cash count and entries list (0.4.45)

- [ ] Transfer money from the bank account to the cash box. Both balances are correct; income and expenses do not change.
- [ ] Specify a later arrival date. Between the dates the money is absent from both accounts because it is in transit.
- [ ] Reverse one side of the transfer. The other side is reversed as well.
- [ ] Save a cash count with the correct amount. It appears among previous counts.
- [ ] Save a cash count with a differing amount and category. The difference is booked.
- [ ] Fill in the reason no receipt is required. The list no longer shows the missing receipt hint.
- [ ] Download the entries list as Excel and CSV and open both.

## 17. Fees in the cash book (0.4.46)

- [ ] Under Cash book → Book fees, select one fee category and a separate category for the share of each umbrella organization.
- [ ] Record a partial fee payment and select an account. The entry appears in the cash book; the umbrella organization's share is paid first.
- [ ] Open the payment in the cash book and reverse the booking. It appears again under Book fees and can be deleted from the fee.
- [ ] Complete a collection. Its payments appear together under Book fees and can be booked as one sum.
- [ ] Record a chargeback. The balance decreases by its amount. The bank charge is booked as a separate expense.
- [ ] Check the remaining amount for the umbrella organization under pass-through amounts.
- [ ] Disable Cash book. Payments can still be recorded as before.

## 18. Receipt numbers with a custom pattern (0.4.47)

- [ ] Assign an abbreviation to each cost center, then save the receipt-number pattern `{KS}-{NNN}`. The page shows an example.
- [ ] Create two entries with the same and one with a different cost center. Each cost center has its own sequence.
- [ ] Create a transfer. Both sides have the same number with T.
- [ ] Change the pattern. The old one remains valid for the current financial year, as explained on the page.
- [ ] Leave the pattern blank if receipt numbers are unnecessary. Entries then have only their gapless sequence number.

## 19. Bank statements (0.4.48)

Use only fictional bank statements in this test installation.

- [ ] Enter the bank account IBAN under Accounts and cash boxes. The plugin recognizes which account a file belongs to.
- [ ] Obtain test transactions in CAMT.053 or CSV format, open Bank statements in Finance and import the file. The number of new transactions is correct.
- [ ] Import the same file again. Nothing is added.
- [ ] Choose to book an open transaction as new. Date, amount, name and purpose are already filled in. The next transaction of the same counterparty also suggests category and cost center.
- [ ] Book an expense manually before importing the statement. A unique matching entry is assigned immediately; otherwise candidates are offered.
- [ ] Once all movements are resolved, the bank and cash book agree. The page shows entries absent from statements.
- [ ] Reverse an assigned entry. The movement is open again.

## 20. Fees from a bank statement (0.4.49)

First select the categories under Book fees.

- [ ] Import a fee transfer. If the IBAN, mandate reference or name is known, the matching fee is shown below the transaction. Select it and save. The fee is paid and the entry appears in the cash book.
- [ ] If there is no suggestion, choose to assign a fee and select it.
- [ ] When someone pays more than the outstanding amount, keep the fee amount and select a category for the rest, e.g. donations.
- [ ] Complete a collection and import the bank statement containing its consolidated credit. All payments from the collection appear as one suggestion. If the bank has deducted a charge first, the amount differs and no suggestion appears.
- [ ] Import a returned direct debit and choose chargeback of a fee. The fee is outstanding again and the bank charge is in its own category.
- [ ] When someone pays several fees by one transfer, record each payment on the same day without selecting an account. They then appear here as a single suggestion.

## 21. Rules and retention period for names (0.4.50)

- [ ] Under Bank statements, open suggestion rules and create one, e.g. Stadtwerke for an electricity category. When booking a matching transaction as new, the category is preselected.
- [ ] Set the retention period for names from bank statements to one month and sign in again. At the bottom of Bank statements, the old names and IBANs option appears if resolved transactions are older.
- [ ] Remove the names. The statement says Without name, and cash book entries are unchanged. Import the same file again: no duplicate movement appears.
- [ ] Restore the proper retention period. The default is 24 months.

## 22. Cash audit (0.4.51)

Testing requires a past financial year containing some entries, e.g. 2025. Account opening balances must predate those entries.

- [ ] Enable Cash audit under Modules. Select a cash-audit role in preferences and assign a test user who otherwise has no Finance rights.
- [ ] Close all months of the year under Closing and audit. Before then, the year cannot be released for audit.
- [ ] Sign in as the test user: no entries are visible yet. Then as treasurer release the year under Cash audit. The test user now sees its entries and receipts, but no other Finance pages.
- [ ] As the test user, open an entry and mark it checked, proceeding to the next. Ask a question on another entry.
- [ ] As treasurer answer the question. As the test user mark it resolved.
- [ ] Add a receipt to an already checked entry. It reappears among unchecked entries, with a notice that it changed.
- [ ] Complete the audit. If not all entries were checked, confirm sampling. Completion is not possible with an unresolved question.

## 23. Year-end closing and audit emails (0.4.52)

- [ ] Open the year from section 22 under Closing and audit. Year-end closing at the bottom shows all account balances. An unsettled pass-through item triggers a warning.
- [ ] Close the year. If the audit is incomplete, explicitly confirm this; it is recorded.
- [ ] Next year's opening balances match the closing balances. The audit of the closed year can no longer be opened.
- [ ] Enable audit emails in preferences, with email redirected only. On release and reply, auditors receive email; when a question is asked, the role managing fees receives email. The person who clicks the button does not receive their own notification.

## 24. Deputies and handover (0.4.53)

- [ ] Select a deputy treasurer role in preferences and assign a test user who otherwise has no Finance rights. They can view the cash book but cannot book entries.
- [ ] As the test user, start deputizing with a reason and book an entry. The entry marks the name as acting on behalf of the treasurer. The cash audit offers a filter for entries made by deputies.
- [ ] As treasurer end the deputization in the cash book. The test user can no longer book entries.
- [ ] Open handover at the bottom of Closing and audit and print it. Compare balances and open items.

## 25. Cash report and audit report (0.4.54 and 0.4.55)

- [ ] Open Analysis → Cash report. Compare opening balance, closing balance and result with your test figures.
- [ ] Choose the day before the membership meeting in the reporting date field and display the report.
- [ ] Print opens a view without the menu. Save it as PDF and review it.
- [ ] Open the cash audit report in a released audit. It contains questions, answers and the result.
- [ ] Enter a report letterhead in preferences (0.4.57). It appears at the top of the printout with the logo from the design settings.

## 26. Auditor package (0.4.56)

- [ ] Enter a password under Closing and audit and download the package.
- [ ] Open it with a program such as 7-Zip. Nothing can be read without the password. It contains entries and receipts.
- [ ] Since 0.4.69: before the password is entered, only neutral names such as `2026-0042-1.pdf` are visible. The column "Files in the package" of the list of entries names the files of each entry and their original names.

## 27. New start page (0.4.58)

- [ ] Open Finance. Compare annual fees, account balances and pending actions with your test figures.
- [ ] Change and save a tariff under Finance → gear → Tariffs. The tariff list reappears afterwards.

## 28. Sub-organizations (0.4.59)

Only required when sub-organizations exist.

- [ ] In the parent organization, select shared use under Finance → gear → Sub-organizations, and enable the plugin in the sub-organization.
- [ ] Sign in to the sub-organization and open Finance. The parent organization's name and figures are shown.
- [ ] At an account, select a sub-organization role for booking. A member of that role sees only this account in the sub-organization.
- [ ] Select no use. The menu item disappears in the sub-organization and its page cannot be opened.

## 29. Cash settlement of a sub-organization (0.4.60)

Only needed if a sub-organization maintains its own cash boxes.

- [ ] In the parent organization choose only own cash boxes, and create a cash box there with the same opening balance as the sub-organization.
- [ ] In the sub-organization create a cash box, categories and two entries in a past month. Fees and bank accounts are not available there.
- [ ] Close the month under Closing and audit and submit its cash settlement.
- [ ] The settlement appears among pending actions in the parent organization. Only totals are visible. Return it and submit it again from the sub-organization.
- [ ] Confirm. The parent organization's cash box now has the same balance as the sub-organization's.
- [ ] Enable showing individual entries and receipts. The parent organization can now open the receipts.

## 30. Open items and recurring entries (0.4.61)

- [ ] Enable Open items in Finance → gear → Modules. The new item appears in the Cash book menu.
- [ ] Create a €100 open item with a past due date. It is marked overdue and appears among pending actions on the start page.
- [ ] Create a €40 payment draft and book it. €60 remains outstanding.
- [ ] Reverse the entry. €100 is outstanding again.
- [ ] Assign an existing entry and release the assignment.
- [ ] Close the item without further payment. It appears among completed items.
- [ ] Under Recurring entries, create monthly rent with a due date in the previous month and create due drafts. Clicking a second time creates no duplicates.

## 31. Expenses (0.4.62)

- [ ] In Finance preferences, select a role for submitting expenses whose members otherwise have no access.
- [ ] Sign in as a member of that role. Finance shows only their own expenses.
- [ ] Submit an expense with a photo as receipt. It is rejected without either a receipt or a reason.
- [ ] With Finance access, it appears among pending actions. Open the entry and receipt and attempt to book it: this is possible only after approval.
- [ ] Approve the expense, add account and category in the entry and book it. The member now sees it as reimbursed.
- [ ] Reject a second expense with a reason. The member sees the reason.
- [ ] Submit an expense of your own. The approval button is absent.

## 32. Donations (0.4.63)

- [ ] Enable Donations under Modules and mark an income category as containing donations.
- [ ] Under Cash book → Donations enter association and tax office details from a test tax notice. A notice older than five years prevents issuance of a certificate.
- [ ] Book two donations from the same person, select both and issue a certificate. A member's address is prefilled.
- [ ] Print the certificate. It fits on one page, with a separate attachment listing the individual donations.
- [ ] Reverse one of the two entries. The plugin rejects this while the certificate is valid.
- [ ] Revoke the certificate with a reason and issue a new one. It has the next number.
- [ ] Compare the printout against the official sample and show it to the tax office or tax adviser before first actual use.

## 33. VAT and DATEV (0.4.64)

**VAT**

- [ ] Enable VAT under Modules and enter a rate of 19 in an income category.
- [ ] Book €119 in this category. Analysis → VAT shows €19 tax and €100 net.
- [ ] Change the category rate to 7. The old entry still counts at 19 percent.
- [ ] Reverse the entry. Tax is €0 again.
- [ ] Review the small-business thresholds in preferences and clarify with a tax adviser whether they apply to the association.

**DATEV**

- [ ] Enable DATEV export under Modules. The page lists accounts and categories still missing numbers.
- [ ] Enter adviser number, client number and account numbers provided by the tax office; use fictional numbers for testing.
- [ ] Download the file for one month and have the tax adviser test an import. Until then, the export is not considered verified.

## 34. New menu (0.4.65)

- [ ] The Finance start page shows at most three menus: Fees, Cash book and Analysis. Disabled modules are absent.
- [ ] The gear opens Settings with modules, tariffs, membership numbers and other infrequently changed items.
- [ ] Its last entry opens Admidio preferences. The button for modules, tariffs and further settings leads back.
- [ ] Sign in as someone who may manage Finance but is not an administrator. Modules, Families and joining, and Admidio preferences are absent behind the gear.

## 35. Appearance

- [ ] View the new pages on a phone in your own theme, light and dark.

## 36. Member number for registrations (0.4.73)

- [ ] In Admidio under Preferences → Finance, the text above the form names the roles of new registrations and says whether they get a number.
- [ ] The automatic assignment is off at first. Accept a test registration: the person has no number, and the start page of Finance shows under “To do” how many members have no member number.
- [ ] Turn the assignment on and accept another test registration. The number is in the profile immediately.
- [ ] Choose a role with member number only in the dialog after the acceptance. No number is assigned, but the person appears under “Member numbers”.

## What has already been tested

Historical results as reported in the German source as of 29 December 2026:

- Automated tests on PostgreSQL 15 and MariaDB 10.11 with fictional data.
- All Finance pages at mobile width in Admidio's standard theme. This theme has no dark mode, so Bootstrap dark colors were used to simulate it.
- Two concurrent membership-number assignment runs with 12 people each on both database engines: 24 distinct numbers.

## What has not been tested

- Real member data, the user's own theme and operation on the user's own server.
- Donation certificate validation by the tax office or a tax adviser.
- SEPA file at a bank (it is validated automatically against the official schema, see [testing](TESTING.md#sepa-schema)).
- Membership application in the browser on MariaDB and application form with email confirmation.
- Membership selection for a submitted paper application and in kiosk mode.
- Umbrella organization pages and membership choices in the application in dark mode.
- The warning about removing Mitgliedsbeitrag on the actual page; only its program logic has been tested.
