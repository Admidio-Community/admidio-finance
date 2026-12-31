{if $isParent}
    <p>{$l10n->get('PLG_FINANCE_SETTLEMENTS_PARENT')}</p>
{else}
    <p>{$l10n->get('PLG_FINANCE_SETTLEMENTS_CHILD')} {if $withDetails}{$l10n->get('PLG_FINANCE_SETTLEMENT_WITH_DETAILS')}{else}{$l10n->get('PLG_FINANCE_SETTLEMENT_ONLY_SUMS')}{/if}</p>
    {if $withTax}<p><i class="bi bi-percent" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_SETTLEMENT_TAX_HINT')}</p>{/if}
    {if $period !== null}
        <form class="mb-4" action="{$urlSubmit}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <button class="btn btn-primary" type="submit"><i class="bi bi-send" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_SETTLEMENT_SUBMIT', $period)}</button>
        </form>
    {else}
        <p><a class="btn btn-secondary" href="{$urlMonths}"><i class="bi bi-lock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CLOSE')}</a></p>
    {/if}
{/if}
{foreach $settlements as $settlement}
    <div class="card admidio-card mb-3" style="min-height: 0">
        <div class="card-body">
            <h2 class="card-title h5 text-break">{if $isParent}{$settlement.name|escape}: {/if}{$settlement.period|escape}</h2>
            <p><span class="badge {$settlement.color} ms-0">{$settlement.status}</span></p>
            {if $settlement.reason !== ''}<p class="text-break">{$settlement.reason|escape}</p>{/if}
            <div class="d-flex justify-content-between gap-3 border-top py-1"><span>{$l10n->get('PLG_FINANCE_SETTLEMENT_CLOSING')}</span><span class="text-nowrap">{$settlement.closing|escape}</span></div>
            <a class="btn btn-secondary mt-3" href="{$settlement.url}"><i class="bi bi-eye" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_SETTLEMENT_SHOW')}<span class="visually-hidden"> {$settlement.name|escape} {$settlement.period|escape}</span></a>
        </div>
    </div>
{foreachelse}
    <p>{$l10n->get('PLG_FINANCE_SETTLEMENTS_NONE')}</p>
{/foreach}
