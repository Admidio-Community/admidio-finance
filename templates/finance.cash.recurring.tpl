{if $due > 0}
    <form class="mb-4" action="{$urlRun}" method="post">
        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
        <button class="btn btn-primary" type="submit"><i class="bi bi-file-earmark-plus" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_RECURRING_RUN', array($due))}</button>
    </form>
{/if}
{include 'finance.cash.groups.tpl'}
