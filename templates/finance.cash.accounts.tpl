<p>{$l10n->get('PLG_FINANCE_CASH_ACCOUNTS_DESC')}</p>
<a class="btn btn-primary mb-4" href="{$urlAdd}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_ACCOUNT_ADD')}</a>
{if count($accounts) === 0}
    <p>{$l10n->get('PLG_FINANCE_CASH_ACCOUNT_NONE')}</p>
{/if}
<div class="row g-3">
    {foreach $accounts as $account}
        <div class="col-12 col-lg-6" id="{$account.id}">
            <section class="card admidio-card h-100 my-0" style="min-height: 0" aria-labelledby="{$account.id}_title">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <h2 class="card-title h5 text-break" id="{$account.id}_title"><i class="bi {$account.icon}" aria-hidden="true"></i> {$account.name|escape}</h2>
                        <div class="text-nowrap">{include 'sys-template-parts/list.functions.tpl' data=$account}</div>
                    </div>
                    <p class="text-body-secondary">{$account.kind|escape}{if $account.isDefault} · {$l10n->get('PLG_FINANCE_CASH_DEFAULT_SHORT')}{/if}{if $account.isHidden} · {$l10n->get('PLG_FINANCE_CASH_HIDDEN')}{/if}</p>
                    <dl class="mb-0">
                        {foreach $account.details as $detail}
                            <dt class="small text-body-secondary fw-normal">{$l10n->get($detail@key)}</dt>
                            <dd class="text-break">{$detail|escape}</dd>
                        {/foreach}
                    </dl>
                </div>
            </section>
        </div>
    {/foreach}
</div>
