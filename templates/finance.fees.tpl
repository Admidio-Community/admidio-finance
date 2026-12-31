{include 'finance.wizard.step.tpl'}
{if $message !== ''}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$message|escape}</div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{if $withPayments}{$l10n->get('PLG_FINANCE_FEES_NOTE')}{else}{$l10n->get('PLG_FINANCE_FEES_NOTE_ONLY')}{/if}</div>
</div>

{include 'finance.years.tpl'}

{if $isClosed}
    <div class="alert alert-secondary d-flex gap-2" role="note">
        <i class="bi bi-lock-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_YEAR_CLOSED_NOTE')}</div>
    </div>
{/if}
{if $expired > 0}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-hourglass-bottom flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_RETENTION_HINT', array($expired))} <a class="alert-link" href="{$urlRetention}">{$l10n->get('PLG_FINANCE_RETENTION')}</a></div>
    </div>
{/if}

<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_fees_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_fees_title">{$l10n->get('PLG_FINANCE_FEES_SUMMARY')}</h2>
        {if count($groups) === 0}
            <p>{$l10n->get('PLG_FINANCE_FEES_NONE')}</p>
        {else}
            <dl class="mb-3">
                <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_FEES')}</dt><dd class="mb-0 text-nowrap">{$sums.amount|escape}</dd></div>
                {if $withPayments}
                <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_PAID')}</dt><dd class="mb-0 text-nowrap">{$sums.paid|escape}</dd></div>
                <div class="d-flex justify-content-between gap-2 py-1 border-top fw-semibold"><dt>{$l10n->get('PLG_FINANCE_OPEN')}</dt><dd class="mb-0 text-nowrap">{$sums.open|escape}</dd></div>
                {/if}
            </dl>
        {/if}
        <div class="d-flex flex-wrap gap-2">
            {if $hasOpen}<a class="btn btn-primary" href="{$urlPayments}"><i class="bi bi-cash-coin" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PAYMENTS_ADD')}</a>{/if}
            {if !$isClosed}<a class="btn btn-{if $hasOpen}secondary{else}primary{/if}" href="{$urlRun}"><i class="bi bi-calculator" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RUN')} {$year}</a>{/if}
        </div>
    </div>
</section>

{foreach $groups as $group}
<section class="card admidio-card mb-4{if $group.status === 'overpaid'} border-warning{/if}" style="min-height: 0" aria-labelledby="adm_finance_group_{$group.status}">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_group_{$group.status}">{$group.title|escape} ({count($group.fees)})</h2>
        {foreach $group.fees as $fee}
            <div class="border-top">
                <button class="btn w-100 text-body text-start d-flex justify-content-between align-items-center gap-2 px-1 py-3 collapsed" type="button"
                    data-bs-toggle="collapse" data-bs-target="#adm_finance_fee_{$fee.id}" aria-expanded="false" aria-controls="adm_finance_fee_{$fee.id}">
                    <span class="text-break"><i class="bi bi-chevron-expand" aria-hidden="true"></i> {$fee.name|escape}</span>
                    <span class="d-flex flex-wrap justify-content-end align-items-center gap-2">{if $fee.isManual}<span class="badge text-bg-info fw-normal">{$l10n->get('PLG_FINANCE_FEE_MANUAL')}</span>{/if}{if $fee.isReserved}<span class="badge text-bg-info fw-normal">{$l10n->get('PLG_FINANCE_FEE_IS_RESERVED')}</span>{/if}{if $withPayments && $fee.hasPayments && $fee.sums.isOpen}<span class="badge text-bg-warning fw-normal">{$l10n->get('PLG_FINANCE_PARTLY_PAID')}</span>{/if}<span class="fw-semibold text-nowrap">{if $group.status === 'paid' || !$withPayments}{$fee.amount|escape}{else}{$fee.sums.open|escape}{/if}</span></span>
                </button>
                <div class="collapse" id="adm_finance_fee_{$fee.id}">
                    <div class="px-1 pb-3">
                        <div class="text-break mb-2"><span class="text-body-secondary">{$l10n->get('PLG_FINANCE_TEXT')}:</span> {$fee.text|escape}</div>
                        {if $fee.isManual}
                            <div class="text-break mb-2"><span class="text-body-secondary">{$l10n->get('PLG_FINANCE_FEE_REASON')}:</span> {$fee.reason|escape}</div>
                        {/if}
                        <ul class="list-unstyled small">
                            {foreach $fee.items as $item}
                                <li class="d-flex justify-content-between gap-2 py-1">
                                    <span class="text-break">{$item.tariff|escape} · {$item.person|escape}{if $item.details !== ''} ({$item.details|escape}){/if}</span>
                                    <span class="text-nowrap">{$item.amount|escape}</span>
                                </li>
                            {/foreach}
                            {if $fee.isManual}
                                <li class="d-flex justify-content-between gap-2 py-1 border-top">
                                    <span>{$l10n->get('PLG_FINANCE_FEE_CALCULATED')}</span>
                                    <span class="text-nowrap">{$fee.calculated|escape}</span>
                                </li>
                            {/if}
                        </ul>
                        {if $withPayments}{include 'finance.sums.tpl' sums=$fee.sums}{/if}
                        <div class="d-flex flex-wrap gap-2">
                            {if $withPayments}<a class="btn btn-{if $group.status === 'open'}primary{else}secondary{/if}" href="{$fee.urlPayment}"><i class="bi bi-cash-coin" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PAYMENTS')}</a>{/if}
                            {if !$isClosed && !$fee.isReserved}
                            <a class="btn btn-secondary" href="{$fee.urlEdit}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('SYS_EDIT')}</a>
                            {if $fee.isManual}
                                <form action="{$urlReset}" method="post">
                                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                                    <input type="hidden" name="fee" value="{$fee.uuid}">
                                    <button class="btn btn-secondary" type="submit"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FEE_RESET')}</button>
                                </form>
                            {/if}
                            {if !$fee.hasPayments}
                            <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_delete_{$fee.id}" aria-expanded="false" aria-controls="adm_finance_delete_{$fee.id}">
                                <i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('SYS_DELETE')}
                            </button>
                            {/if}
                            {/if}
                        </div>
                        {if !$isClosed && !$fee.hasPayments && !$fee.isReserved}
                        <form class="collapse" id="adm_finance_delete_{$fee.id}" action="{$urlDelete}" method="post">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <input type="hidden" name="fee" value="{$fee.uuid}">
                            <div class="d-flex flex-wrap align-items-center gap-2 pt-3">
                                <span>{$l10n->get('PLG_FINANCE_FEE_DELETE_CONFIRM')}</span>
                                <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_FEE_DELETE_NOW')}</button>
                            </div>
                        </form>
                        {/if}
                    </div>
                </div>
            </div>
        {/foreach}
    </div>
