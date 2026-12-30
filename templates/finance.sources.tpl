<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}

    {if !$relationsEnabled}
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
            <div>{$l10n->get('PLG_FINANCE_RELATIONS_DISABLED')}</div>
        </div>
    {/if}

    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_SOURCES')}</div>
        <div class="card-body">
            {include 'sys-template-parts/form.select.tpl' data=$elements['finance_payer_relation_type']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['finance_entry_field']}
            <div class="row">
                <div class="offset-sm-3 col-sm-9">
                    <a class="d-inline-block py-2" href="{$urlProfileFields}"><i class="bi bi-ui-radios" aria-hidden="true"></i> {$l10n->get('SYS_EDIT_PROFILE_FIELDS')}</a>
                    {if $urlEntries !== ''}<a class="d-block py-2" href="{$urlEntries}"><i class="bi bi-calendar-check" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ENTRIES')}</a>{/if}
                </div>
            </div>
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
