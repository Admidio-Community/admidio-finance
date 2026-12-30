{if $isSaved}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_MODULES_SAVED')}</div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_MODULES_NOTE')}</div>
</div>
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_MODULES')}</div>
        <div class="card-body">
            {foreach $modules as $required}
                {include 'sys-template-parts/form.checkbox.tpl' data=$elements[$required@key]}
                {if $required !== ''}
                    <div class="row mt-n2 mb-3">
                        <div class="col-sm-9 offset-sm-3"><div class="form-switch small"><i class="bi bi-link-45deg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MODULE_NEEDS', array($required))}</div></div>
                    </div>
                {/if}
            {/foreach}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
