{if $result !== null}
    <div class="alert alert-{if $result.failed > 0 || $result.left > 0}warning{else}success{/if}" role="status">
        <p class="mb-0">{$l10n->get('PLG_FINANCE_REQUEST_SENT', array($result.sent))}</p>
        {if $result.failed > 0}<p class="mt-2 mb-0">{$l10n->get('PLG_FINANCE_REQUEST_FAILED', array($result.failed))}</p>{/if}
        {if $result.left > 0}<p class="mt-2 mb-0">{$l10n->get('PLG_FINANCE_REQUEST_LEFT', array($result.left))}</p>{/if}
    </div>
{/if}
<p>{$l10n->get('PLG_FINANCE_REQUESTS_DESC')}</p>
{if count($years) > 0}
    <p>{$l10n->get('PLG_FINANCE_REQUEST_YEARS')}:{foreach $years as $year => $url} <a class="d-inline-block py-2 px-1" href="{$url}">{$year}</a>{/foreach}</p>
{/if}
{if !$hasAccount}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_CREDITOR_IBAN_INVALID')}{if $urlPreferences !== ''} <a class="alert-link" href="{$urlPreferences}">{$l10n->get('SYS_SETTINGS')}</a>{/if}</div>
    </div>
{/if}
{if count($groups) === 0 && count($missing) === 0}
    <p>{$l10n->get('PLG_FINANCE_REQUESTS_NOTHING')}</p>
{/if}
{if count($groups) > 0}
    <form class="card admidio-card mb-4" id="adm_finance_requests_form" style="min-height: 0" action="{$urlSend}" method="post" data-running="{$l10n->get('PLG_FINANCE_NOTIFY_RUNNING')}">
        <div class="card-body">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <input type="hidden" name="since" value="{$since}">
            {foreach $groups as $status => $rows}
                <fieldset class="mb-3">
                    <legend class="h6">{$titles[$status]} ({count($rows)})</legend>
                    <ul class="list-unstyled mb-0">
                        {foreach $rows as $row}
                            <li class="border-top">
                                <label class="d-flex align-items-center gap-3 py-3 fw-normal">
                                    <input class="form-check-input flex-shrink-0 mt-0" type="checkbox" name="fee[]" value="{$row.uuid}"{if $row.email === ''} disabled{elseif $row.isSelected} checked{/if}>
                                    <span class="flex-grow-1 text-break">{$row.name|escape}
                                        <span class="d-block small text-body-secondary">{$row.text|escape}{if $row.isPartlyPaid} · {$l10n->get('PLG_FINANCE_PARTLY_PAID')}{/if}</span>
                                        <span class="d-block small text-body-secondary">{if $row.email === ''}{$l10n->get('PLG_FINANCE_REQUEST_NO_EMAIL')}{else}{$row.email|escape}{/if}{if $row.requested !== ''} · {$l10n->get('PLG_FINANCE_REQUEST_LAST', array($row.requested))}{/if}</span>
                                        {if $row.isFailed}<span class="d-block small"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REQUEST_ROW_FAILED')}</span>{/if}
                                    </span>
                                    <span class="fw-semibold text-nowrap">{$row.open|escape}</span>
                                </label>
                            </li>
                        {/foreach}
                    </ul>
                </fieldset>
            {/foreach}
            {if $more > 0}
                <p class="border-top pt-3">{$l10n->get('PLG_FINANCE_MORE_ENTRIES', array($more))}</p>
            {/if}
            <div class="border-top pt-3 mb-3">
                <label class="form-label" for="adm_finance_pay_day">{$l10n->get('PLG_FINANCE_REQUEST_DAY')}</label>
                <input class="form-control w-auto" type="date" id="adm_finance_pay_day" name="pay_day" value="{$payDay}" min="{$today}" required>
            </div>
            {if $example !== null}
                <details class="mb-3">
                    <summary class="py-2">{$l10n->get('PLG_FINANCE_NOTIFY_PREVIEW')}</summary>
                    <div class="border rounded bg-body p-3">
                        <div class="small text-body-secondary text-break">{$l10n->get('SYS_TO')}: {$example.email|escape}</div>
                        <div class="fw-semibold text-break mb-2">{$example.mail->subject|escape}</div>
                        <div class="text-break" style="white-space: pre-line">{$example.mail->text|escape}</div>
                    </div>
                </details>
            {/if}
            <p class="fw-semibold" id="adm_finance_requests_state" role="status"></p>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit"{if !$hasAccount} disabled{/if}><i class="bi bi-envelope-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REQUEST_SEND')} <span data-finance-count></span></button>
                <a class="btn btn-secondary" href="{$urlText}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_TEXT_EDIT')}</a>
            </div>
        </div>
    </form>
{/if}
{if $hasLetters}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_letters_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_letters_title">{$l10n->get('PLG_FINANCE_REQUEST_LETTERS')}</h2>
            <p>{$l10n->get('PLG_FINANCE_REQUEST_LETTERS_DESC')}</p>
            {if count($missing) > 0}
                <ul class="list-unstyled">
                    {foreach $missing as $row}
                        <li class="d-flex justify-content-between gap-3 border-top py-2"><span class="text-break">{$row.name|escape}</span><span class="text-nowrap">{$row.open|escape}</span></li>
                    {/foreach}
                </ul>
            {/if}
            <div class="d-flex flex-wrap gap-2">
                {foreach $urlLetters as $format => $url}
                    <a class="btn btn-secondary" href="{$url}" download><i class="bi bi-download" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_EXPORT_LETTERS')} ({$format})</a>
                {/foreach}
            </div>
        </div>
    </section>
{/if}
{if count($groups) > 0}
<script>
{literal}
(() => {
    const form = document.getElementById('adm_finance_requests_form');
    const button = form.querySelector('button[type=submit]');
    const state = document.getElementById('adm_finance_requests_state');
    const isLocked = button.disabled;
    const count = () => {
        const number = form.querySelectorAll('input[name="fee[]"]:checked').length;
        form.querySelector('[data-finance-count]').textContent = '(' + number + ')';
        button.disabled = isLocked || number === 0;
    };
    form.addEventListener('change', count);
    count();
    // a large club needs several requests, so the form is sent again as long as e-mails go out
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = new FormData(form);
        const total = {sent: 0, failed: 0, left: 0};
        let target = '';
        button.disabled = true;
        state.textContent = form.dataset.running;
        try {
            for (;;) {
                const response = await fetch(form.action, {method: 'POST', body: data});
                const url = new URL(response.url);
                if (!url.searchParams.has('sent')) {
                    // an error message of Admidio
                    document.open();
                    document.write(await response.text());
                    document.close();
                    return;
                }
                const sent = Number(url.searchParams.get('sent'));
                total.sent += sent;
                total.failed += Number(url.searchParams.get('failed'));
                total.left = Number(url.searchParams.get('left'));
                state.textContent = form.dataset.running + ' (' + total.sent + ')';
                Object.entries(total).forEach(([name, value]) => url.searchParams.set(name, value));
                target = url.href;
                if (total.left === 0 || sent === 0) {
                    break;
                }
            }
        } catch (error) {
            target = target || window.location.href;
        }
        window.location.href = target;
    });
})();
{/literal}
</script>
{/if}
