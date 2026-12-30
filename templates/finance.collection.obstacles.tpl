{if count($obstacles) > 0}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>
            {$l10n->get('PLG_FINANCE_COLLECTION_OBSTACLES')}
            <ul class="mb-0">
                {foreach $obstacles as $obstacle}<li>{$obstacle|escape}</li>{/foreach}
            </ul>
            {if $urlPreferences !== ''}<a class="alert-link" href="{$urlPreferences}">{$l10n->get('SYS_SETTINGS')}</a>{else}{$l10n->get('PLG_FINANCE_COLLECTION_ASK_ADMIN')}{/if}
        </div>
    </div>
{/if}
{if $hasMembershipFee}
    <div class="alert alert-warning d-flex gap-2" role="note">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_COLLECTION_DOUBLE')}</div>
    </div>
{/if}
