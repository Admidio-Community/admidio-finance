<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    <div class="admidio-form-required-notice"><span>{$l10n->get('SYS_REQUIRED_INPUT')}</span></div>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="card admidio-field-group">
        <div class="card-header text-break">{$title|escape}</div>
        <div class="card-body">
            {if $isNew}{include 'sys-template-parts/form.select.tpl' data=$elements['person']}{/if}
            {include 'sys-template-parts/form.select.tpl' data=$elements['level']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['number']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['begin']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['end']}
            <div id="adm_finance_member_proof">{include 'sys-template-parts/form.checkbox.tpl' data=$elements['proven']}</div>
            {if isset($elements['consent'])}{include 'sys-template-parts/form.input.tpl' data=$elements['consent']}{/if}
        </div>
    </div>
    <div class="card admidio-field-group" id="adm_finance_member_main">
        <div class="card-header">{$l10n->get('PLG_FINANCE_MEMBER_MAIN')}</div>
        <div class="card-body">
            {include 'sys-template-parts/form.input.tpl' data=$elements['main_last_name']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['main_first_name']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['main_number']}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
{if !$isNew}
    <details class="mt-4">
        <summary class="py-2">{$l10n->get('PLG_FINANCE_MEMBER_DELETE')}</summary>
        <p>{$l10n->get('PLG_FINANCE_MEMBER_DELETE_DESC')}</p>
        <form method="post" action="{$urlDelete}">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <button class="btn btn-danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('SYS_DELETE')}</button>
        </form>
    </details>
{/if}
