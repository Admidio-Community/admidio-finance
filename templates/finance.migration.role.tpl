{include 'finance.wizard.step.tpl'}
<p>{$l10n->get('PLG_FINANCE_WIZARD_ROLE_DESC', array($families))}</p>
{if $problem !== ''}
    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$problem|escape}</div>
    </div>
    <a class="btn btn-secondary mb-4" href="{$urlFamilies}"><i class="bi bi-people-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_FAMILIES')}</a>
{else}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_migration_role_title">
        <div class="card-body">
            <h2 class="card-title h5 text-break" id="adm_finance_migration_role_title">{$name|escape} ({count($rows)})</h2>
            <ul class="list-unstyled">
                {foreach $rows as $row}
                    <li class="border-top py-2 d-flex flex-wrap justify-content-between gap-2">
                        <span class="text-break">{$row.name|escape}</span>
                        <span class="text-nowrap text-body-secondary">{$row.begin|escape}{if $row.end !== ''} – {$row.end|escape}{/if}</span>
                    </li>
                {/foreach}
            </ul>
            <form action="{$urlSave}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <input type="hidden" name="key" value="{$key}">
                <input type="hidden" name="fingerprint" value="{$fingerprint}">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_WIZARD_ROLE_CREATE')}</button>
            </form>
        </div>
    </section>
{/if}
{include 'finance.wizard.nav.tpl'}
