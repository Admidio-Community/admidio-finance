{* Links to download lists, each as Excel and CSV. Parameter: exports The key "note" is optional. *}
<ul class="list-unstyled mb-0">
    {foreach $exports as $export}
        <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top py-2">
            <span class="text-break">{$export.title|escape}{if ($export.note|default:'') !== ''}<span class="d-block small text-body-secondary">{$export.note|escape}</span>{/if}</span>
            <span class="d-flex gap-2">
                <a class="btn btn-secondary" href="{$export.xlsx}" download aria-label="{$export.title|escape}: Excel"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel</a>
                <a class="btn btn-secondary" href="{$export.csv}" download aria-label="{$export.title|escape}: CSV"><i class="bi bi-filetype-csv" aria-hidden="true"></i> CSV</a>
            </span>
        </li>
    {/foreach}
</ul>
