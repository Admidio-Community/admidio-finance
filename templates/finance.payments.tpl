<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_PAYMENTS_NOTE')}</div>
</div>
{if count($fees) === 0}
    <p>{$l10n->get('PLG_FINANCE_PAYMENTS_NOTHING')}</p>
{else}
    <form class="card admidio-card mb-4" style="min-height: 0" action="{$urlSave}" method="post">
        <div class="card-body">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <div class="mb-3">
                <label class="form-label" for="adm_finance_date">{$l10n->get('PLG_FINANCE_PAYMENT_DATE')}</label>
                <input class="form-control w-auto" type="date" id="adm_finance_date" name="date" value="{$today}" max="{$today}" required>
            </div>
            {if count($accounts) > 0}
                <div class="mb-3">
                    <label class="form-label" for="adm_finance_account">{$l10n->get('PLG_FINANCE_CASH_ACCOUNT')}</label>
                    <select class="form-select w-auto mw-100" id="adm_finance_account" name="account">
                        {foreach $accounts as $name}<option value="{$name@key}">{$name|escape}</option>{/foreach}
                    </select>
                </div>
            {/if}
            <ul class="list-unstyled">
                {foreach $fees as $fee}
                    <li class="border-top">
                        <label class="d-flex align-items-center gap-3 py-3">
                            <input class="form-check-input flex-shrink-0 mt-0" type="checkbox" name="fee[{$fee.uuid}]" value="{$fee.cents}">
                            <span class="flex-grow-1 text-break">{$fee.name|escape}<span class="d-block small text-body-secondary">{$fee.text|escape}{if $fee.hasPayments} · {$l10n->get('PLG_FINANCE_PARTLY_PAID')}{/if}</span></span>
                            <span class="fw-semibold text-nowrap">{$fee.sums.open|escape}</span>
                        </label>
                    </li>
                {/foreach}
            </ul>
            {if $more > 0}
                <p class="border-top pt-3">{$l10n->get('PLG_FINANCE_MORE_ENTRIES', array($more))}</p>
            {/if}
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PAYMENTS_SAVE')}</button>
        </div>
    </form>
{/if}
