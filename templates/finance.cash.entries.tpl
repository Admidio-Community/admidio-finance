{if count($accounts) === 0}
    <p>{$l10n->get('PLG_FINANCE_BOOKING_NO_ACCOUNT')}</p>
    {if $urlAccounts !== ''}<a class="btn btn-primary" href="{$urlAccounts}"><i class="bi bi-wallet2" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</a>{/if}
{else}
    {if $needsCategory !== ''}
        <div class="alert alert-info d-flex gap-2" role="note">
            <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_BOOKING_NO_CATEGORY')} <a class="alert-link" href="{$needsCategory}">{$l10n->get('PLG_FINANCE_LABELS')}</a></div>
        </div>
    {/if}
    {include 'finance.years.tpl'}
    <form class="row g-2 align-items-end mb-3" action="{$urlFilter}" method="get">
        <input type="hidden" name="mode" value="cash_entries">
        <input type="hidden" name="year" value="{$year}">
        <div class="col-12 col-sm">
            <label class="form-label" for="adm_finance_account">{$l10n->get('PLG_FINANCE_CASH_ACCOUNT')}</label>
            <select class="form-select" id="adm_finance_account" name="account">
                <option value="">{$l10n->get('SYS_ALL')}</option>
                {foreach $accounts as $name}<option value="{$name@key}"{if $name@key === $account} selected{/if}>{$name|escape}</option>{/foreach}
            </select>
        </div>
        <div class="col-8 col-sm">
            <label class="form-label" for="adm_finance_month">{$l10n->get('SYS_MONTH')}</label>
            <select class="form-select" id="adm_finance_month" name="month">
                <option value="">{$l10n->get('SYS_ALL')}</option>
                {foreach $months as $name}<option value="{$name@key}"{if $name@key === $month} selected{/if}>{$name|escape}</option>{/foreach}
            </select>
        </div>
        <div class="col-4 col-sm-auto"><button class="btn btn-secondary w-100" type="submit">{$l10n->get('PLG_FINANCE_BOOKINGS_SHOW')}</button></div>
    </form>
    {if $urlExpenses !== ''}<a class="btn btn-secondary mb-3" href="{$urlExpenses}"><i class="bi bi-receipt" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_EXPENSES')}</a>{/if}
    {include 'finance.cash.deputy.tpl'}
    {if $urlAdd !== ''}
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary" href="{$urlAdd}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKING_ADD')}</a>
            {if $urlTransfer !== ''}<a class="btn btn-secondary" href="{$urlTransfer}"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_TRANSFER')}</a>{/if}
            {if $urlCount !== ''}<a class="btn btn-secondary" href="{$urlCount}"><i class="bi bi-cash-coin" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COUNT')}</a>{/if}
        </div>
    {/if}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-label="{$l10n->get('PLG_FINANCE_CASH_BALANCE_AFTER')}">
        <dl class="card-body mb-0">
            {foreach $totals as $total}
                <div class="d-flex justify-content-between gap-3 py-1{if $total@last} border-top fw-semibold{/if}"><dt class="{if !$total@last}fw-normal{/if}">{$l10n->get($total@key)}</dt><dd class="mb-0 text-nowrap">{$total|escape}</dd></div>
            {/foreach}
        </dl>
    </section>
    {if count($transits) > 0}
        <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_transits_title">
            <div class="card-body">
                <h2 class="card-title h5" id="adm_finance_transits_title">{$l10n->get('PLG_FINANCE_CASH_TRANSITS')}</h2>
                {foreach $transits as $transit}
                    <div class="border-top py-2">
                        <div class="d-flex justify-content-between gap-3"><span class="fw-semibold text-break">{$transit.name|escape}</span><span class="fw-semibold text-nowrap">{$transit.rest|escape}</span></div>
                        <div class="small text-body-secondary">{$l10n->get('PLG_FINANCE_CASH_TRANSITS_DESC', array($transit.in, $transit.out))|escape}</div>
                    </div>
                {/foreach}
            </div>
        </section>
    {/if}
    {if count($entries) === 0}
        <p>{$l10n->get('PLG_FINANCE_BOOKINGS_NONE')}</p>
    {else}
        <div class="list-group mb-4">
            {foreach $entries as $entry}
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-3" href="{$entry.url}">
                    <span class="text-break">
                        <span class="fw-semibold">{$entry.name|escape}</span>{if $entry.badge !== ''} <span class="badge ms-0 fw-normal {if $entry.isDraft}text-bg-warning{else}text-bg-secondary{/if}">{$entry.badge|escape}</span>{/if}
                        {if $entry.purpose !== ''}<span class="d-block small">{$entry.purpose|escape}</span>{/if}
                        <span class="d-block small text-body-secondary">{$entry.date|escape} · {$entry.title|escape}{if $entry.receiptNumbers !== ''} · {$l10n->get('PLG_FINANCE_RECEIPT')} {$entry.receiptNumbers|escape}{/if}{if $account === ''} · {$entry.account|escape}{/if}{if $entry.labels !== ''} · {$entry.labels|escape}{/if}{if $entry.receipts > 0} · <i class="bi bi-paperclip" role="img" aria-label="{$l10n->get('PLG_FINANCE_RECEIPTS')}"></i> {$entry.receipts}{elseif $entry.lacksReceipt} · {$l10n->get('PLG_FINANCE_BOOKING_LACKS_RECEIPT')}{/if}</span>
                    </span>
                    <span class="fw-semibold text-nowrap{if $entry.isInvalid} text-decoration-line-through text-body-secondary{/if}">{$entry.amount|escape}</span>
                </a>
            {/foreach}
        </div>
        {if $more > 0}<p>{$l10n->get('PLG_FINANCE_BOOKINGS_MORE', array($more))}</p>{/if}
        {include 'finance.export.tpl'}
    {/if}
{/if}
