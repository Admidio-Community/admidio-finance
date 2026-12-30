<p>{$l10n->get('PLG_FINANCE_ASSOCIATIONS_DESC')}</p>
<a class="btn btn-primary mb-4" href="{$urlAdd}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ASSOCIATION_ADD')}</a>
{foreach $associations as $association}
    <section class="card admidio-card mb-4" style="min-height: 0" id="{$association.id}" aria-labelledby="{$association.id}_title">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <h2 class="card-title h5 text-break" id="{$association.id}_title">{$association.name|escape}{if $association.short !== ''} ({$association.short|escape}){/if}</h2>
                <div class="text-nowrap">{include 'sys-template-parts/list.functions.tpl' data=$association}</div>
            </div>
            <p class="text-body-secondary">{$association.kind|escape}</p>
            <h3 class="h6">{$l10n->get('PLG_FINANCE_LEVELS')}</h3>
            {if count($association.levels) === 0}
                <p>{$l10n->get('PLG_FINANCE_LEVEL_NONE')}</p>
            {else}
                <ul class="list-unstyled">
                    {foreach $association.levels as $level}
                        <li class="d-flex justify-content-between align-items-start gap-2 border-top py-2" id="{$level.id}">
                            <div class="text-break">{$level.name|escape}{if $level.amount !== ''} · {$level.amount|escape}{/if}
                                <span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_MEMBER_COUNT', array($level.count))}{foreach $level.details as $detail} · {$detail|escape}{/foreach}</span>
                            </div>
                            <div class="text-nowrap">{include 'sys-template-parts/list.functions.tpl' data=$level}</div>
                        </li>
                    {/foreach}
                </ul>
            {/if}
            <div class="d-flex flex-wrap gap-2">
                {if count($association.levels) > 0}<a class="btn btn-primary" href="{$association.urlMembers}"><i class="bi bi-people-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MEMBERS')} ({$association.count})</a>{/if}
                <a class="btn btn-{if count($association.levels) > 0}secondary{else}primary{/if}" href="{$association.urlLevel}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_LEVEL_ADD')}</a>
            </div>
        </div>
    </section>
{/foreach}
