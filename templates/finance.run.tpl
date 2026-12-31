{include 'finance.wizard.step.tpl'}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_RUN_NOTE')}</div>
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
    {if $isClosed}
        <div class="alert alert-secondary d-flex gap-2" role="note">
            <i class="bi bi-lock-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_YEAR_CLOSED_NOTE')} <a class="alert-link" href="{$urlFees}">{$l10n->get('PLG_FINANCE_FEES')} {$year}</a></div>
        </div>
    {/if}
    {if $isBlocked}
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_RUN_BLOCKED')} <a class="alert-link" href="{$urlPreview}">{$l10n->get('PLG_FINANCE_PREVIEW')}</a></div>
        </div>
    {elseif $openNotices > 0}
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_RUN_NOTICES')} <a class="alert-link" href="{$urlPreview}">{$l10n->get('PLG_FINANCE_PREVIEW')}</a></div>
        </div>
    {/if}

    {if $canBeSaved}
        <form class="mb-4" action="{$urlSave}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <input type="hidden" name="fingerprint" value="{$fingerprint}">
            <button class="btn btn-primary" type="submit"><i class="bi bi-save" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RUN_SAVE', array($saveCount))}</button>
        </form>
    {elseif !$isBlocked && !$isClosed}
        <p>{$l10n->get('PLG_FINANCE_RUN_NOTHING')} <a href="{$urlFees}">{$l10n->get('PLG_FINANCE_FEES')} {$year}</a></p>
    {/if}

    {foreach $groups as $group}
        <section class="card admidio-card mb-3{if $group.status === 'provisional' || $group.status === 'paid' || $group.status === 'gone'} border-warning{/if}" style="min-height: 0" aria-labelledby="adm_finance_group_{$group.status}">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <h2 class="card-title h5 mb-0" id="adm_finance_group_{$group.status}">{$group.title|escape} ({count($group.rows)})</h2>
                    <span class="fw-semibold text-nowrap">{$group.total|escape}</span>
                </div>
                <p class="small text-body-secondary mt-2">{$group.description|escape}{if $group.status === 'provisional'} <a href="{$urlPreview}">{$l10n->get('PLG_FINANCE_PREVIEW')}</a>{elseif $group.status === 'gone' || $group.status === 'paid'} <a href="{$urlFees}">{$l10n->get('PLG_FINANCE_FEES')}</a>{/if}</p>
                {assign var='isOpen' value=$group.status !== 'same' && $group.status !== 'create'}
                <button class="btn btn-secondary{if !$isOpen} collapsed{/if}" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_rows_{$group.status}" aria-expanded="{if $isOpen}true{else}false{/if}" aria-controls="adm_finance_rows_{$group.status}">
                    <i class="bi bi-chevron-expand" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RUN_SHOW')}
                </button>
                <ul class="list-unstyled mb-0 mt-3 collapse{if $isOpen} show{/if}" id="adm_finance_rows_{$group.status}">
                    {foreach $group.rows as $row}
                        <li class="border-top py-2 d-flex justify-content-between gap-2">
                            <span class="text-break">
                                <span class="fw-semibold">{$row.name|escape}</span>
                                <span class="d-block small text-body-secondary">{$row.text|escape}</span>
                                {if $row.note !== ''}<span class="d-block small">{$row.note|escape}</span>{/if}
                            </span>
                            <span class="text-nowrap">{$row.amount|escape}</span>
                        </li>
                    {/foreach}
                </ul>
            </div>
        </section>
    {foreachelse}
        <p>{$l10n->get('PLG_FINANCE_NO_FEES')}</p>
    {/foreach}
{/if}
{include 'finance.wizard.nav.tpl'}
