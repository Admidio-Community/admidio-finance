{include 'finance.wizard.step.tpl'}
{if $message !== ''}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$message|escape}</div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_FAMILIES_DESC')}</div>
</div>

{if !$found}
    <p>{$l10n->get('PLG_FINANCE_MIGRATION_NOT_FOUND')}</p>
{elseif !$hasType}
    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_FAMILIES_TYPE_MISSING')} <a class="alert-link" href="{$urlSources}">{$l10n->get('PLG_FINANCE_SOURCES')}</a></div>
    </div>
{elseif $prefixMissing}
    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_MIGRATION_PREFIX_MISSING')}</div>
    </div>
{else}
    <p>{$l10n->get('PLG_FINANCE_FAMILIES_TYPE')} <span class="fw-semibold">{$relation|escape}</span></p>
    {if !$isOwnType}
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_FAMILIES_TYPE_OTHER')} <a class="alert-link" href="{$urlSources}">{$l10n->get('PLG_FINANCE_SOURCES')}</a></div>
        </div>
    {/if}
    <nav aria-label="{$l10n->get('PLG_FINANCE_FAMILIES')}">
        <ul class="nav nav-pills flex-wrap gap-1 mb-3">
            {foreach $tabs as $tab}
                <li class="nav-item">
                    <a class="nav-link border{if $tab.active} active{/if}" href="{$tab.url}"{if $tab.active} aria-current="page"{/if}>{$tab.label|escape} ({$tab.count})</a>
                </li>
            {/foreach}
        </ul>
    </nav>

    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_families_help">
        <div class="card-body">
            <p id="adm_finance_families_help">{$help|escape}</p>
            {if count($families) === 0}
                <p class="mb-0 text-body-secondary">{$l10n->get('PLG_FINANCE_FAMILIES_NONE')}</p>
            {else}
                <form action="{$urlLink}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <ul class="list-unstyled mb-0">
                        {foreach $families as $family}
                            {assign var='fieldId' value="adm_finance_family_`$family.key`"}
                            <li class="border-top py-3">
                                {if $status === 'clear'}
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="family[{$family.key}]" value="{$family.payerId}" id="{$fieldId}" checked>
                                        <label class="form-check-label fw-semibold text-break" for="{$fieldId}">{', '|implode:$family.roles|escape}</label>
                                    </div>
                                {else}
                                    <div class="fw-semibold text-break">{', '|implode:$family.roles|escape}</div>
                                {/if}
                                {foreach $family.reasons as $reason}
                                    <div class="small"><i class="bi bi-info-circle" aria-hidden="true"></i> {$reason|escape}</div>
                                {/foreach}
                                {if count($family.concerned) > 0}
                                    <div class="small text-break">{$l10n->get('PLG_FINANCE_FAMILIES_CONCERNED')} {'; '|implode:$family.concerned|escape}</div>
                                {/if}
                                {if $family.payer !== ''}
                                    <div class="small text-break">
                                        {$l10n->get('PLG_FINANCE_RELATION_PAYER')}: <span class="fw-semibold">{$family.payer|escape}</span>
                                    </div>
                                {/if}
                                {if count($family.others) > 0}
                                    <div class="small text-body-secondary text-break">{if $family.payer !== ''}{$l10n->get('PLG_FINANCE_FAMILIES_PAYS_FOR')}{else}{$l10n->get('PLG_FINANCE_FAMILIES_MEMBERS')}{/if} {'; '|implode:$family.others|escape}</div>
                                {/if}
                                {if $status === 'confirm' || $status === 'choose'}
                                    <div class="row mt-2">
                                        <div class="col-md-6">
                                            <label class="form-label small mb-1" for="{$fieldId}">{$l10n->get('PLG_FINANCE_FAMILIES_WHO_PAYS')}</label>
                                            <select class="form-select" name="family[{$family.key}]" id="{$fieldId}">
                                                <option value="">{$l10n->get('PLG_FINANCE_FAMILIES_LATER')}</option>
                                                {foreach $family.candidates as $id => $name}
                                                    <option value="{$id}">{$name|escape}{if $id === $family.payerId} ({$l10n->get('PLG_FINANCE_FAMILIES_PROPOSAL')}){/if}</option>
                                                {/foreach}
                                            </select>
                                        </div>
                                    </div>
                                {/if}
                            </li>
                        {/foreach}
                    </ul>
                    {if $more > 0}
                        <p class="border-top pt-3 mb-0">{$l10n->get('PLG_FINANCE_MORE_ENTRIES', array($more))}</p>
                    {/if}
                    {if $status === 'clear' || $status === 'confirm' || $status === 'choose'}
                        <div class="border-top pt-3 mt-3">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-link-45deg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FAMILIES_LINK')}</button>
                        </div>
                    {/if}
                </form>
            {/if}
        </div>
    </section>
{/if}

{if count($runs) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_runs">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_runs">{$l10n->get('PLG_FINANCE_FAMILIES_RUNS')}</h2>
            <p class="small text-body-secondary">{$l10n->get('PLG_FINANCE_FAMILIES_RUNS_DESC')}</p>
            <ul class="list-unstyled mb-0">
                {foreach $runs as $run}
                    <li class="border-top py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="text-break">{$run.time|escape}{if $run.user !== ''} · {$run.user|escape}{/if} · {$l10n->get('PLG_FINANCE_FAMILIES_CONNECTIONS', array($run.count))}</span>
                        <span>
                            <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_run_{$run@index}" aria-expanded="false" aria-controls="adm_finance_run_{$run@index}">
                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FAMILIES_UNDO')}
                            </button>
                        </span>
                        <form class="collapse w-100" id="adm_finance_run_{$run@index}" action="{$urlUndo}" method="post">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <input type="hidden" name="run" value="{$run.id|escape}">
                            <div class="d-flex flex-wrap align-items-center gap-2 py-2">
                                <span>{$l10n->get('PLG_FINANCE_FAMILIES_UNDO_CONFIRM', array($run.count))}</span>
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
