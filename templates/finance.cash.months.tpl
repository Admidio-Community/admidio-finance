<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_close_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_close_title">{$l10n->get('PLG_FINANCE_CLOSE_MONTH')}</h2>
        <p>{$l10n->get('PLG_FINANCE_CLOSE_DESC')}</p>
        <p class="fw-semibold">{if $closed === ''}{$l10n->get('PLG_FINANCE_CLOSE_NONE')}{else}{$l10n->get('PLG_FINANCE_CLOSE_UNTIL', array($closed))}{/if}</p>
        {if count($months) > 0}
            <form class="d-flex flex-wrap align-items-end gap-2" action="{$urlClose}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <div>
                    <label class="form-label" for="adm_finance_month">{$l10n->get('PLG_FINANCE_CLOSE_LAST')}</label>
                    <select class="form-select" id="adm_finance_month" name="month">
                        {foreach $months as $name}<option value="{$name@key}">{$name|escape}</option>{/foreach}
                    </select>
                </div>
                <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#adm_finance_close" aria-expanded="false" aria-controls="adm_finance_close"><i class="bi bi-lock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CLOSE_BUTTON')}</button>
                <div class="collapse w-100" id="adm_finance_close">
                    <p class="my-2">{$l10n->get('PLG_FINANCE_CLOSE_CONFIRM')}</p>
                    <button class="btn btn-danger" type="submit">{$l10n->get('PLG_FINANCE_CLOSE_NOW')}</button>
                </div>
            </form>
        {/if}
        {if $closed !== ''}
            {if !$isAdministrator}
                <p class="text-body-secondary mt-3 mb-0">{$l10n->get('PLG_FINANCE_REOPEN_ADMIN')}</p>
            {else}
                <details class="mt-3">
                    <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_REOPEN')}</summary>
                    <p>{$l10n->get('PLG_FINANCE_REOPEN_DESC')}</p>
                    {if $lock !== ''}<p class="text-break"><i class="bi bi-lock" aria-hidden="true"></i> {$lock|escape}</p>{/if}
                    {if count($closedMonths) > 0}
                        <form action="{$urlReopen}" method="post">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <label class="form-label" for="adm_finance_reopen_month">{$l10n->get('PLG_FINANCE_REOPEN_FROM')}</label>
                            <select class="form-select mb-3" id="adm_finance_reopen_month" name="month">
                                {foreach $closedMonths as $name}<option value="{$name@key}">{$name|escape}</option>{/foreach}
                            </select>
                            <label class="form-label" for="adm_finance_reopen_reason">{$l10n->get('PLG_FINANCE_REOPEN_REASON')}</label>
                            <textarea class="form-control mb-3" id="adm_finance_reopen_reason" name="reason" rows="2" maxlength="{$reasonLength}" required></textarea>
                            <button class="btn btn-danger" type="submit"><i class="bi bi-unlock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REOPEN')}</button>
                        </form>
                    {/if}
                </details>
            {/if}
        {/if}
        {if count($reopenings) > 0}
            <details class="mt-2">
                <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_REOPEN_HISTORY')}</summary>
                {foreach $reopenings as $event}
                    <p class="border-top py-2 mb-0 text-break">{$event.text|escape}<br><span class="text-body-secondary">{$event.reason|escape}</span></p>
                {/foreach}
            </details>
        {/if}
    </div>
</section>
{include 'finance.years.tpl'}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_check_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_check_title">{$l10n->get('PLG_FINANCE_CHECK', array($yearName))}</h2>
        <p>{$l10n->get('PLG_FINANCE_CHECK_DESC')}</p>
        {foreach $problems as $problem}
            <div class="alert alert-danger d-flex gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$problem|escape}</div></div>
        {foreachelse}
            <p class="mb-1"><i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CHECK_OK', array($count))}</p>
        {/foreach}
        {if $hash !== ''}<p class="small text-body-secondary text-break mb-0">{$l10n->get('PLG_FINANCE_CHECK_HASH')}: <code>{$hash|escape}</code></p>{/if}
    </div>
</section>
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_year_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_year_title">{$l10n->get('PLG_FINANCE_CASH_YEAR_CLOSING', array($yearName))}</h2>
        {if $closing}
            <p><i class="bi bi-lock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_YEAR_CLOSED_BY', array($closing.user, $closing.time))|escape}<br>{if $closing.auditors !== ''}{$l10n->get('PLG_FINANCE_AUDIT_AUDITORS')}: {$closing.auditors|escape}{else}{$l10n->get('PLG_FINANCE_CASH_YEAR_WITHOUT_AUDIT')}{/if}</p>
            {include 'finance.cash.balances.tpl'}
        {else}
            <p>{$l10n->get('PLG_FINANCE_CASH_YEAR_DESC')}</p>
            {if !$isYearReady}
                <p class="fw-semibold mb-0">{$l10n->get('PLG_FINANCE_AUDIT_NOT_CLOSED')}</p>
            {else}
                {include 'finance.cash.balances.tpl'}
                {foreach $transits as $rest}
                    <div class="alert alert-warning d-flex gap-2" role="note"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_CASH_YEAR_TRANSIT', array($rest@key, $rest))|escape}</div></div>
                {/foreach}
                {if count($problems) === 0}
                    <form action="{$urlYear}" method="post">
                        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="adm_finance_year_confirm" name="confirm" value="1" required>
                            <label class="form-check-label" for="adm_finance_year_confirm">{if $isAudited}{$l10n->get('PLG_FINANCE_CASH_YEAR_CONFIRM')}{else}{$l10n->get('PLG_FINANCE_CASH_YEAR_CONFIRM_WITHOUT')}{/if}</label>
                        </div>
                        <button class="btn btn-danger" type="submit"><i class="bi bi-lock" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_CASH_YEAR_CLOSE')}</button>
                    </form>
                {/if}
            {/if}
        {/if}
    </div>
</section>
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_package_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_package_title">{$l10n->get('PLG_FINANCE_PACKAGE', array($yearName))}</h2>
        <p>{$l10n->get('PLG_FINANCE_PACKAGE_DESC')}</p>
        <form action="{$urlPackage}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <label class="form-label" for="adm_finance_package_password">{$l10n->get('PLG_FINANCE_PACKAGE_PASSWORD', array($passwordLength))}</label>
            <input class="form-control mb-2" type="text" id="adm_finance_package_password" name="password" minlength="{$passwordLength}" required autocomplete="off" autocapitalize="off" spellcheck="false">
            <button class="btn btn-primary" type="submit"><i class="bi bi-file-earmark-zip" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_PACKAGE_CREATE')}</button>
        </form>
    </div>
</section>
<p><a class="btn btn-secondary" href="{$urlHandover}"><i class="bi bi-person-lines-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_HANDOVER')}</a></p>
