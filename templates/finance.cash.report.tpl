<div class="text-start">
{include 'finance.letterhead.tpl'}
{if !$printView}
    {include 'finance.years.tpl'}
    <form class="row g-2 align-items-end mb-3" action="{$urlFilter}" method="get">
        <input type="hidden" name="mode" value="cash_report">
        <input type="hidden" name="year" value="{$year}">
        <div class="col-12 col-sm-auto">
            <label class="form-label" for="adm_finance_until">{$l10n->get('PLG_FINANCE_REPORT_UNTIL')}</label>
            <input class="form-control" type="date" id="adm_finance_until" name="until" value="{$until}" min="{$begin}" max="{$end}">
        </div>
        <div class="col-auto"><button class="btn btn-secondary" type="submit">{$l10n->get('PLG_FINANCE_BOOKINGS_SHOW')}</button></div>
        <div class="col-auto"><a class="btn btn-primary" href="{$urlPrint}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_HANDOVER_PRINT')}</a></div>
        <div class="col-auto"><a class="btn btn-secondary" href="{$urlJournal}"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REPORT_JOURNAL')}</a></div>
    </form>
    <p class="text-body-secondary">{$l10n->get('PLG_FINANCE_REPORT_DESC')}</p>
{/if}
<p class="fw-semibold">{$organization|escape} · {$period|escape}</p>
{if $drafts > 0}<div class="alert alert-warning d-flex gap-2" role="note"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_HANDOVER_DRAFTS', array($drafts))}</div></div>{/if}
{if $difference !== ''}<div class="alert alert-danger d-flex gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_REPORT_DIFFERENCE', array($difference))|escape}</div></div>{/if}
<section class="mb-4" aria-labelledby="adm_finance_report_accounts">
    <h2 class="h5" id="adm_finance_report_accounts">{$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle w-100">
            <thead><tr><th scope="col">{$l10n->get('SYS_NAME')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_CASH_BALANCE_BEFORE')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_IN')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_OUT')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_CASH_BALANCE_AFTER')}</th></tr></thead>
            <tbody>{foreach $accounts as $row}<tr><th class="fw-normal" scope="row">{$row.name|escape}</th><td class="text-end text-nowrap">{$row.begin|escape}</td><td class="text-end text-nowrap">{$row.in|escape}</td><td class="text-end text-nowrap">{$row.out|escape}</td><td class="text-end text-nowrap">{$row.end|escape}</td></tr>{/foreach}</tbody>
            <tfoot><tr class="fw-semibold"><th scope="row">{$l10n->get('PLG_FINANCE_REPORT_SUM')}</th><td class="text-end text-nowrap">{$sums.begin|escape}</td><td class="text-end text-nowrap">{$sums.in|escape}</td><td class="text-end text-nowrap">{$sums.out|escape}</td><td class="text-end text-nowrap">{$sums.end|escape}</td></tr></tfoot>
        </table>
    </div>
    <p class="small text-body-secondary">{$l10n->get('PLG_FINANCE_REPORT_TRANSFERS')}</p>
</section>
{foreach $groups as $rows}
    <section class="mb-4" aria-label="{$l10n->get($rows@key)}">
        <h2 class="h5">{$l10n->get($rows@key)}</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle w-100">
                <thead><tr><th scope="col">{$l10n->get('SYS_NAME')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_INCOME')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_EXPENSES')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_RESULT')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_BEFORE', array($previousName))}</th></tr></thead>
                <tbody>{foreach $rows as $row}<tr><th class="fw-normal" scope="row">{$row.name|escape}</th><td class="text-end text-nowrap">{$row.income|escape}</td><td class="text-end text-nowrap">{$row.expense|escape}</td><td class="text-end text-nowrap">{$row.result|escape}</td><td class="text-end text-nowrap">{$row.before|escape}</td></tr>{/foreach}</tbody>
                <tfoot><tr class="fw-semibold"><th scope="row">{$total.name|escape}</th><td class="text-end text-nowrap">{$total.income|escape}</td><td class="text-end text-nowrap">{$total.expense|escape}</td><td class="text-end text-nowrap">{$total.result|escape}</td><td class="text-end text-nowrap">{$total.before|escape}</td></tr></tfoot>
            </table>
        </div>
    </section>
{/foreach}
{if count($transits) > 0}
    <section class="mb-4" aria-labelledby="adm_finance_report_transits">
        <h2 class="h5" id="adm_finance_report_transits">{$l10n->get('PLG_FINANCE_CASH_TRANSITS')}</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle w-100">
                <thead><tr><th scope="col">{$l10n->get('SYS_NAME')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_IN')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_OUT')}</th><th class="text-end" scope="col">{$l10n->get('PLG_FINANCE_REPORT_REST')}</th></tr></thead>
                <tbody>{foreach $transits as $row}<tr><th class="fw-normal" scope="row">{$row.name|escape}</th><td class="text-end text-nowrap">{$row.in|escape}</td><td class="text-end text-nowrap">{$row.out|escape}</td><td class="text-end text-nowrap">{$row.rest|escape}</td></tr>{/foreach}</tbody>
            </table>
        </div>
    </section>
{/if}
<section class="mb-4" aria-labelledby="adm_finance_report_audit">
    <h2 class="h5" id="adm_finance_report_audit">{$l10n->get('PLG_FINANCE_AUDIT')}</h2>
    {if $result}
        <p class="mb-1 text-break">{$l10n->get('PLG_FINANCE_AUDIT_AUDITORS')}: {$result.auditors|escape} · {if $result.checked < $result.total}{$l10n->get('PLG_FINANCE_AUDIT_SCOPE_SAMPLE', array($result.checked, $result.total))}{else}{$l10n->get('PLG_FINANCE_AUDIT_SCOPE_FULL')}{/if}</p>
        {if $result.notes !== ''}<p class="mb-1 text-break" style="white-space: pre-line">{$result.notes|escape}</p>{/if}
    {else}
        <p class="mb-1">{if $closing}{$l10n->get('PLG_FINANCE_CASH_YEAR_WITHOUT_AUDIT')}{else}{$l10n->get('PLG_FINANCE_REPORT_NOT_AUDITED')}{/if}</p>
    {/if}
    {if !$closing}<p class="mb-1">{$l10n->get('PLG_FINANCE_REPORT_PRELIMINARY')}</p>{/if}
    {if $hash !== ''}<p class="small text-body-secondary text-break">{$l10n->get('PLG_FINANCE_CHECK_HASH')}: <code>{$hash|escape}</code></p>{/if}
</section>
<div class="row pt-5"><div class="col-8 col-sm-6"><div class="border-top pt-1 small">{$today|escape} · {$l10n->get('PLG_FINANCE_REPORT_SIGNATURE')}</div></div></div>
</div>
