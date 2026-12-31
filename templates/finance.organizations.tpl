{if $isSaved}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_ORGANIZATIONS_SAVED')}</div>
    </div>
{/if}
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>
        <p>{$l10n->get('PLG_FINANCE_USE_SEPARATE_DESC')}</p>
        <p>{$l10n->get('PLG_FINANCE_USE_JOINT_DESC')}</p>
        <p>{$l10n->get('PLG_FINANCE_USE_CASH_DESC')}</p>
        <p>{$l10n->get('PLG_FINANCE_USE_NONE_DESC')}</p>
        <p class="mb-0">{$l10n->get('PLG_FINANCE_ORGANIZATIONS_PLUGIN')}</p>
    </div>
</div>
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_ORGANIZATIONS')}</div>
        <div class="card-body">
            {foreach $ids as $id}{include 'sys-template-parts/form.select.tpl' data=$elements["use_{$id}"]}{include 'sys-template-parts/form.checkbox.tpl' data=$elements["details_{$id}"]}{if $withCenters}{include 'sys-template-parts/form.select.tpl' data=$elements["center_{$id}"]}{/if}{/foreach}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
