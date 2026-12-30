{function name=analysis_sums}
    <dl class="mb-0">
        <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_ANALYSIS_PAYERS')}</dt><dd class="mb-0 text-nowrap">{$sums.payers}</dd></div>
        <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_FEES')}</dt><dd class="mb-0 text-nowrap">{$sums.amount|escape}</dd></div>
        {if $withPayments}
        <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_PAID')}</dt><dd class="mb-0 text-nowrap">{$sums.paid|escape}</dd></div>
        {if $sums.overpaid !== ''}
            <div class="d-flex justify-content-between gap-2 py-1"><dt class="fw-normal">{$l10n->get('PLG_FINANCE_FEES_OVERPAID')}</dt><dd class="mb-0 text-nowrap">{$sums.overpaid|escape}</dd></div>
        {/if}
        <div class="d-flex justify-content-between gap-2 py-1 border-top fw-semibold"><dt>{$l10n->get('PLG_FINANCE_OPEN')}{if $sums.openPayers > 0} ({$l10n->get('PLG_FINANCE_ANALYSIS_OPEN_PAYERS', array($sums.openPayers))}){/if}</dt><dd class="mb-0 text-nowrap">{$sums.open|escape}</dd></div>
        {/if}
    </dl>
{/function}

<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_ANALYSIS_NOTE')}</div>
</div>

{include 'finance.years.tpl'}

{if $isEmpty}
    <section class="card admidio-card mb-4" style="min-height: 0">
        <div class="card-body">
            <p>{$l10n->get('PLG_FINANCE_FEES_NONE')}</p>
            <a class="btn btn-primary" href="{$urlRun}"><i class="bi bi-calculator" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RUN')} {$year}</a>
        </div>
    </section>
{else}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_analysis_total">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_analysis_total">{$l10n->get('PLG_FINANCE_FEES_SUMMARY')}</h2>
            {if $withPayments}
            <p class="mb-1">{$l10n->get('PLG_FINANCE_ANALYSIS_PERCENT', array($percent))}</p>
            <div class="progress mb-3" role="progressbar" aria-label="{$l10n->get('PLG_FINANCE_PAID')}" aria-valuenow="{$percent}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {$percent}%"></div>
            </div>
            {/if}
            {analysis_sums sums=$total}
        </div>
    </section>

    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_analysis_tariffs">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_analysis_tariffs">{$l10n->get('PLG_FINANCE_ANALYSIS_TARIFFS')}</h2>
            <p>{$l10n->get('PLG_FINANCE_ANALYSIS_TARIFFS_DESC')}</p>
            <ul class="list-unstyled mb-3">
                {foreach $tariffs as $tariff}
                    <li class="d-flex justify-content-between gap-2 border-top py-2">
                        <span class="text-break">{$tariff.name|escape}{if $tariff.count !== null}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_ANALYSIS_COUNT')}: {$tariff.count}</span>{/if}</span>
                        <span class="text-nowrap">{$tariff.amount|escape}</span>
                    </li>
                {/foreach}
                {if count($associations) > 0}
                    <li class="d-flex justify-content-between gap-2 border-top py-2 fw-semibold"><span>{$l10n->get('PLG_FINANCE_ANALYSIS_CLUB')}</span><span class="text-nowrap">{$sumClub|escape}</span></li>
                    {foreach $associations as $tariff}
                        <li class="d-flex justify-content-between gap-2 border-top py-2">
                            <span class="text-break">{$tariff.name|escape}{if $tariff.count !== null}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_ANALYSIS_COUNT')}: {$tariff.count}</span>{/if}</span>
                            <span class="text-nowrap">{$tariff.amount|escape}</span>
                        </li>
                    {/foreach}
                    <li class="d-flex justify-content-between gap-2 border-top py-2 fw-semibold"><span>{$l10n->get('PLG_FINANCE_ANALYSIS_ASSOCIATIONS')}</span><span class="text-nowrap">{$sumAssociations|escape}</span></li>
                {/if}
                <li class="d-flex justify-content-between gap-2 border-top py-2 fw-semibold"><span>{$l10n->get('PLG_FINANCE_ANALYSIS_TOTAL')}</span><span class="text-nowrap">{$total.amount|escape}</span></li>
            </ul>
            {include 'finance.export.tpl' exports=$exports}
        </div>
    </section>

    {if count($ways) > 0}
        <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_analysis_ways">
            <div class="card-body">
                <h2 class="card-title h5" id="adm_finance_analysis_ways">{$l10n->get('PLG_FINANCE_ANALYSIS_WAYS')}</h2>
                <p>{$l10n->get('PLG_FINANCE_ANALYSIS_WAYS_DESC')}</p>
                <div class="row g-4">
                    {foreach $ways as $way}
                        <div class="col-12 col-md-6">
                            <h3 class="h6">{$way.title|escape}</h3>
                            {analysis_sums sums=$way.sums}
                        </div>
                    {/foreach}
                </div>
            </div>
        </section>
    {/if}
{/if}
