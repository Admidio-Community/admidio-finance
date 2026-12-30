<div class="card admidio-card mb-4" style="min-height: 0">
    <div class="card-body">
        <h2 class="card-title h5 text-break">{$statement.period|escape}</h2>
        <p class="mb-0 text-break">{$statement.account|escape}{if $statement.number !== ''} · {$statement.number|escape}{/if}{if $statement.closing !== ''} · {$l10n->get('PLG_FINANCE_STATEMENT_BANK')}: {$statement.closing|escape}{/if}</p>
        {if !$statement.isComplete}<div class="alert alert-warning mt-3 mb-0" role="note">{$l10n->get('PLG_FINANCE_STATEMENT_INCOMPLETE_DESC')}</div>{/if}
    </div>
</div>
<ul class="list-group mb-4">
    {foreach $movements as $movement}
        <li class="list-group-item">
            {include 'finance.cash.movement.tpl' movement=$movement}
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                {if $movement.urlEntry !== ''}
                    <a class="btn btn-sm btn-secondary" href="{$movement.urlEntry}"><i class="bi bi-journal-text" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MOVEMENT_ENTRY')}</a>
                {elseif $movement.isIgnored}
                    <span>{$l10n->get('PLG_FINANCE_MOVEMENT_IGNORED')}</span>
                {else}
                    <a class="btn btn-sm btn-primary" href="{$movement.urlBook}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MOVEMENT_BOOK')}</a>
                {/if}
                {if $movement.urlEntry !== '' || $movement.isIgnored}
                    <form action="{$movement.urlDecide}" method="post">
                        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                        <button class="btn btn-sm btn-secondary" type="submit" name="action" value="release">{$l10n->get('PLG_FINANCE_MOVEMENT_RELEASE')}</button>
                    </form>
                {/if}
            </div>
        </li>
    {foreachelse}
        <li class="list-group-item">{$l10n->get('PLG_FINANCE_STATEMENT_EMPTY')}</li>
    {/foreach}
</ul>
<button class="btn btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_statement_delete" aria-expanded="false" aria-controls="adm_finance_statement_delete"><i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('SYS_DELETE')}</button>
<form class="collapse" id="adm_finance_statement_delete" action="{$urlDelete}" method="post">
    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
    <div class="pt-3">
        <p>{$l10n->get('PLG_FINANCE_STATEMENT_DELETE_DESC')}</p>
        <button class="btn btn-danger" type="submit">{$l10n->get('SYS_DELETE')}</button>
    </div>
</form>
