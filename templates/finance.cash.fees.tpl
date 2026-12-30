{if $booked > 0}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_CASH_FEES_BOOKED', array($booked))}</div>
    </div>
{/if}
<p>{$l10n->get('PLG_FINANCE_CASH_FEES_DESC')}</p>
{if !$isReady}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_CASH_FEES_NOT_READY')}</div>
    </div>
{/if}
<a class="btn {if $isReady}btn-secondary{else}btn-primary{/if} mb-4" href="{$urlSetup}"><i class="bi bi-sliders" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_FEES_SETUP')}</a>
{foreach $groups as $group}
    <form class="card admidio-card finance-fees mb-4" style="min-height: 0" action="{$urlSave}" method="post">
        <div class="card-body">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <input type="hidden" name="payments" value="{$group.uuids}">
            <div class="d-flex justify-content-between gap-3">
                <h2 class="card-title h5 text-break">{$group.title|escape}</h2>
                <span class="fw-semibold text-nowrap">{$group.sum|escape}</span>
            </div>
            <button class="btn btn-secondary mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_group_{$group@index}" aria-expanded="false" aria-controls="adm_finance_group_{$group@index}"><i class="bi bi-list-check" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PAID_COUNT', array(count($group.rows)))}</button>
            <ul class="list-unstyled collapse" id="adm_finance_group_{$group@index}">
                {foreach $group.rows as $row}
                    <li class="border-top">
                        <label class="d-flex align-items-center gap-3 py-2">
                            <input class="form-check-input flex-shrink-0 mt-0" type="checkbox" value="{$row.uuid}" checked>
                            <span class="flex-grow-1 text-break">{$row.name|escape}<span class="d-block small text-body-secondary">{$row.text|escape}</span></span>
                            <span class="text-nowrap">{$row.amount|escape}</span>
                        </label>
                    </li>
                {/foreach}
            </ul>
            {if $isReady}
                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="adm_finance_account_{$group@index}">{$l10n->get('PLG_FINANCE_CASH_ACCOUNT')}</label>
                        <select class="form-select" id="adm_finance_account_{$group@index}" name="account">
                            {foreach $accounts as $name}<option value="{$name@key}">{$name|escape}</option>{/foreach}
                        </select>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="adm_finance_date_{$group@index}">{$l10n->get('PLG_FINANCE_CASH_FEES_DATE')}</label>
                        <input class="form-control" type="date" id="adm_finance_date_{$group@index}" name="date" value="{$group.date}" max="{$today}" required>
                    </div>
                </div>
            {/if}
            <div class="d-flex flex-wrap gap-2">
                {if $isReady}
                    <button class="btn btn-primary" type="submit" name="action" value="{if count($group.rows) > 1}together{else}single{/if}"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_BOOKING_BOOK')}{if count($group.rows) > 1} ({$l10n->get('PLG_FINANCE_CASH_FEES_AS_SUM')}){/if}</button>
                    {if count($group.rows) > 1}<button class="btn btn-secondary" type="submit" name="action" value="single">{$l10n->get('PLG_FINANCE_CASH_FEES_AS_SINGLE')}</button>{/if}
                {/if}
                <button class="btn btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_skip_{$group@index}" aria-expanded="false" aria-controls="adm_finance_skip_{$group@index}">{$l10n->get('PLG_FINANCE_CASH_FEES_SKIP')}</button>
            </div>
            <div class="collapse" id="adm_finance_skip_{$group@index}">
                <div class="d-flex flex-wrap align-items-center gap-2 pt-3">
                    <span>{$l10n->get('PLG_FINANCE_CASH_FEES_SKIP_CONFIRM')}</span>
                    <button class="btn btn-danger" type="submit" name="action" value="skip">{$l10n->get('PLG_FINANCE_CASH_FEES_SKIP')}</button>
                </div>
            </div>
        </div>
    </form>
{foreachelse}
    <p>{$l10n->get('PLG_FINANCE_CASH_FEES_NONE')}</p>
{/foreach}
