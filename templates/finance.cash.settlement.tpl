<div class="card admidio-card mb-4" style="min-height: 0">
    <div class="card-body">
        <h2 class="card-title h5 text-break">{$settlement.name|escape}</h2>
        <p><span class="badge {$settlement.color} ms-0">{$settlement.status}</span></p>
        <p class="text-body-secondary mb-1 text-break">{$settlement.reported|escape}</p>
        {if $settlement.decided !== ''}<p class="text-body-secondary mb-1 text-break">{$settlement.decided|escape}</p>{/if}
        {if $settlement.reason !== ''}<p class="text-break">{$settlement.reason|escape}</p>{/if}
        <div class="d-flex justify-content-between gap-3 border-top py-1"><span class="text-break">{$l10n->get('PLG_FINANCE_CASH_OPENING')}</span><span class="text-nowrap text-end">{$settlement.opening|escape}</span></div>
        {foreach $categories as $category}
            <div class="d-flex justify-content-between gap-3 border-top py-1"><span class="text-break">{$category.name|escape}</span><span class="text-nowrap text-end">{$category.amounts|escape}</span></div>
        {/foreach}
        <div class="d-flex justify-content-between gap-3 border-top py-1 fw-bold"><span class="text-break">{$l10n->get('PLG_FINANCE_SETTLEMENT_CLOSING')}</span><span class="text-nowrap text-end">{$settlement.closing|escape}</span></div>
        <p class="small text-body-secondary text-break mt-3 mb-0">{$l10n->get('PLG_FINANCE_SETTLEMENT_COUNT', array($settlement.count))} SHA-256: {$settlement.hash|escape}</p>
    </div>
</div>
{if $entries !== null}
    <details class="mb-4">
        <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_BOOKINGS')}</summary>
        {foreach $entries as $entry}
            <div class="border-top py-2">
                <div class="d-flex justify-content-between gap-3"><span class="text-break">{$entry.date|escape} · {$entry.number} · {$entry.purpose|escape}</span><span class="text-nowrap">{$entry.amount|escape}</span></div>
                {if $entry.partner !== ''}<div class="text-body-secondary text-break">{$entry.partner|escape}</div>{/if}
                {foreach $entry.receipts as $receipt}<a class="d-inline-block py-2 me-3 text-break" href="{$receipt.url}" target="_blank" rel="noopener"><i class="bi bi-paperclip" aria-hidden="true"></i> {$receipt.name|escape}</a>{/foreach}
            </div>
        {/foreach}
    </details>
{/if}
{if $isReturnable}
    <details class="mb-4">
        <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_SETTLEMENT_RETURN')}</summary>
        <form action="{$urlReturn}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <label class="form-label" for="adm_finance_settlement_reason">{$l10n->get('PLG_FINANCE_SETTLEMENT_REASON')}</label>
            <textarea class="form-control focus-ring mb-3" id="adm_finance_settlement_reason" name="reason" rows="2" maxlength="250" required></textarea>
            <button class="btn btn-secondary" type="submit"><i class="bi bi-arrow-return-left" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_SETTLEMENT_RETURN')}</button>
        </form>
    </details>
{/if}
