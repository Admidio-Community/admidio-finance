<div class="text-start">
{include 'finance.letterhead.tpl'}
{if !$printView}
    <p>{$l10n->get('PLG_FINANCE_AUDIT_REPORT_DESC')}</p>
    <p><a class="btn btn-primary" href="{$urlPrint}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_HANDOVER_PRINT')}</a></p>
{/if}
<p class="fw-semibold">{$organization|escape} · {$period|escape}</p>
{if !$result}<div class="alert alert-warning d-flex gap-2" role="note"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_REPORT_NOT_AUDITED')}</div></div>{/if}
<section class="mb-4" aria-labelledby="adm_finance_audit_report_scope">
    <h2 class="h5" id="adm_finance_audit_report_scope">{$l10n->get('PLG_FINANCE_AUDIT_REPORT_SCOPE')}</h2>
    {if $result}<p class="mb-1 text-break">{$l10n->get('PLG_FINANCE_AUDIT_AUDITORS')}: {$result.auditors|escape} · {$completed|escape}</p>{/if}
    <p class="mb-1">{if $checked < $total}{$l10n->get('PLG_FINANCE_AUDIT_SCOPE_SAMPLE', array($checked, $total))}{else}{$l10n->get('PLG_FINANCE_AUDIT_SCOPE_FULL')}{/if}</p>
    <ul>{foreach $facts as $fact}<li>{$fact|escape}</li>{/foreach}</ul>
</section>
<section class="mb-4" aria-labelledby="adm_finance_audit_report_accounts">
    <h2 class="h5" id="adm_finance_audit_report_accounts">{$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</h2>
    {include 'finance.cash.balances.tpl'}
    {foreach $transits as $transit}<p class="mb-1">{$l10n->get('PLG_FINANCE_HANDOVER_TRANSIT', array($transit@key, $transit))|escape}</p>{/foreach}
</section>
<section class="mb-4" aria-labelledby="adm_finance_audit_report_findings">
    <h2 class="h5" id="adm_finance_audit_report_findings">{$l10n->get('PLG_FINANCE_AUDIT_REPORT_FINDINGS')}</h2>
    {foreach $problems as $problem}<p class="fw-semibold">{$problem|escape}</p>{/foreach}
    {foreach $findings as $finding}
        <div class="border-top py-2 text-break">
            <p class="mb-1"><span class="fw-semibold">{$finding.name|escape}</span> · {$finding.date|escape} · {$finding.amount|escape}{if $finding.question !== ''} · {$finding.question|escape}{/if}</p>
            {foreach $finding.events as $event}<p class="mb-1 small">{$event.name|escape} ({$event.by|escape}): {$event.text|escape}</p>{/foreach}
        </div>
    {foreachelse}
        <p>{$l10n->get('PLG_FINANCE_AUDIT_REPORT_NONE')}</p>
    {/foreach}
</section>
{if $result}
    <section class="mb-4" aria-labelledby="adm_finance_audit_report_result">
        <h2 class="h5" id="adm_finance_audit_report_result">{$l10n->get('PLG_FINANCE_AUDIT_NOTES')}</h2>
        <p class="text-break" style="white-space: pre-line">{if $result.notes !== ''}{$result.notes|escape}{else}–{/if}</p>
        {if $result.hash !== ''}<p class="small text-body-secondary text-break">{$l10n->get('PLG_FINANCE_CHECK_HASH')}: <code>{$result.hash|escape}</code></p>{/if}
    </section>
{/if}
<div class="row g-4 pt-5">
    <div class="col-6"><div class="border-top pt-1 small">{$l10n->get('PLG_FINANCE_AUDIT_REPORT_SIGNATURE')}</div></div>
    <div class="col-6"><div class="border-top pt-1 small">{$l10n->get('PLG_FINANCE_AUDIT_REPORT_SIGNATURE')}</div></div>
</div>
</div>
