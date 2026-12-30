<div class="text-start">
{include 'finance.letterhead.tpl'}
{if !$printView}
    <p>{$l10n->get('PLG_FINANCE_HANDOVER_DESC')}</p>
    <p><a class="btn btn-primary" href="{$urlPrint}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_HANDOVER_PRINT')}</a></p>
{/if}
<p class="fw-semibold">{$organization|escape} · {$today|escape}</p>
<section class="mb-4" aria-labelledby="adm_finance_handover_balances">
    <h2 class="h5" id="adm_finance_handover_balances">{$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</h2>
    {foreach $balances as $balance}
        <div class="d-flex justify-content-between gap-3 border-top py-1"><span class="text-break">{$balance.name|escape}</span><span class="text-nowrap">{$balance.amount|escape}</span></div>
    {/foreach}
</section>
<section class="mb-4" aria-labelledby="adm_finance_handover_points">
    <h2 class="h5" id="adm_finance_handover_points">{$l10n->get('PLG_FINANCE_HANDOVER_POINTS')}</h2>
    <ul>{foreach $points as $point}<li class="text-break">{$point|escape}</li>{/foreach}</ul>
</section>
<section class="mb-4" aria-labelledby="adm_finance_handover_checklist">
    <h2 class="h5" id="adm_finance_handover_checklist">{$l10n->get('PLG_FINANCE_HANDOVER_CHECKLIST')}</h2>
    <ul class="list-unstyled">{foreach $checklist as $item}<li class="d-flex gap-2 py-1"><i class="bi bi-square" aria-hidden="true"></i><span>{$item|escape}</span></li>{/foreach}</ul>
</section>
<div class="row g-4 pt-5">
    <div class="col-6"><div class="border-top pt-1 small">{$l10n->get('PLG_FINANCE_HANDOVER_FROM')}</div></div>
    <div class="col-6"><div class="border-top pt-1 small">{$l10n->get('PLG_FINANCE_HANDOVER_TO')}</div></div>
</div>
</div>
