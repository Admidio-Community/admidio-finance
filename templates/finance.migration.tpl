{if $created > 0}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_MIGRATION_CREATED', array($created))} <a class="alert-link" href="{$urlTariffs}">{$l10n->get('PLG_FINANCE_NAME')}</a></div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_MIGRATION_DESC')}</div>
</div>

{if !$found}
    <p>{$l10n->get('PLG_FINANCE_MIGRATION_NOT_FOUND')}</p>
{else}
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-secondary" href="{$urlFamilies}"><i class="bi bi-people-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FAMILIES')}</a>
        <a class="btn btn-secondary" href="{$urlCompare}"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COMPARE')}</a>
        {if $urlPaid !== ''}<a class="btn btn-secondary" href="{$urlPaid}"><i class="bi bi-cash-coin" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PAID_FEES')}</a>{/if}
    </div>
    {if $prefixMissing}
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_MIGRATION_PREFIX_MISSING')}</div>
        </div>
    {/if}

    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_migration_settings">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_migration_settings">{$l10n->get('PLG_FINANCE_RULES')}</h2>
            <dl class="row mb-0">
                {foreach $settings as $setting}
                    <dt class="col-sm-5 col-lg-4 text-body-secondary fw-normal">{$setting.label|escape}</dt>
                    <dd class="col-sm-7 col-lg-8 text-break">{$setting.value|escape}</dd>
                {/foreach}
            </dl>
        </div>
    </section>

    {if count($suggestions) === 0}
        <p>{$l10n->get('PLG_FINANCE_MIGRATION_NO_ROLES')}</p>
    {/if}
    <form action="{$urlCreate}" method="post">
    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
    <div class="row row-cols-1 row-cols-md-2 g-3 mb-4">
        {foreach $suggestions as $suggestion}
            <div class="col">
                <article class="card admidio-card h-100 my-0" aria-labelledby="adm_finance_suggestion_{$suggestion@index}">
                    <div class="card-body">
                        <h2 class="card-title h5 text-break" id="adm_finance_suggestion_{$suggestion@index}">{$suggestion.name|escape}</h2>
                        <span class="badge bg-body text-body border ms-0">{$suggestion.source|escape}</span>
                        {if $suggestion.amount !== ''}
                            <p class="fs-4 fw-semibold text-break my-2">{$suggestion.amount|escape}</p>
                        {/if}
                        <dl class="row small mb-0 mt-2">
                            <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_TYPE')}</dt>
                            <dd class="col-6 mb-1">{$suggestion.type|escape}</dd>
                            {if $suggestion.role !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('SYS_ROLE')}</dt>
                                <dd class="col-6 mb-1 text-break">{$suggestion.role|escape}</dd>
                            {/if}
                            <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_PER')}</dt>
                            <dd class="col-6 mb-1">{$suggestion.per|escape}</dd>
                            {if $suggestion.period !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('SYS_CONTRIBUTION_PERIOD')}</dt>
                                <dd class="col-6 mb-1">{$suggestion.period|escape}</dd>
                            {/if}
                        </dl>
                        {if $suggestion.isReady || $suggestion.isWaiting}
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" name="tariff[]" value="{$suggestion.key}" id="adm_finance_create_{$suggestion@index}"{if $suggestion.isReady} checked{/if}>
                                <label class="form-check-label fw-normal" for="adm_finance_create_{$suggestion@index}">{$l10n->get('PLG_FINANCE_MIGRATION_CREATE')}</label>
                                {if $suggestion.isWaiting}<div class="small">{$suggestion.state}</div>{/if}
                            </div>
                        {else}
                            <p class="small fw-semibold mb-0 mt-3"><i class="bi {if $suggestion.exists}bi-check-circle-fill text-success{else}bi-hand-index{/if}" aria-hidden="true"></i> {$suggestion.state}</p>
                        {/if}
                        {foreach $suggestion.notes as $note}
                            <p class="small mb-0 mt-2"><i class="bi bi-info-circle" aria-hidden="true"></i> {$note|escape}</p>
                        {/foreach}
                        {if count($suggestion.families) > 0}
                            <button class="btn btn-secondary mt-3 collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#adm_finance_families_{$suggestion@index}" aria-expanded="false" aria-controls="adm_finance_families_{$suggestion@index}">
                                <i class="bi bi-chevron-expand" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MIGRATION_OLD_ROLES')} ({count($suggestion.families)})
                            </button>
                            <div class="collapse" id="adm_finance_families_{$suggestion@index}">
                                <ul class="small mb-0 mt-2">
                                    {foreach $suggestion.families as $family}<li class="text-break">{$family|escape}</li>{/foreach}
                                </ul>
                            </div>
                        {/if}
                    </div>
                </article>
            </div>
        {/foreach}
    </div>
    {if $canCreate}<button class="btn btn-primary mb-4" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MIGRATION_CREATE_SELECTED')}</button>{/if}
    </form>
{/if}
