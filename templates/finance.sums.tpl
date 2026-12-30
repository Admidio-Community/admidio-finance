<ul class="list-unstyled small">
    <li class="d-flex justify-content-between gap-2 py-1 border-top"><span>{$l10n->get('PLG_FINANCE_FEE_AMOUNT')}</span><span class="text-nowrap">{$sums.amount|escape}</span></li>
    <li class="d-flex justify-content-between gap-2 py-1"><span>{$l10n->get('PLG_FINANCE_PAID')}</span><span class="text-nowrap">{$sums.paid|escape}</span></li>
    <li class="d-flex justify-content-between gap-2 py-1 fw-semibold"><span>{if $sums.isOverpaid}{$l10n->get('PLG_FINANCE_OVERPAID')}{else}{$l10n->get('PLG_FINANCE_OPEN')}{/if}</span><span class="text-nowrap">{$sums.open|escape}</span></li>
</ul>
