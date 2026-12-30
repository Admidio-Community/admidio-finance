{if $isMinor}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_NEW_MINOR')}</div>
    </div>
{/if}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="card admidio-field-group">
        <div class="card-header text-break">{$name|escape} · {$l10n->get('PLG_FINANCE_NEW_SINCE', array($begin))}</div>
        <div class="card-body">
            {if isset($elements['birthday'])}{include 'sys-template-parts/form.input.tpl' data=$elements['birthday']}{/if}
            {if isset($elements['payer'])}{include 'sys-template-parts/form.select.tpl' data=$elements['payer']}{/if}
            {if isset($elements['entry'])}{include 'sys-template-parts/form.input.tpl' data=$elements['entry']}{/if}
            {if isset($elements['number'])}{include 'sys-template-parts/form.checkbox.tpl' data=$elements['number']}{/if}
            {foreach $profileFields as $id}{include 'sys-template-parts/form.input.tpl' data=$elements[$id]}{/foreach}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
