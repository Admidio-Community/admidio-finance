{include 'finance.cash.groups.tpl'}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_receipt_numbers">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_receipt_numbers">{$l10n->get('PLG_FINANCE_RECEIPT_NUMBERS')}</h2>
        <p class="text-body-secondary">{$l10n->get('PLG_FINANCE_RECEIPT_NUMBERS_DESC')}</p>
        <p>{if $pattern === ''}{$l10n->get('PLG_FINANCE_RECEIPT_NUMBERS_OFF')}{else}{$l10n->get('PLG_FINANCE_RECEIPT_PATTERN')}: <code>{$pattern|escape}</code> ({$l10n->get('PLG_FINANCE_RECEIPT_NUMBERS_EXAMPLE')} {$example|escape}){/if}</p>
        {if $fixed !== ''}<p>{$fixed|escape}</p>{/if}
        <a class="btn btn-secondary" href="{$urlNumbers}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {$l10n->get('SYS_EDIT')}</a>
    </div>
</section>
