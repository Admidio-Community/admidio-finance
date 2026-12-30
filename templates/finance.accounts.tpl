{if $assigned > 0 || $status === 'saved' || $status === 'created'}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{if $assigned > 0}{$l10n->get('PLG_FINANCE_MANDATES_ASSIGNED', array($assigned))}{elseif $status === 'created'}{$l10n->get('PLG_FINANCE_ACCOUNT_FIELDS_CREATED')}{else}{$l10n->get('PLG_FINANCE_ACCOUNT_SAVED')}{/if}</div>
    </div>
{/if}
{if !$hasFields}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_fields_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_fields_title">{$l10n->get('PLG_FINANCE_ACCOUNT_FIELDS')}</h2>
            <p>{$l10n->get('PLG_FINANCE_ACCOUNT_FIELDS_DESC')}</p>
            {if $isAdministrator}
                <form action="{$urlFields}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ACCOUNT_FIELDS_CREATE')}</button>
                </form>
            {else}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_ACCOUNT_FIELDS_ADMIN')}</p>
            {/if}
        </div>
    </section>
{else}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_ACCOUNTS_NOTE')}{if !$canEdit} {$l10n->get('PLG_FINANCE_ACCOUNTS_READ_ONLY')}{/if}</div>
    </div>
    {if count($suggestions) > 0}
        <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_assign_title">
            <div class="card-body">
                <h2 class="card-title h5" id="adm_finance_assign_title">{$l10n->get('PLG_FINANCE_MANDATES_ASSIGN')} ({count($suggestions)})</h2>
                <p>{$l10n->get('PLG_FINANCE_MANDATES_ASSIGN_DESC')}</p>
                <button class="btn btn-secondary collapsed mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_assign_list" aria-expanded="false" aria-controls="adm_finance_assign_list">{$l10n->get('PLG_FINANCE_MANDATES_SHOW')}</button>
                <ul class="list-unstyled collapse" id="adm_finance_assign_list">
                    {foreach $suggestions as $suggestion}
                        <li class="border-top py-2 d-flex flex-wrap justify-content-between gap-2"><span class="text-break">{$suggestion.name|escape}</span><span class="text-break">{$suggestion.reference|escape}</span></li>
                    {/foreach}
                </ul>
                <form action="{$urlAssign}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MANDATES_ASSIGN')}</button>
                </form>
            </div>
        </section>
    {/if}
    {foreach $groups as $group => $payers}
        <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_{$group}_title">
            <div class="card-body">
                <h2 class="card-title h5 d-flex justify-content-between align-items-center gap-2 mb-0">
                    <span id="adm_finance_{$group}_title">{$titles[$group]} ({count($payers)})</span>
                    {if count($payers) > 0}
                        <button class="btn btn-secondary{if $group !== 'incomplete'} collapsed{/if}" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_{$group}" aria-expanded="{if $group === 'incomplete'}true{else}false{/if}" aria-controls="adm_finance_{$group}" aria-labelledby="adm_finance_{$group}_title">
                            <i class="bi bi-chevron-expand" aria-hidden="true"></i>
                        </button>
                    {/if}
                </h2>
                <ul class="list-unstyled mb-0 mt-3 collapse{if $group === 'incomplete'} show{/if}" id="adm_finance_{$group}">
                    {foreach $payers as $payer}
                        <li class="border-top py-3 d-flex justify-content-between align-items-center gap-3">
                            <div class="text-break">
                                <span class="fw-semibold">{$payer.name|escape}</span>
                                {if $payer.hasChange}<span class="badge text-bg-info fw-normal text-wrap text-start">{$l10n->get('PLG_FINANCE_ACCOUNT_HAS_CHANGE')}</span>{/if}
                                {if $payer.iban !== '' || $payer.reference !== ''}
                                    <span class="d-block small text-body-secondary">{if $payer.iban !== ''}{$payer.iban|escape}{if $payer.holder !== ''} · {$payer.holder|escape}{/if}{/if}{if $payer.reference !== ''}{if $payer.iban !== ''} · {/if}{$payer.reference|escape}{if $payer.date !== ''} ({$payer.date|escape}){/if}{/if}</span>
                                {/if}
                                {foreach $payer.issues as $issue}
                                    <span class="d-block small"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$issue|escape}</span>
                                {/foreach}
                            </div>
                            {if $canEdit}
                                <a class="btn btn-secondary flex-shrink-0" href="{$payer.url}" aria-label="{$l10n->get('SYS_EDIT')}: {$payer.name|escape}"><i class="bi bi-pencil-square" aria-hidden="true"></i></a>
                            {/if}
                        </li>
                    {/foreach}
                </ul>
            </div>
        </section>
    {/foreach}
{/if}
