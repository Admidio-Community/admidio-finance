<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_FEE_EDIT_NOTE')}</div>
    </div>
    <div class="card admidio-field-group">
        <div class="card-header text-break">{$payer|escape}</div>
        <div class="card-body">
            <p>{$l10n->get('PLG_FINANCE_FEE_CALCULATED')}: <span class="fw-semibold">{$calculated|escape}</span></p>
            {include 'sys-template-parts/form.input.tpl' data=$elements['amount']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['text']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['reason']}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
