{if $adopted !== null}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_ADOPTED', array($adopted))}</div>
    </div>
{/if}
{if !$canEdit}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_NEW_READ_ONLY')}</div>
    </div>
{/if}
<div class="d-flex flex-wrap gap-2 mb-4">
    {if $canEdit && $hasLevels}
        <a class="btn btn-primary" href="{$urlAdd}"><i class="bi bi-person-plus" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MEMBER_ADD')}</a>
        <a class="btn btn-secondary" href="{$urlAdopt}"><i class="bi bi-people-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ADOPT')}</a>
        <a class="btn btn-secondary" href="{$urlReport}"><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REPORT')}</a>
    {/if}
    <a class="btn btn-secondary" href="{$urlSetup}"><i class="bi bi-sliders" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ASSOCIATIONS')}</a>
</div>
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_members">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_members">{$l10n->get('PLG_FINANCE_MEMBERS')}</h2>
        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="{$l10n->get('PLG_FINANCE_LEVEL')}">
            {foreach $filters as $entry}
                <a class="btn btn-{if $entry.isCurrent}primary{else}secondary{/if}" href="{$entry.url}"{if $entry.isCurrent} aria-current="page"{/if}>{$entry.title|escape} ({$entry.count})</a>
            {/foreach}
        </nav>
        {if count($people) === 0}
            <p class="mb-0">{$l10n->get('PLG_FINANCE_NEW_NOBODY')}</p>
        {else}
            <ul class="list-unstyled mb-0">
                {foreach $people as $person}
                    <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top py-3">
                        <div class="text-break">
                            <span class="fw-semibold">{$person.name|escape}</span> · {$person.level|escape}
                            <span class="d-block small">{if $person.number !== ''}{$l10n->get('PLG_FINANCE_MEMBER_NUMBER', array($label|escape))}: {$person.number|escape} · {/if}{$l10n->get('PLG_FINANCE_NEW_SINCE', array($person.begin))}{if $person.end !== ''} · {$l10n->get('PLG_FINANCE_MEMBER_END')}: {$person.end}{/if}</span>
                            {if $person.main !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_MEMBER_MAIN')}: {$person.main|escape}</span>{/if}
                            {if $person.reported !== ''}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_REPORT_REPORTED', array($person.reported))}</span>{/if}
                            {if count($person.issues) > 0}
                                <span class="d-flex flex-wrap gap-1 mt-1">{foreach $person.issues as $issue}<span class="badge text-bg-warning fw-normal text-wrap text-start ms-0">{$issue|escape}</span>{/foreach}</span>
                            {/if}
                        </div>
                        {if $person.urlEdit !== ''}<a class="btn btn-secondary" href="{$person.urlEdit}" aria-label="{$l10n->get('SYS_EDIT')}: {$person.name|escape}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('SYS_EDIT')}</a>{/if}
                    </li>
                {/foreach}
            </ul>
        {/if}
    </div>
</section>
