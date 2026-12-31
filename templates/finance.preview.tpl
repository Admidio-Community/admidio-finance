{include 'finance.wizard.step.tpl'}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_PREVIEW_NOTE')}</div>
</div>

{include 'finance.years.tpl'}

{if $error}
    <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>
            {$l10n->get('PLG_FINANCE_RULES_INVALID')}
            {if $urlPreferences !== ''}<a class="alert-link" href="{$urlPreferences}">{$l10n->get('SYS_SETTINGS')}</a>{/if}
        </div>
    </div>
{else}
    {if count($notices) > 0}
        <section class="card admidio-card border-warning mb-4" style="min-height: 0" aria-labelledby="adm_finance_notices">
            <div class="card-body">
                <h2 class="card-title h5" id="adm_finance_notices">
                    <i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTICES')} ({count($notices)})
                </h2>
                <ul class="list-unstyled mb-0">
                    {foreach $notices as $notice}
                        <li class="py-2{if !$notice@last} border-bottom{/if}">
                            {$notice.text|escape}
                            {if count($notice.lines) > 0}
                                <ul class="small mb-0 mt-1">
                                    {foreach $notice.lines as $line}
                                        <li class="text-break">
                                            <span class="fw-semibold">{$line.person|escape}:</span>
                                            {foreach $line.details as $detail}{$detail|escape}{if !$detail@last}; {/if}{/foreach}
                                        </li>
                                    {/foreach}
                                </ul>
                            {/if}
                            {if $notice.withRelation && $relation !== ''}
                                <div class="small text-body-secondary text-break mt-1">
                                    {$l10n->get('PLG_FINANCE_NOTICE_RELATION')} {$relation|escape}{if $urlSources !== ''} · <a href="{$urlSources}">{$l10n->get('PLG_FINANCE_SOURCES')}</a>{/if}
                                </div>
                            {/if}
                            {if $notice.people !== '' || $notice.tariff !== ''}
                                <div class="small fw-semibold text-break">
                                    {$notice.people|escape}{if $notice.people !== '' && $notice.tariff !== ''} · {/if}{$notice.tariff|escape}
                                </div>
                            {/if}
                        </li>
                    {/foreach}
                </ul>
            </div>
        </section>
    {/if}

    <section class="card admidio-card" style="min-height: 0" aria-labelledby="adm_finance_fees">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <h2 class="card-title h5 mb-0" id="adm_finance_fees">{$l10n->get('PLG_FINANCE_PAYERS')} ({count($fees)})</h2>
                <span class="d-flex align-items-center gap-2">{if $isProvisional}<span class="badge text-bg-warning fw-normal">{$l10n->get('PLG_FINANCE_PROVISIONAL')}</span>{/if}<span class="fs-5 fw-semibold">{$total|escape}</span></span>
            </div>
            {if count($fees) === 0}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_NO_FEES')}</p>
            {/if}
            {foreach $fees as $fee}
                <div class="border-top">
                    <button class="btn w-100 text-body text-start d-flex justify-content-between align-items-center gap-2 px-1 py-3 collapsed" type="button"
                        data-bs-toggle="collapse" data-bs-target="#adm_finance_fee_{$fee.id}" aria-expanded="false" aria-controls="adm_finance_fee_{$fee.id}">
                        <span class="text-break"><i class="bi bi-chevron-expand" aria-hidden="true"></i> {$fee.name|escape}</span>
                        <span class="d-flex flex-wrap justify-content-end align-items-center gap-2">{if $fee.isProvisional}<span class="badge text-bg-warning fw-normal">{$l10n->get('PLG_FINANCE_PROVISIONAL')}</span>{/if}<span class="fw-semibold text-nowrap">{$fee.amount|escape}</span></span>
                    </button>
                    <div class="collapse" id="adm_finance_fee_{$fee.id}">
                        <ul class="list-unstyled small px-1 pb-3 mb-0">
                            {foreach $fee.items as $item}
                                <li class="d-flex justify-content-between gap-2 py-1">
                                    <span class="text-break">{$item.tariff|escape} · {$item.person|escape}{if $item.details !== ''} ({$item.details|escape}){/if}</span>
                                    <span class="text-nowrap">{$item.amount|escape}</span>
                                </li>
                            {/foreach}
                            {if $fee.calculated !== ''}
                                <li class="d-flex justify-content-between gap-2 py-1 border-top">
                                    <span>{$l10n->get('PLG_FINANCE_CALCULATED')}</span>
                                    <span class="text-nowrap">{$fee.calculated|escape}</span>
                                </li>
                            {/if}
                        </ul>
                    </div>
                </div>
            {/foreach}
            {if count($fees) > 0}
                <div class="border-top pt-3">
                    <a class="btn btn-primary" href="{$urlRun}"><i class="bi bi-save" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RUN_OPEN')}</a>
                    <div class="small text-body-secondary mt-2">{$l10n->get('PLG_FINANCE_RUN_OPEN_DESC')}</div>
                </div>
            {/if}
        </div>
    </section>
{/if}
{include 'finance.wizard.nav.tpl'}
