<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_collection_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_collection_title">{if $isCompleted}{$l10n->get('PLG_FINANCE_COLLECTION_DONE')}{else}{$l10n->get('PLG_FINANCE_COLLECTION_PREPARED')}{/if}</h2>
        <dl class="mb-0">
            <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_DUE_DATE')}</dt><dd class="mb-0 text-nowrap">{$collection.date|escape}</dd></div>
            <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_COLLECTION_NUMBER')}</dt><dd class="mb-0">{$collection.count}</dd></div>
            <div class="d-flex justify-content-between gap-2 py-1 fw-semibold"><dt>{$l10n->get('PLG_FINANCE_COLLECTION_TOTAL')}</dt><dd class="mb-0 text-nowrap">{$collection.total|escape}</dd></div>
            <div class="d-flex justify-content-between gap-2 py-1 border-top"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_COLLECTION_CREDITOR')}</dt><dd class="mb-0 text-end text-break">{$creditor.name|escape}<span class="d-block small text-body-secondary">{$creditor.iban|escape} · {$creditor.id|escape}</span></dd></div>
        </dl>
    </div>
</section>

{if !$isCompleted}
    {if $hasMembershipFee}
        <div class="alert alert-warning d-flex gap-2" role="note">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_COLLECTION_DOUBLE')}</div>
        </div>
    {/if}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_steps_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_steps_title">{$l10n->get('PLG_FINANCE_COLLECTION_STEPS')}</h2>
            <ol class="list-unstyled mb-0">
                <li class="border-top py-3" id="adm_finance_notify" data-sent="{$notify.sent}" data-pending="{$notify.pending}">
                    <h3 class="h6">1. {$l10n->get('PLG_FINANCE_NOTIFY')}</h3>
                    <p>{$l10n->get('PLG_FINANCE_NOTIFY_DESC')}</p>
                    {if $notify.isShort}
                        <div class="alert alert-warning d-flex gap-2" role="note">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
                            <div>{$l10n->get('PLG_FINANCE_NOTIFY_SHORT')}</div>
                        </div>
                    {/if}
                    <p class="fw-semibold" id="adm_finance_notify_state" role="status">{$l10n->get('PLG_FINANCE_NOTIFY_STATE', array($notify.sent, $collection.count))}</p>
                    {if $notify.example !== null}
                        <details class="mb-3">
                            <summary class="py-2">{$l10n->get('PLG_FINANCE_NOTIFY_PREVIEW')}</summary>
                            <div class="border rounded bg-body p-3">
                                <div class="small text-body-secondary text-break">{$l10n->get('SYS_TO')}: {$notify.example.email|escape}</div>
                                <div class="fw-semibold text-break mb-2">{$notify.example.mail->subject|escape}</div>
                                <div class="text-break" style="white-space: pre-line">{$notify.example.mail->text|escape}</div>
                            </div>
                        </details>
                    {/if}
                    {if $notify.isPossible}
                        <div class="d-flex flex-wrap gap-2">
                            {if $notify.pending > 0}
                                <form action="{$notify.urlSend}" method="post" data-finance-notify data-running="{$l10n->get('PLG_FINANCE_NOTIFY_RUNNING')}">
                                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                                    <button class="btn btn-primary" type="submit"><i class="bi bi-envelope-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_SEND', array($notify.pending))}</button>
                                </form>
                            {/if}
                            <a class="btn btn-secondary" href="{$notify.urlText}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_TEXT_EDIT')}</a>
                        </div>
                    {/if}
                    {if count($notify.failed) > 0}
                        <div class="alert alert-warning mt-3 mb-0">
                            <p>{$l10n->get('PLG_FINANCE_NOTIFY_FAILED')}</p>
                            <ul>{foreach $notify.failed as $row}<li class="text-break">{$row.name|escape} ({$row.email|escape})</li>{/foreach}</ul>
                            {if $notify.isPossible}
                                <form action="{$notify.urlSend}" method="post">
                                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                                    <input type="hidden" name="retry" value="1">
                                    <button class="btn btn-secondary" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_RETRY')}</button>
                                </form>
                            {/if}
                        </div>
                    {/if}
                    {if count($notify.missing) > 0}
                        <div class="mt-3">
                            <p class="mb-2"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_MISSING', array(count($notify.missing)))}</p>
                            <ul class="list-unstyled mb-0">
                                {foreach $notify.missing as $row}
                                    <li class="border-top py-2 d-flex justify-content-between gap-3"><span class="text-break">{$row.name|escape}<span class="d-block small text-body-secondary">{$row.reference|escape}</span></span><span class="text-nowrap">{$row.amount|escape}</span></li>
                                {/foreach}
                            </ul>
                        </div>
                    {/if}
                    {if count($notify.missing) > 0 || count($notify.failed) > 0}
                        <div class="mt-3">
                            {include 'finance.export.tpl' exports=$letters}
                        </div>
                    {/if}
                </li>
                <li class="border-top py-3">
                    <h3 class="h6">2. {$l10n->get('PLG_FINANCE_COLLECTION_FILE')}</h3>
                    <p>{$l10n->get('PLG_FINANCE_COLLECTION_FILE_DESC')}</p>
                    <a class="btn btn-{if $isDue || $notify.pending > 0}secondary{else}primary{/if}" href="{$urlFile}" download><i class="bi bi-download" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COLLECTION_DOWNLOAD')}</a>
                </li>
                <li class="border-top py-3">
                    <h3 class="h6">3. {$l10n->get('PLG_FINANCE_COLLECTION_COMPLETE')}</h3>
                    <p>{$l10n->get('PLG_FINANCE_COLLECTION_COMPLETE_DESC')}</p>
                    {if $isDue}
                        <form action="{$urlComplete}" method="post">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COLLECTION_COMPLETE')}</button>
                        </form>
                    {else}
                        <p class="mb-0 text-body-secondary">{$l10n->get('PLG_FINANCE_COLLECTION_FROM', array($collection.date))}</p>
                    {/if}
                </li>
            </ol>
            <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_discard" aria-expanded="false" aria-controls="adm_finance_discard"><i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COLLECTION_DISCARD')}</button>
            <form class="collapse" id="adm_finance_discard" action="{$urlDiscard}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <p class="pt-3">{$l10n->get('PLG_FINANCE_COLLECTION_DISCARD_CONFIRM')}</p>
                {if $notify.sent > 0}<p>{$l10n->get('PLG_FINANCE_NOTIFY_DISCARD', array($notify.sent))}</p>{/if}
                <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_COLLECTION_DISCARD_NOW')}</button>
            </form>
        </div>
    </section>
{else}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_COLLECTION_RETURNS')} <a class="alert-link" href="{$urlFees}">{$l10n->get('PLG_FINANCE_FEES')} {$collection.year}</a></div>
    </div>
{/if}

