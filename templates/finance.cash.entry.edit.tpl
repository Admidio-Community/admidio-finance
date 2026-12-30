<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    <div class="admidio-form-required-notice"><span>{$l10n->get('SYS_REQUIRED_INPUT')}</span></div>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    {include 'sys-template-parts/form.input.tpl' data=$elements['new_uuid']}
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_BOOKING')}</div>
        <div class="card-body">
            {include 'sys-template-parts/form.select.tpl' data=$elements['account']}
            {include 'sys-template-parts/form.select.tpl' data=$elements['direction']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['amount']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['date']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['partner']}
            {include 'sys-template-parts/form.input.tpl' data=$elements['purpose']}
        </div>
    </div>
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_BOOKING_LINES')}</div>
        <div class="card-body">
            <p id="adm_finance_split_hint" style="display: none;">{$l10n->get('PLG_FINANCE_BOOKING_SPLIT_DESC')}</p>
            {foreach $numbers as $number}
                <div id="adm_finance_line_{$number}"{if $number > 1} class="border-top pt-3" style="display: none;"{/if}>
                    {include 'sys-template-parts/form.input.tpl' data=$elements["line_amount_{$number}"]}
                    {include 'sys-template-parts/form.select.tpl' data=$elements["line_category_{$number}"]}
                    {if $withCenters}{include 'sys-template-parts/form.select.tpl' data=$elements["line_center_{$number}"]}{/if}
                    {include 'sys-template-parts/form.input.tpl' data=$elements["line_text_{$number}"]}
                </div>
            {/foreach}
            <button class="btn btn-secondary" type="button" id="adm_finance_split"><i class="bi bi-plus-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKING_SPLIT')}</button>
        </div>
    </div>
    <div class="card admidio-field-group">
        <div class="card-header">{$l10n->get('PLG_FINANCE_RECEIPTS')}</div>
        <div class="card-body">
            <label class="form-label" for="adm_finance_receipts">{$l10n->get('PLG_FINANCE_RECEIPT_ADD')}</label>
            {include 'finance.cash.upload.tpl'}
            <div class="mt-3">{include 'sys-template-parts/form.input.tpl' data=$elements['no_receipt']}</div>
        </div>
    </div>
    {if $isDraft}{include 'sys-template-parts/form.checkbox.tpl' data=$elements['book']}{/if}

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
