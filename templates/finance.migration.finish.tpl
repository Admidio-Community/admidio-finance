{include 'finance.wizard.step.tpl'}
<div class="alert alert-danger d-flex gap-2" role="note">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
    <div>{$l10n->get('PLG_FINANCE_WIZARD_DELETE_DESC')} <span class="fw-semibold text-break">{$organization|escape}</span></div>
</div>
<div class="alert alert-info d-flex gap-2" role="note">
    <i class="bi bi-shield-check flex-shrink-0" aria-hidden="true"></i>
    <div>
        {$l10n->get('PLG_FINANCE_WIZARD_DELETE_KEPT')}
        {if $keptRole !== ''}<div class="mt-2 text-break">{$l10n->get('PLG_FINANCE_WIZARD_DELETE_KEPT_ROLE')} {$keptRole|escape}</div>{/if}
    </div>
</div>
{if count($groups) === 0}<p>{$l10n->get('PLG_FINANCE_WIZARD_DELETE_NOTHING')}</p>{/if}
{foreach $groups as $group}
    <section class="card admidio-card mb-3" style="min-height: 0" aria-labelledby="adm_finance_delete_{$group@index}">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_delete_{$group@index}">{$group.title|escape} ({count($group.entries)})</h2>
            <details{if count($group.entries) < 10} open{/if}>
                <summary class="py-2">{$l10n->get('PLG_FINANCE_WIZARD_DELETE_SHOW')}</summary>
                <ul class="mb-0">{foreach $group.entries as $entry}<li class="text-break">{$entry|escape}</li>{/foreach}</ul>
            </details>
        </div>
    </section>
{/foreach}
<form action="{$urlSave}" method="post" class="mb-4">
    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
    <input type="hidden" name="fingerprint" value="{$fingerprint}">
    <div class="form-check my-3">
        <input class="form-check-input" type="checkbox" name="confirm" value="1" id="adm_finance_delete_confirm" required>
        <label class="form-check-label fw-normal" for="adm_finance_delete_confirm">{$l10n->get('PLG_FINANCE_WIZARD_DELETE_CONFIRM')}</label>
    </div>
    <button class="btn btn-danger" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_WIZARD_DELETE')}</button>
</form>
{include 'finance.wizard.nav.tpl'}
