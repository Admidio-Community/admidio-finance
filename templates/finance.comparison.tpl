{include 'finance.wizard.step.tpl'}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>
        <p class="mb-2">{$l10n->get('PLG_FINANCE_COMPARE_DESC')}</p>
        <p class="mb-0">{$l10n->get('PLG_FINANCE_COMPARE_YEAR')}</p>
    </div>
</div>

<nav class="d-flex justify-content-between align-items-center gap-2 mb-3" aria-label="{$l10n->get('PLG_FINANCE_YEARS')}">
    <a class="btn btn-secondary" href="{$urlPrevious}"><i class="bi bi-chevron-left" aria-hidden="true"></i> {$year - 1}</a>
    <span class="fs-5 fw-semibold" aria-current="page">{$year}</span>
    <a class="btn btn-secondary" href="{$urlNext}">{$year + 1} <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
</nav>

{if $error}
    <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_RULES_INVALID')}</div>
    </div>
{elseif !$found}
    <p>{$l10n->get('PLG_FINANCE_COMPARE_NO_FIELD')}</p>
{else}
    {if $isOtherYear}
        <div class="alert alert-warning d-flex gap-2" role="note">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_COMPARE_OTHER_YEAR', array($year, $currentYear))}</div>
        </div>
    {/if}
    <section class="card admidio-card mb-3" style="min-height: 0" aria-label="{$l10n->get('PLG_FINANCE_COMPARE_TOTAL')}">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-7 col-sm-5 fw-normal text-body-secondary">{$l10n->get('PLG_FINANCE_COMPARE_TOTAL')} · {$l10n->get('PLG_FINANCE_COMPARE_OLD')}</dt>
                <dd class="col-5 col-sm-7 fw-semibold text-nowrap">{$totalOld|escape}</dd>
                <dt class="col-7 col-sm-5 fw-normal text-body-secondary">{$l10n->get('PLG_FINANCE_COMPARE_TOTAL')} · {$l10n->get('PLG_FINANCE_COMPARE_NEW')}</dt>
                <dd class="col-5 col-sm-7 fw-semibold text-nowrap mb-0"><a href="{$urlPreview}">{$totalNew|escape}</a></dd>
            </dl>
            {if $former > 0}
                <p class="small text-body-secondary mb-0 mt-2">{$l10n->get('PLG_FINANCE_COMPARE_FORMER', array($former))}</p>
            {/if}
        </div>
    </section>

    <nav aria-label="{$l10n->get('PLG_FINANCE_COMPARE')}">
        <ul class="nav nav-pills flex-wrap gap-1 mb-3">
            {foreach $tabs as $tab}
                <li class="nav-item">
                    <a class="nav-link border{if $tab.active} active{/if}" href="{$tab.url}"{if $tab.active} aria-current="page"{/if}>{$tab.label|escape} ({$tab.count})</a>
                </li>
            {/foreach}
        </ul>
    </nav>

    <section class="card admidio-card" style="min-height: 0" aria-label="{$l10n->get('PLG_FINANCE_PAYERS')}">
        <div class="card-body">
            {if count($rows) === 0}
                <p class="mb-0 text-body-secondary">{$l10n->get('PLG_FINANCE_COMPARE_NONE')}</p>
            {/if}
            <ul class="list-unstyled mb-0">
                {foreach $rows as $row}
                    <li class="py-3{if !$row@first} border-top{/if}">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <span class="fw-semibold text-break">{$row.name|escape}</span>
                            {if $row.difference !== ''}<span class="badge text-bg-warning fw-normal align-self-center">{$row.difference|escape}</span>{/if}
                        </div>
                        <div class="small">
                            {$l10n->get('PLG_FINANCE_COMPARE_OLD')}: <span class="text-nowrap">{$row.old|escape}</span> ·
                            {$l10n->get('PLG_FINANCE_COMPARE_NEW')}: <span class="text-nowrap">{$row.new|escape}</span>
                        </div>
                        {foreach $row.notes as $note}
                            <div class="small text-body-secondary"><i class="bi bi-info-circle" aria-hidden="true"></i> {$note|escape}</div>
                        {/foreach}
                        {if $canExplain}
                            <form class="mt-2" action="{$urlSave}" method="post">
                                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                                <input type="hidden" name="payer" value="{$row.id}">
                                <label class="form-label small mb-1" for="adm_finance_explain_{$row.id}">{$l10n->get('PLG_FINANCE_COMPARE_REASON')}</label>
                                <div class="input-group">
                                    <input class="form-control" type="text" name="text" id="adm_finance_explain_{$row.id}" value="{$row.text|escape}" maxlength="{$maxLength}">
                                    <button class="btn btn-secondary" type="submit">{$l10n->get('SYS_SAVE')}</button>
                                </div>
                            </form>
                        {/if}
                    </li>
                {/foreach}
            </ul>
            {if $more > 0}
                <p class="border-top pt-3 mb-0">{$l10n->get('PLG_FINANCE_MORE_ENTRIES', array($more))}</p>
            {/if}
        </div>
    </section>
{/if}
{include 'finance.wizard.nav.tpl'}
