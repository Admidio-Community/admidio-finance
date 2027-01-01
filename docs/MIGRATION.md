# Change from Mitgliedsbeitrag to Finance

**English** · [Deutsch](UMSTIEG-MITGLIEDSBEITRAG.md)

As of 1 January 2027, Finance 0.4.80-dev.1. Compared with the source code of Mitgliedsbeitrag (Membership Fee) 6.1.0, 7.0.0-beta.5 and the state for 7.0.0 of 1 January 2027, which is not released yet. All names and amounts are invented.

[First things first](#first-things-first) · [The assistant](#the-assistant) · [Mitgliedsbeitrag 6 and 7](#mitgliedsbeitrag-6-and-7) · [Changing later](#changing-later) · [Role mapping](#role-mapping) · [Differences](#why-amounts-can-differ) · [Limits](#limits-of-the-suggestions)

## First things first

**No club has to do anything today.** Finance is not approved for production use yet. Only try the change in a test copy.

- Both plugins may be installed side by side. Mitgliedsbeitrag stays responsible until the switch, and fees are only collected there.
- Finance does not change any data of Mitgliedsbeitrag before the last step. Only that step deletes something, and only after confirmation.
- Nobody has to copy IBANs, account holders or mandates. Both plugins use the same profile fields. As long as Mitgliedsbeitrag collects the fees, changes made in Finance take effect there at once.
- **Remove Mitgliedsbeitrag only when the assistant recommends it**, and do not use its page “Uninstall”. Before version 7.0.0 both can delete bank accounts and mandates, see [Mitgliedsbeitrag 6 and 7](#mitgliedsbeitrag-6-and-7).

## The assistant

“Change from Mitgliedsbeitrag” is behind the gear icon in Finance. The start page also points to it while the change is in progress. Only administrators can open it.

- The assistant has six steps. The progress is stored **per organization**, and you can stop at any time.
- The steps open one after the other. “Complete this step” leads on, all points have to be ticked for it. Step 6 ends with the deletion.
- Steps 2 to 4 count as done by themselves if there is nothing to do.
- The pages behind steps 3 to 6 show for example “Step 3 of 6 · Tariffs and families” at the top and “Back” and “Next” at the bottom. “Next” is highlighted as soon as nothing is left to do on the page. It never completes a step, this is only possible on the overview. The page “Create a common role” and the deletion list only have “Back”.

**Collecting in Finance is locked until step 5 is completed and Mitgliedsbeitrag 7 is disabled**, also for administrators. New collections, SEPA files and advance notices are not possible until then. Finance shows this message:

> Collecting with Finance is locked until the step "Switch over" of the change is completed and Mitgliedsbeitrag is disabled here. Otherwise both plugins could collect the same fees.

Finance does not assign member numbers automatically during this time either. Both only applies where data of Mitgliedsbeitrag exist. If version 7 is enabled again before the end of step 6, the lock returns.

### Before the first step: keep earlier fees

Mitgliedsbeitrag 6 and 7 stores only **one** fee and **one** date of payment per person. New values replace the old ones. Therefore Finance can only take over this last state and no earlier years.

- [ ] Make a backup of the database and the files. Keep it together with old exports from Mitgliedsbeitrag.
- [ ] If you need earlier fees, look them up in the change history of Admidio **before step 6**. “Change history” in the profile of the person leads there. For fee and date of payment it shows the time, “Previous value” and “New value”, but not the year of the fee.

Limits of the change history, checked in the code of Admidio 6.0.0 Beta 3 and 6.1-dev:

- **Once the profile fields are deleted, Admidio does not show their entries any more**, not even to administrators. This applies after step 6 and after the page “Uninstall” of Mitgliedsbeitrag. The entries stay in the database.
- It only contains changes from the time when it was enabled. In a new installation it is enabled for profile data. Clubs that come from Admidio 4 keep their setting from then. It is in Administration → Preferences → “Change history”.
- If a “Retention period of the change history (days)” is set there, Admidio deletes older entries.
- If “Suspend change log” was enabled in Mitgliedsbeitrag, recalculations and recorded payments are missing, for example.
- At first the page only shows the last 365 days, unless the club has changed this. Extend the period for older entries.
- Administrators and everybody who may edit the profile of the person can see it. A club can restrict it to administrators.

### 1. Prepare

To confirm:

- [ ] “There is a current backup of the database and the files of Admidio.”
- [ ] “The last collection with Mitgliedsbeitrag is completed and all payments are recorded there.”

Recommended before:

- Run the “Tests” under Tools in Mitgliedsbeitrag and correct the errors.
- Update the stored fees, because step 4 compares them. It is best to use a **test copy**: run and save the “Recalculation” with the mode “Overwrite”, then the individual contributions. Leave “not paid” and the selection of roles empty, otherwise members are missing. **Do not recalculate in a running club only for the comparison**, this overwrites the stored fees.

### 2. Settings

The assistant shows six values: “Key date for the age”, “Move the key date by months”, “Minimum amount”, “Round down to whole amounts”, “Date of accession” and “Format of the member number”.

- [ ] “Take over the values” stores everything that is clear. If everything was clear, the step is done.
- [ ] If a value says “please check”, enter it in the settings of Finance yourself. Then confirm: “I have checked the other values and entered them in the settings of Finance.”

Good to know:

- Mitgliedsbeitrag determines the age on 31 December of the **previous** year. In Finance this is the key date “31 December”, moved by -12 months. The assistant includes an offset that is set in Mitgliedsbeitrag.
- “with the previous format the numbers would begin with 1 again” means that no existing member number fits the format.
- Missing dates of accession can be entered together under Finance → gear icon → “Families and accession”. Without a date Mitgliedsbeitrag charges the whole year, Finance uses the begin of the role.
- Enter the date of birth of everybody who has a tariff with an age limit or tiers.

### 3. Tariffs and families

First “Take over families”, then “Suggested tariffs”.

**Take over families**

- [ ] If there is no relationship to the payer yet, first select or create the type “Fee payer”. The page leads there.
- [ ] Look through the list under “Clear” and choose “Connect the selected families”. Watch out for roles that contain two families. The page only recognizes them by several leaders.
- [ ] Go through “Please confirm” and “Choose the payer” one by one.
- [ ] Under “Clarify first” the data contradict each other. Correct the roles or relationships in the profile.
- [ ] If something is wrong, choose “Undo” under “Previous takeovers”. Only the relationships created by that takeover are deleted.

Example: the role “Fam100 Muster” contains Anna (leader), Tom and Mia. The page enters Anna as payer for Tom and Mia, and nothing for Anna.

**Suggested tariffs**

- [ ] Tick the tariffs that fit and choose “Create the selected tariffs”. The [table below](#role-mapping) explains the types.
- [ ] For several family roles open “Create a common role”, check the list and choose “Create role and tariff”. Only the payers become members, with the previous begin of their membership. The payer of all these families has to be confirmed first.

Leave fees and periods in the old roles as they are, and keep the old family roles until the change is completed. The step can be completed as soon as there is at least one tariff. If something is still open, you confirm deliberately: “Tariffs and families are complete. Whatever is still open is not needed.”

### 4. Compare

- [ ] Open “Comparison with Mitgliedsbeitrag”. It compares the fees that Mitgliedsbeitrag stored in the profiles most recently with those of Finance. The overview also offers the year before and after. Choose the year that Mitgliedsbeitrag calculated last. Mitgliedsbeitrag stores the fee without a year, so the page cannot check this. It warns if the year is not the current one.
- [ ] Clarify every row under “Open”. If the difference is right, enter the reason and save it. The row then moves to “Explained”.
- [ ] Confirm: “The fees are the same or the differences are explained.”

The step cannot be completed while there are differences without an explanation. The compared year also applies to step 5.

| Payer | Mitgliedsbeitrag | Finance | Explanation | Group |
| --- | --- | --- | --- | --- |
| Muster, Anna | €260 | €260 | | Same |
| Beispiel, Bernd | – | €24 | Left in June, see [below](#why-amounts-can-differ) | Explained |

### 5. Switch over

Get the approval of the board first. Then in this order:

- [ ] Switch on “Payments” under Finance → gear icon → Modules, otherwise paid fees cannot be taken over.
- [ ] Open the “Preview of the fees”, clarify the notes and choose “Next” for the “Fee run”. Choose “Store fees” there.
- [ ] Open “Take over paid fees”. Everything under “Exact match” has to be taken over before the step can be completed. Look at “Please check” one by one. Whatever is left there and under “Not possible yet” counts as open in Finance. A takeover can be undone as long as none of its payments has a return.
- [ ] Check under “Fees” whether the total of the open fees is right.
- [ ] Version 7: **disable Mitgliedsbeitrag in Administration → Extensions, but do not remove it yet**. This does not apply to version 6.
- [ ] Confirm: “From now on only Finance calculates and collects fees. The list of open fees has been checked.”

Now Finance is responsible and can collect fees. Before the first real collection:

- [ ] Switch on the module “Direct debit” and go through the group “Incomplete” under “Accounts and mandates”.
- [ ] Have the bank check a test file. Because of the lock it can only be created now, or before in a test copy that has already been switched over. No bank has accepted a file from Finance yet.
- [ ] Transfer the e-mail text of the advance notice by hand. Finance has no placeholders for address, phone, birthday, bank and member number.

### 6. Complete the change

There is no hurry with this step. Finance can already be used normally.

- [ ] Remove Mitgliedsbeitrag, but only as the assistant says, see [Mitgliedsbeitrag 6 and 7](#mitgliedsbeitrag-6-and-7). The removal applies to all organizations. If the assistant names other organizations that still need Mitgliedsbeitrag, they have to switch over first.
- [ ] Open “Show what will be deleted” and check the list.
- [ ] Tick “I have a backup and want to delete these data permanently.” and choose “Delete permanently”. Afterwards the data can only be restored from a backup.

| Is deleted, only in this organization | Is always kept |
| --- | --- |
| Settings and e-mail texts of Mitgliedsbeitrag | IBAN, BIC and bank |
| Role for the access to Mitgliedsbeitrag, unless it is still needed | Account holder with address and e-mail |
| Menu entry of Mitgliedsbeitrag | All mandate fields |
| Profile fields for fee, fee text, paid and due date, unless Finance uses them | Member number and date of accession |

## Mitgliedsbeitrag 6 and 7

| | Version 6 | Version 7 |
| --- | --- | --- |
| Runs with | Admidio 5. Admidio 6 only lists it and does not run it any more. | Admidio 6 |
| Step 5 | Nothing to disable | Disable it in Administration → Extensions |
| Step 6 | Remove it in Administration → Extensions. Admidio 6 only deletes the folder, even if the confirmation mentions all data. | Update it to 7.0.0 if necessary. Remove it as soon as the assistant recommends it |
| Page “Uninstall” | **Never use it**, it deletes bank accounts and mandates | **Never use it** before 7.0.0. Since 7.0.0 it only disables the plugin, but it is not needed |

**What the page “Uninstall” deletes:** in 6.1.0 and 7.0.0-beta.5 it deletes the profile fields with mandates, member number and date of accession of the organization and all settings there. It also deletes IBAN, BIC, bank and account holder as soon as no other organization has the plugin set up. The assistant warns about this page for every version that still deletes data.

**What the removal of version 7 deletes:** since 7.0.0 nothing as long as Finance is installed. Profile fields, settings, e-mail texts and access roles of all organizations stay until step 6 cleans up ([PR 217](https://github.com/rmbinder/Mitgliedsbeitrag/pull/217)). 7.0.0-beta.5 still deletes all of this. Without Finance every version 7 deletes everything.

**Still using a beta of version 7?** Update it to 7.0.0 before you remove it. The assistant checks the program code of the installed version. As long as it would delete data, the assistant says “Leave Mitgliedsbeitrag installed and only disabled for now.” Step 6 waits then, but Finance is fully usable.

**Still using Admidio 5?** Finance needs Admidio 6. Complete the last collection and calculate the fees one last time while version 6 still runs. Then update Admidio and install Finance. Version 7 is not needed for the change, because the assistant reads the stored data.

## Changing later

**Today:** the assistant is part of Finance. There is no version 1.0 yet.

**Planned:**

- The assistant is available in all releases 1.x.
- It is dropped in 2.0. Finance then only detects data of Mitgliedsbeitrag, refers to 1.x and locks collecting until the switch has been made.

Whoever changes after the release of 2.0 proceeds like this:

1. Install the last release 1.x of Finance.
2. Go through the assistant in every organization concerned and complete the change.
3. Only then update to 2.0 or later.

Do not remove Mitgliedsbeitrag until then, otherwise the data for the change are missing.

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
| Somebody of a family role leaves during the year, monthly, quarterly or half-yearly fee | Since 7.0.0 the leaving date of the payer counts, before that the one of the last member of the role ([PR 218](https://github.com/rmbinder/Mitgliedsbeitrag/pull/218)) | Every tariff counts for the months in which it applies |
| Family without a leader and without an IBAN | Since 7.0.0 the first member of the role pays, before that the last one | You choose the payer on the page for the families |
| Joined later in year | After joining only | Already in yearly preview |
| One-time fee | As long as role is assigned when recalculating | Joining year only |
| Missing joining date | Full year | Role start |
| New common role without joining date | Not applicable | New role start; preserve original date |
| Multiplier for part of year | Whole amount | Months with role membership |
| Individual contributions | Separate calculation/minimum/rounding, not assigned to family payer | One combined calculation per payer |

## Limits of the suggestions

- The assistant only creates tariffs after confirmation and does not change existing ones. A common role is only created on its own page with a preview. Relationships are only created on “Take over families” and only after confirmation.
- Relationships apply to all organizations of an installation and have no begin or end date.
- Only active roles with a fee and a contribution period in the current organization are read.
- Age and family roles are recognized by their name, as in Mitgliedsbeitrag. If the prefix for family roles is empty there, all roles count as families and the assistant points this out.
- Set up the role checks (obligation and exclusion) in the settings of Finance again. Instead of single pairs there is a group of roles of which only one is allowed.
- The comparison does not recalculate Mitgliedsbeitrag. It only shows what is stored there.
- Fee texts, invoices and e-mail texts are not taken over. Bank accounts and mandates are already in the shared profile fields.

See also the [historical takeover plan](UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md) (German).
