<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_SCOPE_NOTE')} <a class="alert-link" href="{$urlPreview}">{$l10n->get('PLG_FINANCE_PREVIEW')}</a></div>
</div>
{if $rules.error}
    <div class="alert alert-danger d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>
            {$l10n->get('PLG_FINANCE_RULES_INVALID')}
            {if $urlPreferences !== ''}<a class="alert-link" href="{$urlPreferences}">{$l10n->get('SYS_SETTINGS')}</a>{/if}
        </div>
    </div>
{/if}

{if count($findings.overlap) + count($findings.gap) > 0}
    <div class="alert alert-warning d-flex gap-2" role="status">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>
            {if count($findings.overlap) > 0}
                <ul class="ps-3 mb-1">
                    {foreach $findings.overlap as $finding}<li class="text-break">{$finding|escape}</li>{/foreach}
                </ul>
                <div class="small{if count($findings.gap) > 0} mb-3{/if}">{$l10n->get('PLG_FINANCE_GROUP_OVERLAP_HELP')}</div>
            {/if}
            {if count($findings.gap) > 0}
                <ul class="ps-3 mb-1">
                    {foreach $findings.gap as $finding}<li class="text-break">{$finding|escape}</li>{/foreach}
                </ul>
                <div class="small">{$l10n->get('PLG_FINANCE_GROUP_GAP_HELP')}</div>
            {/if}
        </div>
    </div>
{/if}

{if count($tariffs) === 0}
    <div class="card admidio-card mb-4" style="min-height: 0">
        <div class="card-body text-center py-5">
            <i class="bi bi-cash-coin fs-1 text-body-secondary" aria-hidden="true"></i>
            <p class="card-text text-body-secondary mt-2">{$l10n->get('PLG_FINANCE_NO_TARIFFS')}</p>
            <a class="btn btn-primary" href="{$urlAdd}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_TARIFF_ADD')}</a>
        </div>
    </div>
{else}
    <div class="row row-cols-1 row-cols-md-2 row-cols-xxl-3 g-3 mb-4">
        {foreach $tariffs as $tariff}
            <div class="col" id="adm_finance_tariff_{$tariff.uuid}">
                <article class="card admidio-card h-100 my-0" aria-labelledby="adm_finance_tariff_name_{$tariff.uuid}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h2 class="card-title h5 text-break" id="adm_finance_tariff_name_{$tariff.uuid}">{$tariff.name|escape}</h2>
                            {include 'sys-template-parts/list.functions.tpl' listId='finance-tariffs' data=$tariff}
                        </div>
                        <span class="badge bg-body text-body border ms-0">{$tariff.type|escape}</span>

                        {if $tariff.amount !== ''}
                            <p class="fs-4 fw-semibold text-break my-2">{$tariff.amount|escape}</p>
                        {/if}
                        {if count($tariff.tiers) > 0}
                            <ul class="list-unstyled my-2">
                                {foreach $tariff.tiers as $tier}
                                    <li class="d-flex justify-content-between border-bottom py-1">
                                        <span>{$tier.label|escape}</span><span class="fw-semibold">{$tier.amount|escape}</span>
                                    </li>
                                {/foreach}
                            </ul>
                        {/if}

                        {foreach $tariff.warnings as $warning}
                            <div class="alert alert-warning py-2 px-3 my-2"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> {$warning|escape}</div>
                        {/foreach}

                        <dl class="row small mb-0 mt-2">
                            {if $tariff.role !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('SYS_ROLE')}</dt>
                                <dd class="col-6 mb-1 text-break">{$tariff.role|escape}</dd>
                            {/if}
                            <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_PER')}</dt>
                            <dd class="col-6 mb-1">{$tariff.per|escape}</dd>
                            {if $tariff.period !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('SYS_CONTRIBUTION_PERIOD')}</dt>
                                <dd class="col-6 mb-1">{$tariff.period|escape}</dd>
                            {/if}
                            {if $tariff.group !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_GROUP')}</dt>
                                <dd class="col-6 mb-1 text-break">{$tariff.group|escape}</dd>
                            {/if}
                            {if $tariff.isPercent}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_PERCENT_OF')}</dt>
                                <dd class="col-6 mb-1 text-break">
                                    {if count($tariff.percentOf) === 0}
                                        {$l10n->get('PLG_FINANCE_ALL_TARIFFS')}
                                    {else}
                                        {foreach $tariff.percentOf as $target}{$target|escape}{if !$target@last}, {/if}{/foreach}
                                    {/if}
                                </dd>
                            {/if}
                            {if $tariff.age !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_AGE')}</dt>
                                <dd class="col-6 mb-1">{$tariff.age|escape}</dd>
                            {/if}
                            {if count($tariff.composition) > 0}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_COMPOSITION')}</dt>
                                <dd class="col-6 mb-1">{foreach $tariff.composition as $group}{$group|escape}{if !$group@last}<br>{/if}{/foreach}</dd>
                            {/if}
                            {if $tariff.fromTwo !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_FROM_TWO')}</dt>
                                <dd class="col-6 mb-1">{$tariff.fromTwo}</dd>
                            {/if}
                            {if $tariff.canReplace}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_REPLACES')}</dt>
                                <dd class="col-6 mb-1 text-break">
                                    {if count($tariff.replaces) === 0}
                                        {$l10n->get('PLG_FINANCE_NONE')}
                                    {else}
                                        {foreach $tariff.replaces as $target}{$target|escape}{if !$target@last}, {/if}{/foreach}
                                    {/if}
                                </dd>
                            {/if}
                            {if $tariff.years !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_YEARS')}</dt>
                                <dd class="col-6 mb-1">{$tariff.years|escape}</dd>
                            {/if}
                            {if $tariff.text !== ''}
                                <dt class="col-6 text-body-secondary fw-normal">{$l10n->get('PLG_FINANCE_TEXT')}</dt>
                                <dd class="col-6 mb-1 text-break">{$tariff.text|escape}</dd>
                            {/if}
                        </dl>
                    </div>
                </article>
            </div>
        {/foreach}
    </div>
{/if}

{if !$rules.error}
    <section class="card admidio-card" style="min-height: 0" aria-labelledby="adm_finance_rules">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_rules">{$l10n->get('PLG_FINANCE_RULES')}</h2>
            <dl class="row mb-0">
                {foreach $rules.items as $rule}
                    <dt class="col-sm-5 col-lg-4 text-body-secondary fw-normal">{$rule.label|escape}</dt>
                    <dd class="col-sm-7 col-lg-8">{$rule.value|escape}</dd>
                {/foreach}
            </dl>
        </div>
        {if $urlPreferences !== ''}
            <div class="card-footer bg-body-tertiary">
                <a class="btn btn-secondary" href="{$urlPreferences}"><i class="bi bi-gear-fill" aria-hidden="true"></i> {$l10n->get('SYS_SETTINGS')}</a>
            </div>
        {/if}
    </section>
{/if}
