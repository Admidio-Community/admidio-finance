{if $warning !== ''}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$warning}</div>
    </div>
{/if}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    <div class="admidio-form-required-notice"><span>{$l10n->get('SYS_REQUIRED_INPUT')}</span></div>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="card admidio-field-group">
        <div class="card-header text-break">{$title|escape}</div>
        <div class="card-body">
            {foreach $kinds as $kind}
                {if $kind === 'receipts'}
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="adm_finance_receipts">{$l10n->get('PLG_FINANCE_RECEIPT_ADD')}</label>
                        {include 'finance.cash.upload.tpl'}
                    </div>
                {elseif $kind === 'taxes'}
                    <div class="mb-3">
                        <div class="fw-bold mb-1" id="adm_finance_taxes_title">{$l10n->get('PLG_FINANCE_TAX_PART')}</div>
                        <div id="adm_finance_taxes" role="status" aria-labelledby="adm_finance_taxes_title"></div>
                    </div>
                {else}{include "sys-template-parts/form.{$kind}.tpl" data=$elements[$kind@key]}{/if}
            {/foreach}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
