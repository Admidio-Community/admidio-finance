{if $message !== ''}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$message|escape}</div>
    </div>
{/if}
{include 'finance.collection.obstacles.tpl'}

{if !$isLocked}
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_collection_new_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_collection_new_title">{$l10n->get('PLG_FINANCE_COLLECTION_NEW')}</h2>
        {if count($years) === 0}
            <p class="mb-0">{$l10n->get('PLG_FINANCE_COLLECTION_NO_FEES')}</p>
        {else}
            <p>{$l10n->get('PLG_FINANCE_COLLECTION_NEW_DESC')}</p>
            <ul class="list-unstyled mb-0">
                {foreach $years as $year}
                    <li class="border-top py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>{$year.year} · {$l10n->get('PLG_FINANCE_OPEN')}: <span class="fw-semibold text-nowrap">{$year.open|escape}</span></span>
                        <a class="btn btn-{if $year@first}primary{else}secondary{/if}" href="{$year.url}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_COLLECTION_NEW')} {$year.year}</a>
                    </li>
                {/foreach}
            </ul>
        {/if}
    </div>
</section>
{/if}

{foreach $groups as $status => $collections}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_{$status}_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_{$status}_title">{if $status === 'running'}{$l10n->get('PLG_FINANCE_COLLECTIONS_RUNNING')}{else}{$l10n->get('PLG_FINANCE_COLLECTIONS_COMPLETED')}{/if} ({count($collections)})</h2>
            {foreach $collections as $collection}
                <a class="border-top py-3 d-flex justify-content-between align-items-center gap-2 text-body text-decoration-none" href="{$collection.url}">
                    <span>
                        <span class="fw-semibold">{$collection.date|escape}</span>
                        <span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_COLLECTION_COUNT', array($collection.count))} · {$l10n->get('PLG_FINANCE_FEES')} {$collection.year}</span>
                    </span>
                    <span class="d-flex align-items-center gap-2"><span class="fw-semibold text-nowrap">{$collection.total|escape}</span><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                </a>
            {/foreach}
        </div>
    </section>
{/foreach}
