{if $change !== ''}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_ACCOUNT_CHANGE')} {$change|escape}</div>
    </div>
{/if}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['fingerprint']}
    {if !$hasKinds}{include 'sys-template-parts/form.input.tpl' data=$elements['kind']}{/if}
    <div class="card admidio-field-group">
        <div class="card-header text-break">{$name|escape}</div>
        <div class="card-body">
            {if $hasKinds}{include 'sys-template-parts/form.select.tpl' data=$elements['kind']}{/if}
            {include 'sys-template-parts/form.input.tpl' data=$elements['iban']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['bic']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['bank']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['holder']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['reference']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['date']}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
