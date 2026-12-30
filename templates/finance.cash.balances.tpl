{foreach $accounts as $account}
    <div class="border-top py-2">
        <div class="fw-semibold text-break">{$account.name|escape}</div>
        <div class="d-flex justify-content-between gap-3"><span>{$l10n->get('PLG_FINANCE_CASH_BALANCE_BEFORE')}</span><span class="text-nowrap">{$account.begin|escape}</span></div>
        <div class="d-flex justify-content-between gap-3"><span>{$l10n->get('PLG_FINANCE_CASH_BALANCE_AFTER')}</span><span class="text-nowrap">{$account.end|escape}</span></div>
    </div>
{/foreach}
