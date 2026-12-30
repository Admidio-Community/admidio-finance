<div class="card admidio-card mb-4" style="min-height: 0">
    <div class="card-body">
        <h2 class="card-title h5 text-break">{$item.partner|escape}</h2>
        <p class="text-break">{$item.purpose|escape}</p>
        <p class="text-body-secondary">{$item.kind|escape} · {$item.date|escape}{if $item.due !== ''} · <span{if $item.isOverdue} class="text-danger-emphasis fw-bold"{/if}>{if $item.isOverdue}{$l10n->get('PLG_FINANCE_ITEM_OVERDUE', array($item.due))}{else}{$l10n->get('PLG_FINANCE_ITEM_UNTIL', array($item.due))}{/if}</span>{/if}</p>
        {if $item.status !== ''}<p><span class="badge text-bg-secondary ms-0">{$item.status|escape}</span></p>{/if}
        {if $item.reason !== ''}<p class="text-break">{if $item.isDeclined}{$l10n->get('PLG_FINANCE_EXPENSE_DECLINED_BY', array($item.decidedBy))|escape}{else}{$l10n->get('PLG_FINANCE_ITEM_CLOSED_BY', array($item.decidedBy))|escape}{/if}: {$item.reason|escape}</p>{elseif $item.decidedBy !== ''}<p class="text-break">{$l10n->get('PLG_FINANCE_EXPENSE_APPROVED_BY', array($item.decidedBy))|escape}</p>{/if}
        <div class="d-flex justify-content-between gap-3 border-top py-1"><span>{$l10n->get('PLG_FINANCE_EXPORT_AMOUNT')}</span><span class="text-nowrap">{$item.amount|escape}</span></div>
        <div class="d-flex justify-content-between gap-3 border-top py-1"><span>{$l10n->get('PLG_FINANCE_PAID')}</span><span class="text-nowrap">{$item.paid|escape}</span></div>
        {if $isOpen}
            <div class="d-flex justify-content-between gap-3 border-top py-1 fw-bold"><span>{$l10n->get('PLG_FINANCE_OPEN')}</span><span class="text-nowrap">{$item.rest|escape}</span></div>
            {if $isEditable}<a class="btn btn-secondary mt-3" href="{$urlEdit}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('SYS_EDIT')}</a>{/if}
        {/if}
    </div>
</div>
{if $entries}
    <h2 class="h5">{$l10n->get('PLG_FINANCE_BOOKINGS')}</h2>
    <form class="mb-4" action="{$urlRelease}" method="post">
        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
        {foreach $entries as $entry}
            <div class="border-top py-2">
                <div class="d-flex justify-content-between gap-3"><a class="text-break" href="{$entry.url}">{$entry.text|escape}</a><span class="text-nowrap">{$entry.amount|escape}</span></div>
                {if $entry.status !== ''}<span class="badge text-bg-secondary ms-0">{$entry.status|escape}</span>{/if}
                {if !$isSubmitted}<button class="btn btn-link px-0" type="submit" name="entry" value="{$entry.uuid}">{$l10n->get('PLG_FINANCE_ITEM_RELEASE')}<span class="visually-hidden"> {$entry.text|escape}</span></button>{/if}
            </div>
        {/foreach}
    </form>
{/if}
{if $isSubmitted}
    <p>{if $isOwn}{$l10n->get('PLG_FINANCE_EXPENSE_OWN')}{else}{$l10n->get('PLG_FINANCE_EXPENSE_APPROVE_DESC')}{/if}</p>
    {if !$isOwn}
        <form class="mb-3" action="{$urlApprove}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_EXPENSE_APPROVE')}</button>
        </form>
    {/if}
    <details class="mb-4">
        <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_EXPENSE_DECLINE')}</summary>
        <form action="{$urlDecline}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <label class="form-label" for="adm_finance_expense_reason">{$l10n->get('PLG_FINANCE_ITEM_REASON')}</label>
            <textarea class="form-control focus-ring mb-2" id="adm_finance_expense_reason" name="reason" rows="2" maxlength="250" required></textarea>
            <p class="form-text">{$l10n->get('PLG_FINANCE_EXPENSE_DECLINE_DESC')}</p>
            <button class="btn btn-secondary" type="submit"><i class="bi bi-x-circle" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_EXPENSE_DECLINE')}</button>
        </form>
    </details>
{/if}
{if $candidates}
    <details class="mb-3">
        <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_ITEM_ASSIGN')}</summary>
        <form action="{$urlAssign}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <label class="form-label" for="adm_finance_item_entry">{$l10n->get('PLG_FINANCE_ITEM_ENTRY')}</label>
            <select class="form-select mb-3" id="adm_finance_item_entry" name="entry" required>
                <option value=""></option>
                {foreach $candidates as $candidate}<option value="{$candidate.uuid}">{$candidate.text|escape}</option>{/foreach}
            </select>
            <button class="btn btn-secondary" type="submit"><i class="bi bi-link-45deg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ITEM_ASSIGN')}</button>
        </form>
    </details>
{/if}
{if $isOpen}
    <details class="mb-4">
        <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_ITEM_CLOSE')}</summary>
        <form action="{$urlClose}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <label class="form-label" for="adm_finance_item_reason">{$l10n->get('PLG_FINANCE_ITEM_REASON')}</label>
            <textarea class="form-control focus-ring mb-3" id="adm_finance_item_reason" name="reason" rows="2" maxlength="250" required></textarea>
            <button class="btn btn-secondary" type="submit"><i class="bi bi-x-circle" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ITEM_CLOSE')}</button>
        </form>
    </details>
{/if}
