{if count($boxes) > 0}
    <ul class="nav nav-pills gap-2 mb-3">
        {foreach $boxes as $box}<li class="nav-item"><a class="nav-link{if $box.isActive} active{/if}" href="{$box.url}"{if $box.isActive} aria-current="page"{/if}>{$box.name|escape}</a></li>{/foreach}
    </ul>
{/if}
<form {foreach $attributes as $attribute}
        {$attribute@key}="{$attribute}"
    {/foreach}>
    <div class="admidio-form-required-notice"><span>{$l10n->get('SYS_REQUIRED_INPUT')}</span></div>
    {include 'sys-template-parts/form.input.tpl' data=$elements['adm_csrf_token']}
    <div class="card admidio-field-group">
        <div class="card-header text-break">{$title|escape}</div>
        <div class="card-body">
            <p>{$l10n->get('PLG_FINANCE_COUNT_EXPECTED')}: <strong class="text-nowrap">{$expected|escape}</strong></p>
            <button class="btn btn-secondary mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_coins" aria-expanded="false" aria-controls="adm_finance_coins"><i class="bi bi-calculator" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COUNT_COINS')}</button>
            <div class="collapse" id="adm_finance_coins">
                <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 g-2 mb-3">
                    {foreach $coins as $coin}
                        <div class="col">
                            <label class="form-label mb-0" for="adm_finance_coin_{$coin.cents}">{$coin.name|escape}</label>
                            <input class="form-control focus-ring" type="number" inputmode="numeric" min="0" step="1" id="adm_finance_coin_{$coin.cents}" data-cents="{$coin.cents}">
                        </div>
                    {/foreach}
                </div>
            </div>
            {foreach $kinds as $kind}{include "sys-template-parts/form.{$kind}.tpl" data=$elements[$kind@key]}{/foreach}
        </div>
    </div>

    <div class="form-alert" style="display: none;" role="alert">&nbsp;</div>
    {include 'sys-template-parts/form.button.tpl' data=$elements['adm_button_save']}
</form>
{if count($counts) > 0}
    <section class="card admidio-card my-4" style="min-height: 0" aria-labelledby="adm_finance_counts_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_counts_title">{$l10n->get('PLG_FINANCE_COUNTS')}</h2>
            <ul class="list-unstyled mb-0">
                {foreach $counts as $count}
                    <li class="d-flex justify-content-between gap-3 border-top py-2">
                        <span class="text-break">{$count.time|escape} · {$count.user|escape}{if $count.note !== ''}<span class="d-block small text-body-secondary">{$count.note|escape}</span>{/if}</span>
                        <span class="text-end text-nowrap">{$count.counted|escape}{if $count.difference !== ''}<a class="d-block small" href="{$count.url}">{$l10n->get('PLG_FINANCE_COUNT_DIFFERENCE')}: {$count.difference|escape}</a>{/if}</span>
                    </li>
                {/foreach}
            </ul>
        </div>
    </section>
{/if}
