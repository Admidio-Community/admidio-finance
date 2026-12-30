{if $isFinished}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_WIZARD_DONE')}</div>
    </div>
{elseif !$isActive}
    <p>{$l10n->get('PLG_FINANCE_MIGRATION_NOT_FOUND')}</p>
{else}
    <p>{$l10n->get('PLG_FINANCE_WIZARD_DESC')}</p>
    <div class="mb-4">
        <div class="d-flex justify-content-between small mb-1" id="adm_finance_migration_progress"><span>{$l10n->get('PLG_FINANCE_WIZARD_PROGRESS', array($done, count($steps)))}</span></div>
        <div class="progress" role="progressbar" aria-labelledby="adm_finance_migration_progress" aria-valuenow="{$done}" aria-valuemin="0" aria-valuemax="{count($steps)}">
            <div class="progress-bar" style="width: {$percent}%"></div>
        </div>
    </div>
    <ol class="list-unstyled mb-4">
        {foreach $steps as $step}
            <li class="card admidio-card mb-3{if $step.isCurrent} border-primary{/if}" style="min-height: 0" id="adm_finance_step_{$step.id}"{if $step.isCurrent} aria-current="step"{/if}>
                <div class="card-body">
                    <h2 class="card-title h5 d-flex align-items-center gap-2 mb-1">
                        {if $step.isDone}
                            <i class="bi bi-check-circle-fill text-success flex-shrink-0" aria-hidden="true"></i>
                        {elseif $step.isCurrent}
                            <i class="bi bi-arrow-right-circle-fill text-primary flex-shrink-0" aria-hidden="true"></i>
                        {else}
                            <i class="bi bi-circle text-body-secondary flex-shrink-0" aria-hidden="true"></i>
                        {/if}
                        <span>{$step@iteration}. {$step.title|escape}</span>
                        {if $step.isDone}<span class="visually-hidden">({$l10n->get('PLG_FINANCE_WIZARD_STEP_DONE')})</span>{/if}
                    </h2>
                    {if !$step.isDone}<p class="{if $step.isCurrent}mb-3{else}small text-body-secondary mb-0{/if}">{$step.text|escape}</p>{/if}
                    {foreach $step.notes as $note}
                        <div class="alert alert-{if $note.isWarning}warning{else}success{/if} d-flex gap-2" role="note">
                            <i class="bi {if $note.isWarning}bi-exclamation-triangle-fill{else}bi-check-circle-fill{/if} flex-shrink-0" aria-hidden="true"></i>
                            <div class="text-break">{$note.text|escape}</div>
                        </div>
                    {/foreach}
                    {if count($step.rows) > 0}
                        <ul class="list-unstyled">
                            {foreach $step.rows as $row}
                                <li class="border-top py-2">
                                    <div class="fw-semibold">{$row.label|escape}</div>
                                    {if $row.state === 'same'}
                                        <div class="text-break"><i class="bi bi-check-lg text-success" aria-hidden="true"></i> {$row.old|escape}</div>
                                    {else}
                                        <div class="text-break small text-body-secondary">{$l10n->get('PLG_FINANCE_WIZARD_BEFORE')}: {$row.old|escape}</div>
                                        <div class="text-break"><i class="bi {if $row.state === 'unclear'}bi-exclamation-triangle-fill{else}bi-arrow-right{/if}" aria-hidden="true"></i> {$row.new|escape}</div>
                                    {/if}
                                </li>
                            {/foreach}
                        </ul>
                    {/if}
                    {if $step.canApply}
                        <form action="{$urlApply}" method="post" class="mb-3">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_WIZARD_APPLY')}</button>
                        </form>
                    {/if}
                    {if count($step.links) > 0}
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            {foreach $step.links as $link}
                                <a class="btn btn-{if $link.isPrimary}primary{else}secondary{/if}" href="{$link.url}"><i class="bi {$link.icon}" aria-hidden="true"></i> {$link.text|escape}</a>
                            {/foreach}
                        </div>
                    {/if}
                    {if count($step.confirmations) > 0 && !$step.canApply}
                        <form action="{$urlConfirm}" method="post" class="border-top pt-3">
                            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                            <input type="hidden" name="step" value="{$step.id}">
                            {foreach $step.confirmations as $confirmation}
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="confirm[]" value="{$confirmation@index}" id="adm_finance_confirm_{$confirmation@index}" required>
                                    <label class="form-check-label fw-normal" for="adm_finance_confirm_{$confirmation@index}">{$confirmation|escape}</label>
                                </div>
                            {/foreach}
                            <button class="btn btn-primary mt-2" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_WIZARD_CONFIRM')}</button>
                        </form>
                    {/if}
                </div>
            </li>
        {/foreach}
    </ol>
{/if}
