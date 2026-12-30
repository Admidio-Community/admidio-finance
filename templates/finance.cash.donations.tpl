{include 'finance.years.tpl'}
{if !$hasCategory}
    <div class="alert alert-info d-flex gap-2" role="note"><i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_DONATION_NO_CATEGORY')} <a class="alert-link" href="{$urlLabels}">{$l10n->get('PLG_FINANCE_LABELS')}</a></div></div>
{/if}
{if !$isReady}
    <div class="alert alert-warning d-flex gap-2" role="note"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_DONATION_NOTICE_OLD')}</div></div>
{/if}
<p><a class="btn btn-secondary" href="{$urlNotice}"><i class="bi bi-bank" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DONATION_NOTICE')}</a>{if $validUntil !== ''} <span class="d-inline-block small text-body-secondary">{$l10n->get('PLG_FINANCE_DONATION_VALID', array($validUntil))}</span>{/if}</p>
<form class="card admidio-card mb-4" style="min-height: 0" action="{$urlEdit}" method="get">
    <input type="hidden" name="mode" value="cash_donation_edit">
    <input type="hidden" name="year" value="{$year}">
    <div class="card-body">
        <h2 class="card-title h5">{$l10n->get('PLG_FINANCE_DONATIONS')}</h2>
        <p>{$l10n->get('PLG_FINANCE_DONATIONS_DESC')}</p>
        {foreach $donations as $donation}
            <div class="d-flex gap-3 border-top py-2">
                {if $donation.number === ''}<input class="form-check-input focus-ring flex-shrink-0" type="checkbox" id="adm_finance_donation_{$donation@key}" name="entries[]" value="{$donation@key}">{/if}
                <label class="flex-grow-1 text-break"{if $donation.number === ''} for="adm_finance_donation_{$donation@key}"{/if}>{$donation.partner|escape}<span class="d-block small fw-normal text-body-secondary">{$donation.text|escape}</span>{if $donation.number !== ''}<a class="small" href="{$donation.url}">{$l10n->get('PLG_FINANCE_DONATION_CERTIFICATE')} {$donation.number|escape}</a>{/if}</label>
                <span class="text-nowrap">{$donation.amount|escape}</span>
            </div>
        {foreachelse}
            <p class="border-top pt-2 mb-0">{$l10n->get('SYS_NO_ENTRIES')}</p>
        {/foreach}
        {if $donations && $isReady}<button class="btn btn-primary mt-3" type="submit"><i class="bi bi-file-earmark-plus" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DONATION_ADD')}</button>{/if}
    </div>
</form>
{if $certificates}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_certificates">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_certificates">{$l10n->get('PLG_FINANCE_DONATION_CERTIFICATES')}</h2>
            {foreach $certificates as $certificate}
                <a class="d-flex justify-content-between gap-3 border-top py-2 text-body text-decoration-none focus-ring" href="{$certificate.url}">
                    <span class="text-break">{$certificate.text|escape}{if $certificate.isRevoked} <span class="badge text-bg-secondary ms-0">{$l10n->get('PLG_FINANCE_DONATION_REVOKED')}</span>{/if}</span>
                    <span class="text-nowrap">{$certificate.amount|escape}</span>
                </a>
            {/foreach}
        </div>
    </section>
{/if}
