<div class="d-flex flex-wrap gap-2 mb-4">
    <a class="btn btn-primary" href="{$urlAdd}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ITEM_ADD')}</a>
    <a class="btn btn-secondary" href="{$urlOther}"><i class="bi {if $isDone}bi-hourglass-split{else}bi-check2-all{/if}" aria-hidden="true"></i> {if $isDone}{$l10n->get('PLG_FINANCE_ITEMS_SHOW_OPEN')}{else}{$l10n->get('PLG_FINANCE_ITEMS_SHOW_DONE')}{/if}</a>
    <a class="btn btn-secondary" href="{$urlRecurring}"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RECURRING')}</a>
    <a class="btn btn-secondary" href="{$urlExpenses}"><i class="bi bi-receipt" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_EXPENSES_OWN')}</a>
</div>
{foreach $groups as $group}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="{$group.id}">
        <div class="card-body">
            <div class="d-flex justify-content-between gap-3"><h2 class="card-title h5" id="{$group.id}">{$group.name|escape}</h2><span class="fw-bold text-nowrap">{$group.sum|escape}</span></div>
            {foreach $group.items as $item}
                <a class="d-flex justify-content-between gap-3 border-top py-2 text-body text-decoration-none focus-ring" href="{$item.url}">
                    <span class="text-break">{$item.partner|escape}<span class="d-block small text-body-secondary">{$item.purpose|escape}</span>{if $item.status !== ''}<span class="d-block small">{$item.status|escape}</span>{/if}{if $item.due !== ''}<span class="d-block small{if $item.isOverdue} text-danger-emphasis fw-bold{/if}">{if $item.isOverdue}{$l10n->get('PLG_FINANCE_ITEM_OVERDUE', array($item.due))}{else}{$l10n->get('PLG_FINANCE_ITEM_UNTIL', array($item.due))}{/if}</span>{/if}</span>
                    <span class="text-nowrap">{$item.rest|escape}</span>
                </a>
            {foreachelse}
                <p class="border-top pt-2 mb-0">{$l10n->get('SYS_NO_ENTRIES')}</p>
            {/foreach}
        </div>
    </section>
{/foreach}
