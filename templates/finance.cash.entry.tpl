<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_entry_title">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <h2 class="card-title h5" id="adm_finance_entry_title">{$entry.title|escape}{if $entry.badge !== '' && !$entry.isDraft} <span class="badge ms-0 fw-normal text-bg-secondary">{$entry.badge|escape}</span>{/if}</h2>
            <span class="fs-5 fw-semibold text-nowrap{if $entry.isInvalid} text-decoration-line-through{/if}">{$entry.amount|escape}</span>
        </div>
        <dl>
            {foreach $details as $detail}
                <dt class="small text-body-secondary fw-normal">{$l10n->get($detail@key)}</dt>
                <dd class="text-break">{$detail|escape}</dd>
            {/foreach}
        </dl>
        {if count($lines) > 0}<h3 class="h6">{$l10n->get('PLG_FINANCE_BOOKING_LINES')}</h3>{/if}
        <ul class="list-unstyled">
            {foreach $lines as $line}
                <li class="d-flex justify-content-between gap-3 border-top py-2"><span class="text-break">{if $line.text !== ''}{$line.text|escape}{else}–{/if}</span><span class="text-nowrap">{$line.amount|escape}</span></li>
            {/foreach}
        </ul>
        {if $urlOtherSide !== ''}<p><a href="{$urlOtherSide}">{$l10n->get('PLG_FINANCE_TRANSFER_OTHER_SIDE')}</a></p>{/if}
        {if $urlCancels !== ''}<p><a href="{$urlCancels}">{$l10n->get('PLG_FINANCE_BOOKING_SHOW_ORIGINAL')}</a></p>{/if}
        {if $urlCancelledBy !== ''}<p><a href="{$urlCancelledBy}">{$l10n->get('PLG_FINANCE_BOOKING_SHOW_CANCELLATION')}</a></p>{/if}
        {if $entry.booked !== ''}<p class="small text-body-secondary mb-0">{$entry.booked|escape}</p>{/if}
        {if $hash !== ''}<p class="small text-body-secondary text-break mb-0">{$l10n->get('PLG_FINANCE_CHECK_HASH')}: <code>{$hash|escape}</code></p>{/if}
    </div>
</section>
<div class="d-flex flex-wrap gap-2 mb-4">
    {if $urlBook !== ''}
        <form action="{$urlBook}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKING_BOOK')}</button>
        </form>
    {/if}
    {if $urlEdit !== ''}<a class="btn btn-secondary" href="{$urlEdit}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('SYS_EDIT')}</a>{/if}
    {if $urlCancel !== ''}<a class="btn btn-secondary" href="{$urlCancel}"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKING_CANCEL')}</a>{/if}
    {if $urlDiscard !== ''}
        <button class="btn btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_discard" aria-expanded="false" aria-controls="adm_finance_discard"><i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKING_DISCARD')}</button>
    {/if}
    {if $urlList !== ''}<a class="btn btn-secondary" href="{$urlList}"><i class="bi bi-list-ul" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKINGS')}</a>{/if}
</div>
{if $urlDiscard !== ''}
    <form class="collapse" id="adm_finance_discard" action="{$urlDiscard}" method="post">
        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
            <span>{$l10n->get('PLG_FINANCE_BOOKING_DISCARD_CONFIRM')}</span>
            <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_BOOKING_DISCARD')}</button>
        </div>
    </form>
{/if}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_receipts_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_receipts_title">{$l10n->get('PLG_FINANCE_RECEIPTS')}</h2>
        <ul class="list-unstyled">
            {foreach $receipts as $receipt}
                <li class="d-flex justify-content-between align-items-center gap-2 border-top py-2">
                    <span class="text-break">
                        <a href="{$receipt.url}" target="_blank" rel="noopener"><i class="bi {$receipt.icon}" aria-hidden="true"></i> {$receipt.name|escape}</a>{if $receipt.isLate} <span class="badge ms-0 fw-normal text-bg-secondary">{$l10n->get('PLG_FINANCE_RECEIPT_LATE')}</span>{/if}
                        <span class="d-block small text-body-secondary">{$receipt.details|escape}</span>
                    </span>
                    {if $receipt.urlRemove !== ''}
                        <form action="{$receipt.urlRemove}" method="post">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <button class="btn btn-secondary" type="submit" title="{$l10n->get('PLG_FINANCE_RECEIPT_REMOVE')}" aria-label="{$l10n->get('PLG_FINANCE_RECEIPT_REMOVE')}: {$receipt.name|escape}"><i class="bi bi-trash m-0" aria-hidden="true"></i></button>
                        </form>
                    {/if}
                </li>
            {foreachelse}
                <li class="border-top py-2">{$l10n->get('PLG_FINANCE_RECEIPTS_NONE')}</li>
            {/foreach}
        </ul>
        {if $urlAttach !== ''}
            <form action="{$urlAttach}" method="post" enctype="multipart/form-data">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <label class="form-label" for="adm_finance_receipts">{$l10n->get('PLG_FINANCE_RECEIPT_ADD')}</label>
                {include 'finance.cash.upload.tpl'}
                <button class="btn btn-secondary mt-2" type="submit"><i class="bi bi-upload" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RECEIPT_UPLOAD')}</button>
            </form>
        {/if}
    </div>
</section>
{if $audit !== null}{include 'finance.cash.audit.entry.tpl'}{/if}
{if count($log) > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_log_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_log_title">{$l10n->get('PLG_FINANCE_BOOKING_LOG')}</h2>
            <ul class="list-unstyled mb-0">
                {foreach $log as $event}
                    <li class="border-top py-2 text-break">
                        {$event.text|escape} <span class="small text-body-secondary">{$event.time|escape} · {$event.by|escape}</span>
                        {foreach $event.changes as $change}
                            <span class="d-block small">{$l10n->get($change@key)}: <del>{$change[0]|escape}</del> <i class="bi bi-arrow-right" aria-hidden="true"></i> {$change[1]|escape}</span>
                        {/foreach}
                    </li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}
