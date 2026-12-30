{foreach $checks as $check}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_roles_{$check.id}">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_roles_{$check.id}">{$check.title}{if $check.roles !== ''} ({count($check.people)}){/if}</h2>
            <p>{$check.description}</p>
            {if $check.roles === ''}
                <p class="mb-0 text-body-secondary">{$l10n->get('PLG_FINANCE_ROLES_OFF')}</p>
            {else}
                <p class="small text-body-secondary text-break">{$l10n->get('PLG_FINANCE_ROLES_CHECKED')} {$check.roles|escape}</p>
                {if count($check.people) === 0}
                    <p class="mb-0"><i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ROLES_OK')}</p>
                {else}
                    <ul class="list-unstyled mb-0">
                        {foreach $check.people as $person}
                            <li class="border-top py-1">
                                <a class="d-inline-block py-2 text-break" href="{$person.url}">{$person.name|escape}</a>
                                <div class="small text-body-secondary text-break pb-1">{$person.roles|escape}</div>
                            </li>
                        {/foreach}
                    </ul>
                {/if}
            {/if}
        </div>
    </section>
{/foreach}
{if $urlPreferences !== ''}<a class="btn btn-secondary mb-4" href="{$urlPreferences}"><i class="bi bi-gear-fill" aria-hidden="true"></i> {$l10n->get('SYS_SETTINGS')}</a>{/if}
