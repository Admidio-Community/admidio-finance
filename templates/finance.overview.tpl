{if $urlModules !== ''}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-toggles flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_MODULES_HINT')} <a class="alert-link" href="{$urlModules}">{$l10n->get('PLG_FINANCE_MODULES')}</a></div>
    </div>
{/if}
{if $urlMigration !== ''}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-arrow-left-right flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_WIZARD_HINT')} <a class="alert-link" href="{$urlMigration}">{$l10n->get('PLG_FINANCE_WIZARD_CONTINUE')}</a></div>
    </div>
{/if}
<div class="d-flex justify-content-end mb-2">
    <a class="btn btn-secondary px-3 py-2" id="adm_finance_settings" href="{$urlSettings}" title="{$l10n->get('SYS_SETTINGS')}" aria-label="{$l10n->get('SYS_SETTINGS')}"><i class="bi bi-gear-fill me-0" aria-hidden="true"></i></a>
</div>
<div class="row row-cols-1 row-cols-lg-2 g-3 mb-4">
    {if $withFees}
        <div class="col">
            <section class="card admidio-card h-100 my-0" aria-labelledby="adm_finance_overview_fees">
                <div class="card-body">
                    <h2 class="card-title h5" id="adm_finance_overview_fees">{$l10n->get('PLG_FINANCE_FEES')} {$year}</h2>
                    {if !$hasTariffs}
                        <p>{$l10n->get('PLG_FINANCE_NO_TARIFFS')}</p>
                        <a class="btn btn-primary" href="{$urlTariff}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_TARIFF_ADD')}</a>
                    {elseif $payers === 0}
                        <p>{$l10n->get('PLG_FINANCE_OVERVIEW_NO_FEES')}</p>
                        <a class="btn btn-primary" href="{$urlPreview}"><i class="bi bi-calculator" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PREVIEW')}</a>
                    {else}
                        {foreach $fees as $amount}<div class="d-flex justify-content-between gap-3 border-top py-1"><span>{$l10n->get($amount@key)}</span><span class="text-nowrap">{$amount|escape}</span></div>{/foreach}
                        <a class="btn btn-secondary mt-3" href="{$urlFees}"><i class="bi bi-cash-stack" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FEES')}</a>
                    {/if}
                </div>
            </section>
        </div>
    {/if}
    {if $balances !== null}
        <div class="col">
            <section class="card admidio-card h-100 my-0" aria-labelledby="adm_finance_overview_cash">
                <div class="card-body">
                    <h2 class="card-title h5" id="adm_finance_overview_cash">{$l10n->get('PLG_FINANCE_CASH_BOOK')}</h2>
                    {foreach $balances as $balance}
                        <div class="d-flex justify-content-between gap-3 border-top py-1"><span class="text-break">{$balance.name|escape}</span><span class="text-nowrap">{$balance.amount|escape}</span></div>
                    {foreachelse}
                        <p>{$l10n->get('PLG_FINANCE_OVERVIEW_NO_ACCOUNTS')}</p>
                    {/foreach}
                    {if $balances}<a class="btn btn-secondary mt-3" href="{$urlEntries}"><i class="bi bi-journal-text" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKINGS')}</a>{else}<a class="btn btn-primary" href="{$urlAccounts}"><i class="bi bi-wallet2" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</a>{/if}
                </div>
            </section>
        </div>
    {/if}
</div>
{if $tasks}
    <section aria-labelledby="adm_finance_overview_tasks">
        <h2 class="h5" id="adm_finance_overview_tasks">{$l10n->get('PLG_FINANCE_OVERVIEW_TASKS')}</h2>
        <div class="list-group mb-4">
            {foreach $tasks as $task}<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3" href="{$task.url}"><span class="text-break">{$task.text|escape}</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>{/foreach}
        </div>
    </section>
{/if}
