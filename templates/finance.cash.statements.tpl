{if $result !== null}
    <div class="alert {if $result.skipped > 0}alert-warning{else}alert-success{/if} d-flex gap-2" role="status">
        <i class="bi {if $result.skipped > 0}bi-exclamation-triangle-fill{else}bi-check-circle-fill{/if} flex-shrink-0" aria-hidden="true"></i>
        <div>
            {$l10n->get('PLG_FINANCE_STATEMENT_RESULT', array($result.new, $result.matched, $result.known))}
            {if $result.before > 0}{$l10n->get('PLG_FINANCE_STATEMENT_BEFORE', array($result.before))}{/if}
            {if $result.skipped > 0}{$l10n->get('PLG_FINANCE_STATEMENT_SKIPPED', array($result.skipped))}{/if}
        </div>
    </div>
{/if}
{if $accounts}
    <form class="card admidio-card mb-4" style="min-height: 0" action="{$urlImport}" method="post" enctype="multipart/form-data">
        <div class="card-body">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <h2 class="card-title h5">{$l10n->get('PLG_FINANCE_STATEMENT_READ')}</h2>
            <p>{$l10n->get('PLG_FINANCE_STATEMENT_READ_DESC')}</p>
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="adm_finance_statement">{$l10n->get('SYS_FILE')}</label>
                    <input class="form-control focus-ring" type="file" id="adm_finance_statement" name="statements[]" accept=".xml,.csv,.zip,.txt" required aria-describedby="adm_finance_statement_help">
                    <div class="form-text" id="adm_finance_statement_help">{$l10n->get('PLG_FINANCE_STATEMENT_FILE_DESC', array($maximumSize))}</div>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="adm_finance_statement_account">{$l10n->get('PLG_FINANCE_CASH_ACCOUNT')}</label>
                    <select class="form-select" id="adm_finance_statement_account" name="account">
                        <option value="">{$l10n->get('PLG_FINANCE_STATEMENT_ACCOUNT_AUTO')}</option>
                        {foreach $accounts as $name}<option value="{$name@key}">{$name|escape}</option>{/foreach}
                    </select>
                </div>
            </div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-upload" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_STATEMENT_READ_NOW')}</button>
        </div>
    </form>
{else}
    <p>{$l10n->get('PLG_FINANCE_STATEMENT_NO_ACCOUNT')}</p>
    <a class="btn btn-primary mb-4" href="{$urlAccounts}"><i class="bi bi-wallet2" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_ACCOUNTS')}</a>
{/if}
{foreach $comparison as $row}
    <div class="card admidio-card mb-4" style="min-height: 0">
        <div class="card-body">
            <h2 class="card-title h5 text-break">{$row.name|escape}</h2>
            <p>{$l10n->get('PLG_FINANCE_STATEMENT_UNTIL', array($row.date))}</p>
            <dl class="row mb-2">
                {if $row.bank !== ''}<dt class="col-7 col-sm-4 fw-normal">{$l10n->get('PLG_FINANCE_STATEMENT_BANK')}</dt><dd class="col-5 col-sm-8 text-end text-sm-start">{$row.bank|escape}</dd>{/if}
                <dt class="col-7 col-sm-4 fw-normal">{$l10n->get('PLG_FINANCE_CASH_BOOK')}</dt><dd class="col-5 col-sm-8 text-end text-sm-start">{$row.book|escape}</dd>
                {if $row.difference !== ''}<dt class="col-7 col-sm-4">{$l10n->get('PLG_FINANCE_STATEMENT_DIFFERENCE')}</dt><dd class="col-5 col-sm-8 text-end text-sm-start fw-semibold">{$row.difference|escape}</dd>{/if}
            </dl>
            {if $row.bank === ''}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_STATEMENT_NO_BALANCE')}</p>
            {elseif $row.difference === ''}
                <p class="mb-0"><i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_STATEMENT_FITS')}</p>
            {else}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_STATEMENT_DIFFERS')}</p>
            {/if}
            {if $row.gaps}
                <div class="alert alert-warning mt-3 mb-0" role="note">{$l10n->get('PLG_FINANCE_STATEMENT_GAPS')} {implode(', ', $row.gaps)|escape}</div>
            {/if}
            {if $row.missing}
                <button class="btn btn-secondary mt-3" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_missing_{$row@index}" aria-expanded="false" aria-controls="adm_finance_missing_{$row@index}">{$l10n->get('PLG_FINANCE_STATEMENT_MISSING', array($row.missingCount))}</button>
                <ul class="list-unstyled collapse mt-2 mb-0" id="adm_finance_missing_{$row@index}">
                    {foreach $row.missing as $entry}
                        <li class="border-top py-2 d-flex justify-content-between gap-3">
                            <span class="text-break"><a href="{$entry.url}">{$entry.title|escape}</a><span class="d-block small text-body-secondary">{$entry.name|escape}</span></span>
                            <span class="text-nowrap">{$entry.amount|escape}</span>
                        </li>
                    {/foreach}
                </ul>
            {/if}
        </div>
    </div>
{/foreach}
{if $statements}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">{$l10n->get('PLG_FINANCE_MOVEMENTS_OPEN', array($openCount))}</h2>
        <a class="btn btn-secondary" href="{$urlRules}"><i class="bi bi-magic" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RULES_CASH')}</a>
    </div>
    {foreach $open as $movement}
        <form class="card admidio-card mb-3" style="min-height: 0" action="{$movement.urlDecide}" method="post">
            <div class="card-body">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                {include 'finance.cash.movement.tpl' movement=$movement}
                {if $movement.candidates}
                    <p class="mt-3 mb-2">{$l10n->get('PLG_FINANCE_MOVEMENT_CANDIDATES')}</p>
                    <div class="d-grid gap-2">
                        {foreach $movement.candidates as $entry}
                            <button class="btn btn-secondary text-start text-break" type="submit" name="entry" value="{$entry.uuid}"><i class="bi bi-link-45deg" aria-hidden="true"></i> {$entry.title|escape} · {$entry.name|escape}</button>
                        {/foreach}
                    </div>
                {/if}
                {if $movement.payments || $movement.fees}
                    <p class="mt-3 mb-2">{$l10n->get('PLG_FINANCE_MATCH_SUGGESTIONS')}</p>
                    <div class="d-grid gap-2">
                        {foreach $movement.payments as $payment}
                            <button class="btn btn-secondary text-start text-break" type="submit" name="payments" value="{$payment.uuids}"><i class="bi bi-check2-square" aria-hidden="true"></i> {$payment.title|escape}</button>
                        {/foreach}
                        {foreach $movement.fees as $fee}
                            <a class="btn btn-secondary text-start text-break" href="{$fee.url}"><i class="bi bi-person-check" aria-hidden="true"></i> {$fee.title|escape}</a>
                        {/foreach}
                    </div>
                {/if}
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a class="btn {if $movement.candidates || $movement.payments || $movement.fees}btn-secondary{else}btn-primary{/if}" href="{$movement.urlBook}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_MOVEMENT_BOOK')}</a>
                    {if $movement.urlFee !== ''}<a class="btn btn-secondary" href="{$movement.urlFee}"><i class="bi bi-cash-stack" aria-hidden="true"></i> {if $movement.isNegative}{$l10n->get('PLG_FINANCE_MATCH_RETURN')}{else}{$l10n->get('PLG_FINANCE_MATCH_FEE')}{/if}</a>{/if}
                    <button class="btn btn-secondary" type="submit" name="action" value="ignore">{$l10n->get('PLG_FINANCE_MOVEMENT_IGNORE')}</button>
                </div>
            </div>
        </form>
    {foreachelse}
        <p>{$l10n->get('PLG_FINANCE_MOVEMENTS_NONE')}</p>
    {/foreach}
    {if $openCount > count($open)}<p>{$l10n->get('PLG_FINANCE_MOVEMENTS_MORE', array(count($open)))}</p>{/if}

    <h2 class="h5 mt-4">{$l10n->get('PLG_FINANCE_STATEMENTS_READ')}</h2>
    <div class="list-group mb-4">
        {foreach $statements as $statement}
            <a class="list-group-item list-group-item-action d-flex justify-content-between gap-3" href="{$statement.url}">
                <span class="text-break">{$statement.period|escape}<span class="d-block small text-body-secondary">{$statement.account|escape}{if $statement.number !== ''} · {$statement.number|escape}{/if}{if !$statement.isComplete} · {$l10n->get('PLG_FINANCE_STATEMENT_INCOMPLETE')}{/if}</span></span>
                <span class="text-nowrap">{$statement.closing|escape}</span>
            </a>
        {/foreach}
    </div>
{/if}
{if $expired > 0}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_clean_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_clean_title">{$l10n->get('PLG_FINANCE_CLEAN')}</h2>
            <p>{$l10n->get('PLG_FINANCE_CLEAN_DESC', array($expired))}</p>
            <button class="btn btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_clean" aria-expanded="false" aria-controls="adm_finance_clean"><i class="bi bi-eraser" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CLEAN_BUTTON')} …</button>
            <form class="collapse" id="adm_finance_clean" action="{$urlClean}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <div class="pt-3">
                    <p>{$l10n->get('PLG_FINANCE_CLEAN_CONFIRM')}</p>
                    <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_CLEAN_BUTTON')}</button>
                </div>
            </form>
        </div>
    </section>
{/if}
