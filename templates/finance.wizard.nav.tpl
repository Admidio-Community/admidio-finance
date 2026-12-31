{if !empty($wizard)}
    <nav class="d-flex flex-column-reverse flex-sm-row justify-content-sm-between gap-2 border-top pt-3 mt-4 mb-4" aria-label="{$l10n->get('PLG_FINANCE_MIGRATION')}">
        <a class="btn btn-secondary py-2" href="{$wizard.back.url}"><i class="bi bi-chevron-left" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_WIZARD_BACK')} {$wizard.back.text|escape}</a>
        {if $wizard.next}
            <a class="btn btn-{if $wizard.next.isReady}primary{else}secondary{/if} py-2" href="{$wizard.next.url}">{$l10n->get('PLG_FINANCE_WIZARD_NEXT')} {$wizard.next.text|escape} <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        {/if}
    </nav>
{/if}
