<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_audit_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_audit_title">{$l10n->get('PLG_FINANCE_AUDIT')} {if $audit.isChecked}<span class="badge ms-0 fw-normal text-bg-success">{$l10n->get('PLG_FINANCE_AUDIT_CHECKED')}</span>{/if}{if $audit.question !== ''} <span class="badge ms-0 fw-normal text-bg-warning">{$audit.question|escape}</span>{/if}</h2>
        {if $audit.events}
            <ul class="list-unstyled">
                {foreach $audit.events as $event}
                    <li class="border-top py-2 text-break"><span class="fw-semibold">{$event.name|escape}</span> <span class="small text-body-secondary">{$event.by|escape}</span>{if $event.text !== ''}<span class="d-block" style="white-space: pre-line">{$event.text|escape}</span>{/if}</li>
                {/foreach}
            </ul>
        {/if}
        {if $audit.canCheck || $audit.canAnswer}
            <form action="{$audit.urlSave}" method="post">
                <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    {if $audit.canCheck}
                        {if $audit.isChecked}<button class="btn btn-secondary" type="submit" name="action" value="uncheck">{$l10n->get('PLG_FINANCE_AUDIT_UNCHECK')}</button>
                        {else}<button class="btn btn-primary" type="submit" name="action" value="check"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_AUDIT_CHECK')}</button>{/if}
                    {/if}
                    {if $audit.canSettle}<button class="btn btn-secondary" type="submit" name="action" value="settle">{$l10n->get('PLG_FINANCE_AUDIT_SETTLE')}</button>{/if}
                </div>
                <label class="form-label" for="adm_finance_audit_text">{$l10n->get('PLG_FINANCE_AUDIT_TEXT')}</label>
                <textarea class="form-control mb-2" id="adm_finance_audit_text" name="text" rows="2" maxlength="1000"></textarea>
                <div class="d-flex flex-wrap gap-2">
                    {if $audit.canCheck}<button class="btn btn-secondary" type="submit" name="action" value="ask"><i class="bi bi-question-circle" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_AUDIT_ASK')}</button>{/if}
                    {if $audit.canAnswer}<button class="btn btn-secondary" type="submit" name="action" value="answer"><i class="bi bi-reply" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_AUDIT_REPLY')}</button>{/if}
                </div>
            </form>
        {/if}
        {if $audit.urlList !== ''}<p class="mt-3 mb-0"><a href="{$audit.urlList}">{$l10n->get('PLG_FINANCE_AUDIT_LIST')}</a></p>{/if}
    </div>
</section>
