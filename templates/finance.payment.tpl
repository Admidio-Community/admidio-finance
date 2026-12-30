{if $isDeleted}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_PAYMENT_DELETED')}</div>
    </div>
{/if}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_payment_title">
    <div class="card-body">
        <h2 class="card-title h5 text-break" id="adm_finance_payment_title">{$payer|escape}</h2>
        {include 'finance.sums.tpl' sums=$sums}
        {foreach $payments as $payment}
            <div class="border-top py-2">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="text-break">
                        {$payment.date|escape}{if $payment.isReturn} <span class="badge text-bg-warning fw-normal">{$l10n->get('PLG_FINANCE_PAYMENT_KIND_RETURN')}</span>{/if}
                        {if $payment.note !== ''}<span class="d-block small">{$payment.note|escape}</span>{/if}
                        {if $payment.urlEntry !== ''}<a class="d-block small" href="{$payment.urlEntry}">{$l10n->get('PLG_FINANCE_CASH_FEES_ENTRY')}</a>{/if}
                        {if $payment.user !== ''}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_PAYMENT_BY', array($payment.user))|escape}</span>{/if}
                    </span>
                    <span class="d-flex align-items-center gap-2">
                        <span class="fw-semibold text-nowrap">{$payment.amount|escape}</span>
                        {if !$isClosed && !$payment.isBooked}
                            <button class="btn btn-secondary collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_delete_{$payment@index}" aria-expanded="false" aria-controls="adm_finance_delete_{$payment@index}" aria-label="{$l10n->get('PLG_FINANCE_PAYMENT_DELETE')}">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        {/if}
                    </span>
                </div>
                {if !$isClosed && !$payment.isBooked}
                    <form class="collapse" id="adm_finance_delete_{$payment@index}" action="{$urlDelete}" method="post">
                        <input type="hidden" name="adm_csrf_token" value="{$sessionToken}">
                        <input type="hidden" name="payment" value="{$payment.uuid}">
                        <div class="d-flex flex-wrap align-items-center gap-2 pt-3">
                            <span>{$l10n->get('PLG_FINANCE_PAYMENT_DELETE_CONFIRM')}</span>
                            <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_PAYMENT_DELETE')}</button>
                        </div>
                    </form>
                {/if}
            </div>
        {foreachelse}
            <p class="border-top pt-3 mb-0">{$l10n->get('PLG_FINANCE_PAYMENTS_NONE')}</p>
        {/foreach}
    </div>
</section>

<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['paid']}
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_PAYMENT_NEW')}</div>
        <div class="card-body">
            {include 'sys-template-parts/form.select.tpl' data=$elements['kind']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['amount']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['date']}
            {if $withAccount}{include 'sys-template-parts/form.select.tpl' data=$elements['account']}{/if}
            {include 'sys-template-parts/form.input.tpl' data=$elements['note']}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
