{if $deleted > 0}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_RETENTION_DELETED', array($deleted))}</div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{if $years > 0}{$l10n->get('PLG_FINANCE_RETENTION_NOTE', array($years))}{else}{$l10n->get('PLG_FINANCE_RETENTION_OFF')}{/if} <a class="alert-link" href="{$urlPreferences}">{$l10n->get('SYS_SETTINGS')}</a></div>
</div>
{if count($fees) === 0}
    <p>{$l10n->get('PLG_FINANCE_RETENTION_NONE')}</p>
{else}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_retention_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_retention_title">{$l10n->get('PLG_FINANCE_RETENTION_OVER')} ({count($fees)})</h2>
            <ul class="list-unstyled">
                {foreach $fees as $fee}
                    <li class="border-top py-2 d-flex justify-content-between gap-2">
                        <span class="text-break">{$fee.name|escape}<span class="d-block small text-body-secondary">{$fee.year} · {$fee.text|escape}</span></span>
                        <span class="text-end text-nowrap">{$fee.sums.amount|escape}{if $fee.sums.isOpen}<span class="d-block small">{$l10n->get('PLG_FINANCE_OPEN')}: {$fee.sums.open|escape}</span>{/if}</span>
                    </li>
                {/foreach}
            </ul>
            <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_retention_form" aria-expanded="false" aria-controls="adm_finance_retention_form">
                <i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('SYS_DELETE')} …
            </button>
            <form class="collapse" id="adm_finance_retention_form" action="{$urlDelete}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <input type="hidden" name="fingerprint" value="{$fingerprint}">
                <div class="pt-3">
                    <p>{$l10n->get('PLG_FINANCE_RETENTION_CONFIRM')}</p>
                    <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_RETENTION_DELETE', array(count($fees)))}</button>
                </div>
            </form>
        </div>
    </section>
{/if}
