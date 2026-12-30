{if $isSaved}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_NEW_SAVED')}</div>
    </div>
{/if}
<p>{$l10n->get('PLG_FINANCE_NEW_DESC')}</p>
{if !$canEdit}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_NEW_READ_ONLY')}</div>
    </div>
{/if}
{if !$hasNumbers || !$hasEntry || !$hasFamilies || $isMissingAccountFields}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>
            {$l10n->get('PLG_FINANCE_NEW_NOT_CHECKED')}
            <ul class="mb-0 ps-3">
                {if !$hasNumbers}<li>{$l10n->get('PLG_FINANCE_NEW_NO_NUMBERS')} <a class="alert-link" href="{$urlNumbers}">{$l10n->get('PLG_FINANCE_NUMBERS')}</a></li>{/if}
                {if !$hasEntry}<li>{$l10n->get('PLG_FINANCE_NEW_NO_ENTRY')}{if $urlSources !== ''} <a class="alert-link" href="{$urlSources}">{$l10n->get('PLG_FINANCE_SOURCES')}</a>{/if}</li>{/if}
                {if !$hasFamilies}<li>{$l10n->get('PLG_FINANCE_NEW_NO_FAMILIES')}{if $urlSources !== ''} <a class="alert-link" href="{$urlSources}">{$l10n->get('PLG_FINANCE_SOURCES')}</a>{/if}</li>{/if}
                {if $isMissingAccountFields}<li>{$l10n->get('PLG_FINANCE_NEW_NO_ACCOUNTS')} <a class="alert-link" href="{$urlAccounts}">{$l10n->get('PLG_FINANCE_ACCOUNTS')}</a></li>{/if}
            </ul>
        </div>
    </div>
{/if}
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="{$l10n->get('PLG_FINANCE_NEW_PERIOD')}">
    {foreach $periods as $period}
        <a class="btn btn-{if $period.isCurrent}primary{else}secondary{/if}" href="{$period.url}"{if $period.isCurrent} aria-current="page"{/if}>{$period.title|escape}</a>
    {/foreach}
</nav>
{foreach $groups as $group}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_new_{$group.id}">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_new_{$group.id}">{$group.title|escape} ({count($group.people)})</h2>
            {if count($group.people) === 0}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_NEW_NOBODY')}</p>
            {else}
                <ul class="list-unstyled mb-0">
                    {foreach $group.people as $person}
                        <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top py-3">
                            <div class="text-break">
                                <a class="fw-semibold" href="{$person.urlProfile}">{$person.name|escape}</a>
                                <span class="d-block small">{$l10n->get('PLG_FINANCE_NEW_SINCE', array($person.begin))}{if $person.number !== ''} · {$l10n->get('PLG_FINANCE_FIELD_MEMBERNUMBER')}: {$person.number|escape}{/if}</span>
                                {if $person.payer !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_NEW_PAYER')}: {$person.payer|escape}</span>{/if}
                                {if $person.isWithoutAccount}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_NEW_WITHOUT_ACCOUNT')}</span>{/if}
                                {if count($person.missing) > 0}
                                    <span class="d-flex flex-wrap gap-1 mt-1">{foreach $person.missing as $text}<span class="badge text-bg-warning fw-normal ms-0">{$text|escape}</span>{/foreach}</span>
                                {/if}
                            </div>
                            {if $person.urlEdit !== '' || $person.urlAccount !== ''}<div class="d-flex flex-wrap gap-2">{/if}
                            {if $person.urlEdit !== ''}
                                <a class="btn btn-{if $person.isEditMain}primary{else}secondary{/if}" href="{$person.urlEdit}" aria-label="{$person.edit|escape}: {$person.name|escape}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$person.edit|escape}</a>
                            {/if}
                            {if $person.urlAccount !== ''}
                                <a class="btn btn-{if $person.isAccountMain}primary{else}secondary{/if}" href="{$person.urlAccount}" aria-label="{$l10n->get('PLG_FINANCE_NEW_ACCOUNT')}: {$person.name|escape}"><i class="bi bi-bank" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NEW_ACCOUNT')}</a>
                            {/if}
                            {if $person.urlEdit !== '' || $person.urlAccount !== ''}</div>{/if}
                        </li>
                    {/foreach}
                </ul>
            {/if}
        </div>
    </section>
{/foreach}
