{include 'finance.years.tpl'}
{if $urlEntries !== ''}<p><a href="{$urlEntries}">{$l10n->get('PLG_FINANCE_BOOKINGS')}</a></p>{/if}
{if $own > 0 && $isVisible}
    <div class="alert alert-warning d-flex gap-2" role="note"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_AUDIT_OWN', array($own))}</div></div>
{/if}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_audit_state">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_audit_state">{if $status === 'audit_completed'}{$l10n->get('PLG_FINANCE_AUDIT_COMPLETED')}{elseif $isOpen}{$l10n->get('PLG_FINANCE_AUDIT_RUNNING')}{elseif $isYearClosed}{$l10n->get('PLG_FINANCE_CASH_YEAR_WITHOUT_AUDIT')}{else}{$l10n->get('PLG_FINANCE_AUDIT_NOT_RELEASED')}{/if}</h2>
        {if $isYearClosed}<p class="mb-2 fw-semibold"><i class="bi bi-lock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_YEAR_IS_CLOSED')}</p>{/if}
        {if $isVisible}
            <p class="mb-2">{$l10n->get('PLG_FINANCE_AUDIT_PROGRESS', array($checked, $total, $questions))}</p>
            {if $result}
                <p class="mb-2 text-break">{$l10n->get('PLG_FINANCE_AUDIT_AUDITORS')}: {$result.auditors|escape} · {if $result.checked < $result.total}{$l10n->get('PLG_FINANCE_AUDIT_SCOPE_SAMPLE', array($result.checked, $result.total))}{else}{$l10n->get('PLG_FINANCE_AUDIT_SCOPE_FULL')}{/if}</p>
                {if $result.notes !== ''}<p class="mb-2 text-break" style="white-space: pre-line">{$result.notes|escape}</p>{/if}
                {if $result.hash !== ''}<p class="small text-body-secondary text-break mb-2">{$l10n->get('PLG_FINANCE_CHECK_HASH')}: <code>{$result.hash|escape}</code></p>{/if}
            {/if}
        {elseif $isManager}
            <p>{$l10n->get('PLG_FINANCE_AUDIT_RELEASE_DESC')}</p>
            {if !$isClosed}<p class="fw-semibold">{$l10n->get('PLG_FINANCE_AUDIT_NOT_CLOSED')}</p>{/if}
        {elseif !$isYearClosed}
            <p>{$l10n->get('PLG_FINANCE_AUDIT_WAIT')}</p>
        {/if}
        {foreach $problems as $problem}
            <div class="alert alert-danger d-flex gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$problem|escape}</div></div>
        {/foreach}
        {if $isVisible && ($isManager || $isAuditor || $isYearClosed)}<p><a class="btn btn-secondary" href="{$urlReport}"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_AUDIT_REPORT')}</a></p>{/if}
        <form class="d-flex flex-wrap gap-2" action="{$urlState}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            {if $isManager && !$isVisible && $isClosed}<button class="btn btn-primary" type="submit" name="action" value="release"><i class="bi bi-unlock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_AUDIT_RELEASE')}</button>{/if}
            {if $isManager && $isOpen}<button class="btn btn-secondary" type="submit" name="action" value="withdraw">{$l10n->get('PLG_FINANCE_AUDIT_WITHDRAW')}</button>{/if}
            {if $isAuditor && $status === 'audit_completed'}<button class="btn btn-secondary" type="submit" name="action" value="reopen">{$l10n->get('PLG_FINANCE_AUDIT_REOPEN')}</button>{/if}
            {if $isAuditor && $isOpen}<button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_audit_complete" aria-expanded="false" aria-controls="adm_finance_audit_complete"><i class="bi bi-clipboard-check" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_AUDIT_COMPLETE')} …</button>{/if}
        </form>
        {if $isAuditor && $isOpen}
            <form class="collapse" id="adm_finance_audit_complete" action="{$urlState}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <div class="pt-3">
                    {if $questions > 0}
                        <p class="mb-0">{$l10n->get('PLG_FINANCE_AUDIT_QUESTIONS_OPEN')}</p>
                    {else}
                        <div class="mb-3">
                            <label class="form-label" for="adm_finance_auditors">{$l10n->get('PLG_FINANCE_AUDIT_AUDITORS')}</label>
                            <input class="form-control" type="text" id="adm_finance_auditors" name="auditors" maxlength="1000" required value="{$auditor|escape}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="adm_finance_audit_notes">{$l10n->get('PLG_FINANCE_AUDIT_NOTES')}</label>
                            <textarea class="form-control" id="adm_finance_audit_notes" name="notes" rows="3" maxlength="1000"></textarea>
                        </div>
                        {if $checked < $total}
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="adm_finance_audit_sample" name="sample" value="1" required>
                                <label class="form-check-label" for="adm_finance_audit_sample">{$l10n->get('PLG_FINANCE_AUDIT_SAMPLE', array($checked, $total))}</label>
                            </div>
                        {/if}
                        <button class="btn btn-primary" type="submit" name="action" value="complete">{$l10n->get('PLG_FINANCE_AUDIT_COMPLETE')}</button>
                    {/if}
                </div>
            </form>
        {/if}
        {if $events}
            <ul class="list-unstyled small text-body-secondary mt-3 mb-0">
                {foreach $events as $event}<li>{$event.name|escape} · {$event.by|escape}</li>{/foreach}
            </ul>
        {/if}
    </div>
