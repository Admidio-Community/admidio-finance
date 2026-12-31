{if $assigned > 0 || $status === 'created'}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{if $assigned > 0}{$l10n->get('PLG_FINANCE_NUMBERS_ASSIGNED', array($assigned))}{else}{$l10n->get('PLG_FINANCE_NUMBERS_FIELD_CREATED')}{/if}</div>
    </div>
{/if}
{if $withMembershipFee}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_NUMBERS_MEMBERSHIP_FEE')}</div>
    </div>
{/if}
{if count($duplicates) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_duplicates_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_duplicates_title"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NUMBERS_DUPLICATES')} ({count($duplicates)})</h2>
            <p>{$l10n->get('PLG_FINANCE_NUMBERS_DUPLICATES_DESC')}</p>
            <ul class="list-unstyled mb-0">
                {foreach $duplicates as $duplicate}
                    <li class="border-top py-2 text-break"><span class="fw-semibold">{$duplicate.number|escape}</span>{foreach $duplicate.names as $name}<span class="d-block">{$name|escape}</span>{/foreach}</li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}
{if !$hasField}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_field_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_field_title">{$l10n->get('PLG_FINANCE_NUMBERS_FIELD')}</h2>
            <p>{$l10n->get('PLG_FINANCE_NUMBERS_FIELD_DESC')}</p>
            {if $isAdministrator}
                <form action="{$urlField}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NUMBERS_FIELD')}</button>
                </form>
            {else}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_ACCOUNT_FIELDS_ADMIN')}</p>
            {/if}
        </div>
    </section>
{else}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_missing_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_missing_title">{$l10n->get('PLG_FINANCE_NUMBERS_MISSING')}{if $isValid && $roles !== ''} ({count($suggestions)}){/if}</h2>
            {if !$isValid}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_NUMBERS_FORMAT_INVALID')}</p>
            {elseif $roles === ''}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_NUMBERS_NO_ROLES')}</p>
            {elseif count($suggestions) === 0}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_NUMBERS_COMPLETE')}</p>
            {else}
                <p>{$l10n->get('PLG_FINANCE_NUMBERS_MISSING_DESC')}</p>
                <ul class="list-unstyled">
                    {foreach $suggestions as $suggestion}
                        <li class="border-top py-2 d-flex flex-wrap justify-content-between gap-2"><span class="text-break">{$suggestion.name|escape}</span><span class="text-break">{$suggestion.number|escape}</span></li>
                    {/foreach}
                </ul>
                {if $canAssign}
                    <form action="{$urlAssign}" method="post">
                        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                        <input type="hidden" name="fingerprint" value="{$fingerprint}">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NUMBERS_ASSIGN')}</button>
                    </form>
                {else}
                    <p class="mb-0">{$l10n->get('PLG_FINANCE_NUMBERS_READ_ONLY')}</p>
                {/if}
            {/if}
        </div>
    </section>
{/if}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_rules_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_rules_title">{$l10n->get('SYS_SETTINGS')}</h2>
        <dl class="row mb-0">
            <dt class="col-sm-4 fw-normal text-body-secondary">{$l10n->get('PLG_FINANCE_SETTING_ROLES_NUMBERS')}</dt>
            <dd class="col-sm-8 text-break">{if $roles === ''}–{else}{$roles|escape}{/if}</dd>
            <dt class="col-sm-4 fw-normal text-body-secondary">{$l10n->get('PLG_FINANCE_SETTING_NUMBER_FORMAT')}</dt>
            <dd class="col-sm-8 text-break">{$format|escape}</dd>
            <dt class="col-sm-4 fw-normal text-body-secondary">{$l10n->get('PLG_FINANCE_SETTING_NUMBER_REGISTRATION')}</dt>
            <dd class="col-sm-8 text-break mb-0">{if $withRegistration}{$l10n->get('SYS_YES')}{else}{$l10n->get('SYS_NO')}{/if}</dd>
        </dl>
        {if $withRegistration}
            <div class="alert alert-{if $isRegistrationEffective}info{else}warning{/if} d-flex gap-2 mt-3 mb-0" role="note">
                <i class="bi {if $isRegistrationEffective}bi-info-circle-fill{else}bi-exclamation-triangle-fill{/if} flex-shrink-0" aria-hidden="true"></i>
                <div class="text-break">{$registrationHint|escape}</div>
            </div>
        {/if}
        {if $urlPreferences !== ''}<a class="btn btn-secondary mt-3" href="{$urlPreferences}"><i class="bi bi-gear-fill" aria-hidden="true"></i> {$l10n->get('SYS_SETTINGS')}</a>{/if}
    </div>
</section>
