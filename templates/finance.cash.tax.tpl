{include 'finance.years.tpl'}
<form class="row g-2 align-items-end mb-3" action="{$urlPage}" method="get">
    <input type="hidden" name="mode" value="cash_tax">
    <input type="hidden" name="year" value="{$year}">
    <div class="col-8 col-sm-4">
        <label class="form-label" for="adm_finance_tax_period">{$l10n->get('PLG_FINANCE_TAX_PERIOD')}</label>
        <select class="form-select focus-ring" id="adm_finance_tax_period" name="period">
            {foreach $periods as $name}<option value="{$name@key}"{if (string)$name@key === $period} selected{/if}>{$name|escape}</option>{/foreach}
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-secondary" type="submit">{$l10n->get('PLG_FINANCE_BOOKINGS_SHOW')}</button></div>
</form>
{if !$hasRates}
    <div class="alert alert-info d-flex gap-2" role="note"><i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_TAX_NO_RATES')} <a class="alert-link" href="{$urlLabels}">{$l10n->get('PLG_FINANCE_LABELS')}</a></div></div>
{/if}
<p class="text-body-secondary">{$l10n->get('PLG_FINANCE_TAX_DESC')}</p>
<div class="row g-3 mb-4">
    {foreach $groups as $group}
        <div class="col-12 col-lg-6">
            <section class="card admidio-card h-100 my-0" style="min-height: 0" aria-labelledby="adm_finance_tax_{$group@index}">
                <div class="card-body">
                    <h2 class="card-title h5" id="adm_finance_tax_{$group@index}">{$group.title|escape}</h2>
                    {foreach $group.rows as $row}
                        <div class="d-flex justify-content-between gap-3 border-top py-1">
                            <span>{$row.rate|escape}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_TAX_NET')} {$row.net|escape} · {$l10n->get('PLG_FINANCE_TAX_GROSS')} {$row.gross|escape}</span></span>
                            <span class="text-nowrap">{$row.tax|escape}</span>
                        </div>
                    {foreachelse}
                        <p class="border-top pt-2">{$l10n->get('SYS_NO_ENTRIES')}</p>
                    {/foreach}
                    <div class="d-flex justify-content-between gap-3 border-top py-1 fw-semibold"><span>{$l10n->get('PLG_FINANCE_TAX_SUM')}</span><span class="text-nowrap">{$group.sum|escape}</span></div>
                </div>
            </section>
        </div>
    {/foreach}
</div>
<p class="d-flex justify-content-between gap-3 fs-5 fw-semibold border-top border-bottom py-2"><span>{if $isRefund}{$l10n->get('PLG_FINANCE_TAX_REFUND')}{else}{$l10n->get('PLG_FINANCE_TAX_DUE')}{/if}</span><span class="text-nowrap">{$result|escape}</span></p>
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_tax_limits">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_tax_limits">{$l10n->get('PLG_FINANCE_TAX_LIMITS')}</h2>
        <p>{$l10n->get('PLG_FINANCE_TAX_LIMITS_DESC')}</p>
        {foreach $limits as $limit}
            <h3 class="h6 border-top pt-2 mb-1">{$limit.year}{if $limit.isAbove} <span class="badge text-bg-warning ms-0">{$l10n->get('PLG_FINANCE_TAX_ABOVE')}</span>{/if}</h3>
            {foreach $limit.areas as $area}
                <div class="d-flex justify-content-between gap-3 py-1 text-body-secondary"><span>{$area.name|escape}{if !$area.counts} ({$l10n->get('PLG_FINANCE_TAX_NOT_COUNTED')}){/if}</span><span class="text-nowrap">{$area.amount|escape}</span></div>
            {/foreach}
            <div class="d-flex justify-content-between gap-3 py-1 mb-2 fw-semibold"><span>{$l10n->get('PLG_FINANCE_TAX_TURNOVER', array($limit.limit))|escape}</span><span class="text-nowrap">{$limit.sum|escape}</span></div>
        {/foreach}
    </div>
</section>