</section>
{if $isVisible}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_audit_accounts">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_audit_accounts">{$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</h2>
            <p class="text-body-secondary">{$l10n->get('PLG_FINANCE_AUDIT_ACCOUNTS_DESC')}</p>
            {include 'finance.cash.balances.tpl'}
        </div>
    </section>
    <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="{$l10n->get('PLG_FINANCE_BOOKINGS')}">
        {foreach $filters as $item}<a class="btn {if $item.id === $filter}btn-primary{else}btn-secondary{/if}" href="{$item.url}"{if $item.id === $filter} aria-current="page"{/if}>{$item.name|escape}</a>{/foreach}
    </nav>
    <div class="list-group mb-4">
        {foreach $entries as $entry}
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-3" href="{$entry.url}">
                <span class="text-break">
                    <i class="bi {if $entry.isChecked}bi-check-circle-fill text-success{else}bi-circle text-body-secondary{/if}" role="img" aria-label="{if $entry.isChecked}{$l10n->get('PLG_FINANCE_AUDIT_CHECKED')}{else}{$l10n->get('PLG_FINANCE_AUDIT_UNCHECKED')}{/if}"></i>
                    <span class="fw-semibold">{$entry.name|escape}</span>{if $entry.question !== ''} <span class="badge ms-0 fw-normal text-bg-warning">{$entry.question|escape}</span>{/if}{if $entry.badge !== ''} <span class="badge ms-0 fw-normal text-bg-secondary">{$entry.badge|escape}</span>{/if}
                    {if $entry.purpose !== ''}<span class="d-block small">{$entry.purpose|escape}</span>{/if}
                    <span class="d-block small text-body-secondary">{$entry.date|escape} · {$entry.title|escape} · {$entry.account|escape}{if $entry.labels !== ''} · {$entry.labels|escape}{/if}{if $entry.receipts > 0} · <i class="bi bi-paperclip" role="img" aria-label="{$l10n->get('PLG_FINANCE_RECEIPTS')}"></i> {$entry.receipts}{elseif $entry.lacksReceipt} · {$l10n->get('PLG_FINANCE_BOOKING_LACKS_RECEIPT')}{/if}</span>
                </span>
                <span class="fw-semibold text-nowrap{if $entry.isInvalid} text-decoration-line-through text-body-secondary{/if}">{$entry.amount|escape}</span>
            </a>
        {foreachelse}
            <div class="list-group-item">{$l10n->get('SYS_NO_ENTRIES')}</div>
        {/foreach}
    </div>
    {if $more > 0}<p>{$l10n->get('PLG_FINANCE_BOOKINGS_MORE', array($more))}</p>{/if}
{/if}