</section>
{/foreach}

{* also without fees, because payments for another year may have been made in this one *}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_export_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_export_title">{$l10n->get('PLG_FINANCE_EXPORT')} {$year}</h2>
            <p>{$l10n->get('PLG_FINANCE_EXPORT_DESC')}</p>
            {include 'finance.export.tpl' exports=$exports}
        </div>
    </section>

{if count($groups) > 0 || count($history) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_close_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_close_title">{$l10n->get('PLG_FINANCE_YEAR_CLOSING')} {$year}</h2>
            <p>{if !$isClosed}{$l10n->get('PLG_FINANCE_YEAR_CLOSE_DESC')}{elseif $canOpen}{$l10n->get('PLG_FINANCE_YEAR_OPEN_DESC')}{else}{$l10n->get('PLG_FINANCE_YEAR_OPEN_ADMIN')}{/if}</p>
            {if !$isClosed || $canOpen}
                <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_year_form" aria-expanded="false" aria-controls="adm_finance_year_form">
                    <i class="bi bi-{if $isClosed}unlock{else}lock{/if}" aria-hidden="true"></i> {if $isClosed}{$l10n->get('PLG_FINANCE_YEAR_OPEN')}{else}{$l10n->get('PLG_FINANCE_YEAR_CLOSE')}{/if} …
                </button>
                <form class="collapse" id="adm_finance_year_form" action="{if $isClosed}{$urlOpen}{else}{$urlClose}{/if}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <div class="pt-3">
                        {if $isClosed}
                            <label class="form-label" for="adm_finance_year_reason">{$l10n->get('PLG_FINANCE_YEAR_REASON')}</label>
                            <input class="form-control mb-3" type="text" id="adm_finance_year_reason" name="reason" maxlength="{$reasonLength}" required>
                        {else}
                            <p>{$l10n->get('PLG_FINANCE_YEAR_CLOSE_CONFIRM', array($year))}</p>
                        {/if}
                        <button class="btn btn-primary" type="submit">{if $isClosed}{$l10n->get('PLG_FINANCE_YEAR_OPEN')}{else}{$l10n->get('PLG_FINANCE_YEAR_CLOSE')}{/if}</button>
                    </div>
                </form>
            {/if}
            {if count($history) > 0}
                <ul class="list-unstyled small mt-3 mb-0">
                    {foreach $history as $entry}
                        <li class="border-top py-2 text-break">{$entry.text|escape}{if $entry.reason !== ''}: {$entry.reason|escape}{/if}</li>
                    {/foreach}
                </ul>
            {/if}
        </div>
    </section>
{/if}

{if count($years) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_years_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_years_title">{$l10n->get('PLG_FINANCE_FEES_YEARS')}</h2>
            <ul class="list-unstyled mb-0">
                {foreach $years as $other}
                    <li class="border-top">
                        <a class="d-flex justify-content-between gap-2 py-2" href="{$other.url}"><span>{$other.year} ({$other.count})</span><span class="text-end">{$other.total|escape}{if $other.open !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_OPEN')}: {$other.open|escape}</span>{/if}</span></a>
                    </li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}
{include 'finance.wizard.nav.tpl'}
