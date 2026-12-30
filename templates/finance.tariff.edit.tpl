<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    <div class="admidio-form-required-notice"><span>{$l10n->get('SYS_REQUIRED_INPUT')}</span></div>

    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}

    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_TARIFF')}</div>
        <div class="card-body">
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_name']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_rol_id']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_type']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_amount']}
            {include 'sys-template-parts/form.multiline.tpl' data=$elements['ftr_tiers']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_usf_id']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_percent_of']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_per']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_period']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_group']}
            <datalist id="adm_finance_groups">{foreach $tariffGroups as $tariffGroup}<option value="{$tariffGroup|escape}"></option>{/foreach}</datalist>
        </div>
    </div>
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_CONDITIONS')}</div>
        <div class="card-body">
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_age_from']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_age_to']}
            {include 'sys-template-parts/form.multiline.tpl' data=$elements['ftr_composition']}
            {include 'sys-template-parts/form.checkbox.tpl' data=$elements['ftr_from_two']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_replaces']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_year_from']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_year_to']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['ftr_text']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['ftr_offer']}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
    {include file="sys-template-parts/system.info-create-edit.tpl"}
</form>
