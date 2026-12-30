<div class="list-group mb-4">
    {foreach $entries as $entry}
        <a class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3" id="adm_finance_settings_{$entry.id}" href="{$entry.url}">
            <i class="bi {$entry.icon} fs-4 flex-shrink-0" aria-hidden="true"></i>
            <span class="flex-grow-1"><span class="d-block fw-semibold">{$l10n->get($entry.name)}</span><span class="d-block small text-body-secondary">{$l10n->get($entry.description)}</span></span>
            <i class="bi bi-chevron-right flex-shrink-0" aria-hidden="true"></i>
        </a>
    {/foreach}
</div>
