{foreach $groups as $group}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="{$group.id}">
        <div class="card-body">
            <h2 class="card-title h5" id="{$group.id}">{$group.name|escape}</h2>
            <p class="text-body-secondary">{$group.description}</p>
            <ul class="list-unstyled">
                {foreach $group.labels as $label}
                    <li class="d-flex justify-content-between align-items-center gap-2 border-top py-2" id="{$label.id}">
                        <span class="text-break">{$label.name|escape}<span class="d-block small text-body-secondary">{$label.kind|escape}{if $label.isHidden} · {$l10n->get('PLG_FINANCE_LABEL_HIDDEN')}{/if}</span></span>
                        <span class="text-nowrap">{include 'sys-template-parts/list.functions.tpl' data=$label}</span>
                    </li>
                {foreachelse}
                    <li class="border-top py-2">{$l10n->get('SYS_NO_ENTRIES')}</li>
                {/foreach}
            </ul>
            <a class="btn btn-primary" href="{$group.urlAdd}"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> {$group.button|escape}</a>
        </div>
    </section>
{/foreach}