<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_items_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_items_title">{$l10n->get('PLG_FINANCE_COLLECTION_ITEMS')}</h2>
        <ul class="list-unstyled mb-0">
            {foreach $items as $item}
                <li class="border-top py-2 d-flex justify-content-between gap-3">
                    <span class="text-break">{$item.name|escape}
                        {if $item.hasChange}<span class="badge text-bg-info fw-normal text-wrap text-start">{$l10n->get('PLG_FINANCE_COLLECTION_CHANGE')}</span>{/if}
                        <span class="d-block small text-body-secondary">{$item.account|escape}</span>
                        <span class="d-block small text-body-secondary">{$item.text|escape}</span>
                        {if $item.notified !== ''}<span class="d-block small text-body-secondary"><i class="bi bi-envelope-check" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_SENT', array($item.notified))}</span>{/if}
                    </span>
                    <span class="fw-semibold text-nowrap">{$item.amount|escape}</span>
                </li>
            {/foreach}
        </ul>
        {include 'finance.export.tpl' exports=$exports}
    </div>
</section>

{if !$isCompleted && $notify.pending > 0}
<script>
{literal}
// a large club needs several requests, so the form is sent again as long as e-mails go out
document.querySelector('form[data-finance-notify]')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const button = form.querySelector('button');
    const state = document.getElementById('adm_finance_notify_state');
    let sent = Number(document.getElementById('adm_finance_notify').dataset.sent);
    button.disabled = true;
    state.textContent = form.dataset.running;
    try {
        for (;;) {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
            const page = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('adm_finance_notify');
            if (!page || Number(page.dataset.sent) <= sent) {
                break;
            }
            sent = Number(page.dataset.sent);
            state.textContent = page.querySelector('#adm_finance_notify_state').textContent + ' ' + form.dataset.running;
            if (Number(page.dataset.pending) === 0) {
                break;
            }
        }
    } finally {
        window.location.reload();
    }
});
{/literal}
</script>
{/if}
