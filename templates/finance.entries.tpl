{if $entered > 0}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_ENTRIES_SAVED', array($entered))}</div>
    </div>
{/if}
{if !$hasField}
    <div class="alert alert-info d-flex gap-2" role="note">
        <i class="bi bi-info-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_ENTRIES_NO_FIELD')} <a class="alert-link" href="{$urlSources}">{$l10n->get('PLG_FINANCE_SOURCES')}</a></div>
    </div>
{else}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_entries_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_entries_title">{$l10n->get('PLG_FINANCE_ENTRIES_MISSING')} ({$total})</h2>
            {if $total === 0}
                <p class="mb-0">{$l10n->get('PLG_FINANCE_ENTRIES_COMPLETE')}</p>
            {else}
                <p>{$l10n->get('PLG_FINANCE_ENTRIES_DESC')}</p>
                {if $total > count($people)}<p>{$l10n->get('PLG_FINANCE_ENTRIES_LIMIT', array(count($people)))}</p>{/if}
                <form action="{$urlSave}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <ul class="list-unstyled">
                        {foreach $people as $person}
                            <li class="border-top py-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="entry[{$person.uuid}]" value="{$person.date}" id="adm_finance_entry_{$person.uuid}"{if $person.later === ''} checked{/if}{if !$canEdit} disabled{/if}>
                                    <label class="form-check-label fw-normal d-flex flex-wrap justify-content-between gap-2" for="adm_finance_entry_{$person.uuid}">
                                        <span class="text-break">{$person.name|escape}</span><span>{$person.dateText|escape}</span>
                                    </label>
                                    {if $person.later !== ''}<div class="small"><i class="bi bi-exclamation-triangle-fill text-warning" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ENTRIES_LATER', array($person.laterText))}</div>{/if}
                                </div>
                            </li>
                        {/foreach}
                    </ul>
                    {if $canEdit}
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_ENTRIES_SAVE')}</button>
                    {/if}
                </form>
            {/if}
        </div>
    </section>
{/if}
