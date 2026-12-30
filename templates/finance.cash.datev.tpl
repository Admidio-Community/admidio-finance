{include 'finance.years.tpl'}
<p class="text-body-secondary">{$l10n->get('PLG_FINANCE_DATEV_DESC')}</p>
<p><a class="btn btn-secondary" href="{$urlEdit}"><i class="bi bi-list-ol" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DATEV_NUMBERS')}</a></p>
<form class="row g-2 align-items-end mb-4" action="{$urlPage}" method="get">
    <input type="hidden" name="mode" value="cash_datev">
    <input type="hidden" name="year" value="{$year}">
    <div class="col-8 col-sm-4">
        <label class="form-label" for="adm_finance_datev_month">{$l10n->get('PLG_FINANCE_TAX_PERIOD')}</label>
        <select class="form-select focus-ring" id="adm_finance_datev_month" name="month">
            <option value="">{$l10n->get('PLG_FINANCE_TAX_YEAR')}</option>
            {foreach $months as $name}<option value="{$name@key}"{if $name@key === $month} selected{/if}>{$name|escape}</option>{/foreach}
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-secondary" type="submit">{$l10n->get('PLG_FINANCE_BOOKINGS_SHOW')}</button></div>
</form>
{if $missing}
    <div class="alert alert-warning" role="note">
        <p class="d-flex gap-2 mb-2"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><span>{$l10n->get('PLG_FINANCE_DATEV_MISSING_LIST')}</span></p>
        <ul class="mb-0">{foreach $missing as $name}<li class="text-break">{$name|escape}</li>{/foreach}</ul>
    </div>
{else}
    <form class="mb-4" action="{$urlPage}" method="get">
        <input type="hidden" name="mode" value="cash_datev_export">
        <input type="hidden" name="year" value="{$year}">
        <input type="hidden" name="month" value="{$month}">
        <div class="form-check mb-3">
            <input class="form-check-input focus-ring" type="checkbox" id="adm_finance_datev_lock" name="lock" value="1">
            <label class="form-check-label" for="adm_finance_datev_lock">{$l10n->get('PLG_FINANCE_DATEV_LOCK')}</label>
        </div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-download" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DATEV_DOWNLOAD')}</button>
    </form>
{/if}
