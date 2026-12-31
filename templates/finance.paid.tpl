{include 'finance.wizard.step.tpl'}
{if $message !== ''}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$message|escape}</div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_PAID_DESC')}</div>
</div>

<nav class="d-flex justify-content-between align-items-center gap-2 mb-3" aria-label="{$l10n->get('PLG_FINANCE_YEARS')}">
    <a class="btn btn-secondary" href="{$urlPrevious}"><i class="bi bi-chevron-left" aria-hidden="true"></i> {$year - 1}</a>
    <span class="fs-5 fw-semibold" aria-current="page">{$year}</span>
    <a class="btn btn-secondary" href="{$urlNext}">{$year + 1} <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
</nav>

{if !$found}
    <p>{$l10n->get('PLG_FINANCE_PAID_NO_FIELD')}</p>
{elseif !$hasFees}
    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_PAID_NO_FEES')} <a class="alert-link" href="{$urlRun}">{$l10n->get('PLG_FINANCE_RUN')}</a></div>
    </div>
{else}
    <nav aria-label="{$l10n->get('PLG_FINANCE_PAID_FEES')}">
        <ul class="nav nav-pills flex-wrap gap-1 mb-3">
            {foreach $tabs as $tab}
                <li class="nav-item">
                    <a class="nav-link border{if $tab.active} active{/if}" href="{$tab.url}"{if $tab.active} aria-current="page"{/if}>{$tab.label|escape} ({$tab.count})</a>
                </li>
            {/foreach}
        </ul>
    </nav>

    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_paid_help">
        <div class="card-body">
            <p id="adm_finance_paid_help">{$help|escape}</p>
            {if count($rows) === 0}
                <p class="mb-0 text-body-secondary">{$l10n->get('PLG_FINANCE_COMPARE_NONE')}</p>
            {else}
                <form action="{$urlSave}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <ul class="list-unstyled mb-0">
                        {foreach $rows as $row}
                            <li class="border-top py-3">
                                {if $canSelect}
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="paid[{$row.id}]" value="{$row.key}" id="adm_finance_paid_{$row.id}"{if $isChecked} checked{/if}>
                                        <label class="form-check-label fw-semibold text-break" for="adm_finance_paid_{$row.id}">{$row.name|escape}</label>
                                    </div>
                                {else}
                                    <div class="fw-semibold text-break">{$row.name|escape}</div>
                                {/if}
                                <div class="small">
                                    {$l10n->get('PLG_FINANCE_PAID_AMOUNT')}: <span class="text-nowrap">{$row.paid|escape}</span> ·
                                    {$l10n->get('PLG_FINANCE_PAID_FEE')}: <span class="text-nowrap">{$row.fee|escape}</span>
                                </div>
                                {foreach $row.payments as $payment}
                                    <div class="small text-body-secondary text-break">{$payment|escape}</div>
                                {/foreach}
                                {foreach $row.notes as $note}
                                    <div class="small"><i class="bi bi-info-circle" aria-hidden="true"></i> {$note|escape}</div>
                                {/foreach}
                            </li>
                        {/foreach}
                    </ul>
                    {if $more > 0}
                        <p class="border-top pt-3 mb-0">{$l10n->get('PLG_FINANCE_MORE_ENTRIES', array($more))}</p>
                    {/if}
                    {if $canSelect}
                        <div class="border-top pt-3 mt-3">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PAID_SAVE')}</button>
                        </div>
                    {/if}
                </form>
            {/if}
            {if $unpaid > 0}
                <p class="small text-body-secondary border-top pt-3 mt-3 mb-0">{$l10n->get('PLG_FINANCE_PAID_UNPAID', array($unpaid))}</p>
            {/if}
        </div>
    </section>
{/if}

{if count($runs) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_runs">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_runs">{$l10n->get('PLG_FINANCE_FAMILIES_RUNS')}</h2>
            <p class="small text-body-secondary">{$l10n->get('PLG_FINANCE_PAID_RUNS_DESC')}</p>
            <ul class="list-unstyled mb-0">
                {foreach $runs as $run}
                    <li class="border-top py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="text-break">{$run.year} · {$run.time|escape}{if $run.user !== ''} · {$run.user|escape}{/if} · {$l10n->get('PLG_FINANCE_PAID_COUNT', array($run.count))}</span>
                        <span>
                            <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_run_{$run@index}" aria-expanded="false" aria-controls="adm_finance_run_{$run@index}">
                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FAMILIES_UNDO')}
                            </button>
                        </span>
                        <form class="collapse w-100" id="adm_finance_run_{$run@index}" action="{$urlUndo}" method="post">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <input type="hidden" name="run" value="{$run.id|escape}">
                            <div class="d-flex flex-wrap align-items-center gap-2 py-2">
                                <span>{$l10n->get('PLG_FINANCE_PAID_UNDO_CONFIRM', array($run.count))}</span>
                                <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_FAMILIES_UNDO_NOW')}</button>
                            </div>
                        </form>
                    </li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}
{include 'finance.wizard.nav.tpl'}
