{include 'finance.collection.obstacles.tpl'}

<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_due_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_due_title">{$l10n->get('PLG_FINANCE_DUE_DATE')}</h2>
        <form action="{$urlPage}" method="get">
            <input type="hidden" name="mode" value="collection_new">
            <input type="hidden" name="year" value="{$year}">
            <label class="form-label" for="adm_finance_due_date">{$l10n->get('PLG_FINANCE_DUE_DATE_LABEL')}</label>
            <div class="d-flex flex-wrap gap-2">
                <input class="form-control w-auto" type="date" id="adm_finance_due_date" name="date" value="{$dueDate}" min="{$today}" required aria-describedby="adm_finance_due_help">
                <button class="btn btn-secondary" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DUE_DATE_APPLY')}</button>
            </div>
            <div class="form-text" id="adm_finance_due_help">{$l10n->get('PLG_FINANCE_DUE_DATE_DESC')}</div>
        </form>
        {if $isMoved}
            <div class="alert alert-info d-flex gap-2 mt-3 mb-0" role="status">
                <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
                <div>{$l10n->get('PLG_FINANCE_DUE_DATE_MOVED', array($dueDateText))}</div>
            </div>
        {/if}
        {if $isShort}
            <div class="alert alert-warning d-flex gap-2 mt-3 mb-0" role="note">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
                <div>{$l10n->get('PLG_FINANCE_DUE_DATE_SHORT')}</div>
            </div>
        {/if}
    </div>
</section>

{if count($groups.left_out) > 0}
    <section class="card admidio-card border-warning mb-4" style="min-height: 0" aria-labelledby="adm_finance_left_out_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_left_out_title">{$l10n->get('PLG_FINANCE_COLLECTION_LEFT_OUT')} ({count($groups.left_out)})</h2>
            <p>{$l10n->get('PLG_FINANCE_COLLECTION_LEFT_OUT_DESC')}</p>
            <ul class="list-unstyled mb-0">
                {foreach $groups.left_out as $row}
                    <li class="border-top py-3 d-flex justify-content-between align-items-center gap-3">
                        <div class="text-break">
                            <span class="fw-semibold">{$row.name|escape}</span> · <span class="text-nowrap">{$row.amount|escape}</span>
                            {foreach $row.issues as $issue}
                                <span class="d-block small"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$issue|escape}</span>
                            {/foreach}
                        </div>
                        {if $row.url !== ''}<a class="btn btn-secondary flex-shrink-0" href="{$row.url}" aria-label="{$l10n->get('SYS_EDIT')}: {$row.name|escape}"><i class="bi bi-pencil-square" aria-hidden="true"></i></a>{/if}
                    </li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}

<form class="card admidio-card mb-4" style="min-height: 0" action="{$urlSave}" method="post" aria-labelledby="adm_finance_ready_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_ready_title">{$l10n->get('PLG_FINANCE_COLLECTION_READY')} ({count($groups.ready)})</h2>
        {if count($groups.ready) === 0}
            <p class="mb-0">{$l10n->get('PLG_FINANCE_COLLECTION_EMPTY')}</p>
        {else}
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <input type="hidden" name="date" value="{$dueDate}">
            <input type="hidden" name="fingerprint" value="{$fingerprint}">
            <p>{$l10n->get('PLG_FINANCE_COLLECTION_READY_DESC')}</p>
            <ul class="list-unstyled">
                {foreach $groups.ready as $row}
                    <li class="border-top">
                        <label class="d-flex align-items-center gap-3 py-3 fw-normal">
                            <input class="form-check-input flex-shrink-0 mt-0" type="checkbox" name="skip[]" value="{$row.uuid}" aria-label="{$l10n->get('PLG_FINANCE_COLLECTION_SKIP')}: {$row.name|escape}">
                            <span class="flex-grow-1 text-break"><span class="fw-semibold">{$row.name|escape}</span>
                                {if $row.hasChange}<span class="badge text-bg-info fw-normal text-wrap text-start">{$l10n->get('PLG_FINANCE_COLLECTION_CHANGE')}</span>{/if}
                                <span class="d-block small text-body-secondary">{$row.account|escape}</span>
                                {foreach $row.issues as $issue}
                                    <span class="d-block small"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$issue|escape}</span>
                                {/foreach}
                            </span>
                            <span class="fw-semibold text-nowrap">{$row.amount|escape}</span>
                        </label>
                    </li>
                {/foreach}
                <li class="border-top py-3 d-flex justify-content-between gap-2 fw-semibold"><span>{$l10n->get('PLG_FINANCE_COLLECTION_TOTAL')}</span><span class="text-nowrap">{$total|escape}</span></li>
            </ul>
            <p>{$l10n->get('PLG_FINANCE_COLLECTION_PREPARE_DESC')}</p>
            <button class="btn btn-primary" type="submit"{if count($obstacles) > 0} disabled{/if}><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COLLECTION_PREPARE', array($dueDateText))}</button>
        {/if}
    </div>
</form>

{if count($groups.no_account) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_no_account_title">
        <div class="card-body">
            <h2 class="card-title h5 d-flex justify-content-between align-items-center gap-2 mb-0">
                <span id="adm_finance_no_account_title">{$l10n->get('PLG_FINANCE_ACCOUNTS_NONE')} ({count($groups.no_account)})</span>
                <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_no_account" aria-expanded="false" aria-controls="adm_finance_no_account" aria-labelledby="adm_finance_no_account_title"><i class="bi bi-chevron-expand" aria-hidden="true"></i></button>
            </h2>
            <ul class="list-unstyled mb-0 mt-3 collapse" id="adm_finance_no_account">
                {foreach $groups.no_account as $row}
                    <li class="border-top py-2 d-flex justify-content-between gap-2"><span class="text-break">{$row.name|escape}</span><span class="text-nowrap">{$row.amount|escape}</span></li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}
