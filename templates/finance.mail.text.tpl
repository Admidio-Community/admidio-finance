<form class="card admidio-card mb-4" style="min-height: 0" action="{$urlSave}" method="post">
    <div class="card-body">
        <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
        <p>{$l10n->get('PLG_FINANCE_NOTIFY_TEXT_DESC')}</p>
        <div class="mb-3">
            <label class="form-label" for="adm_finance_subject">{$l10n->get('SYS_SUBJECT')}</label>
            <input class="form-control" type="text" id="adm_finance_subject" name="subject" value="{$subject|escape}" maxlength="200" pattern="[^&lt;]*" title="{$l10n->get('PLG_FINANCE_NOTIFY_TEXT_HTML')|escape}" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="adm_finance_text">{$l10n->get('SYS_TEXT')}</label>
            <textarea class="form-control" id="adm_finance_text" name="msg_body" rows="14" maxlength="10000" required aria-describedby="adm_finance_placeholders">{$text|escape}</textarea>
        </div>
        <div id="adm_finance_placeholders">
            {foreach ['PLG_FINANCE_NOTIFY_REQUIRED' => $required, 'PLG_FINANCE_NOTIFY_OPTIONAL' => $optional] as $title => $placeholders}
                <h2 class="h6">{$l10n->get($title)}</h2>
                <dl class="row small">
                    {foreach $placeholders as $name => $description}
                        <dt class="col-sm-5 col-lg-4 fw-normal"><code>{$name}</code></dt>
                        <dd class="col-sm-7 col-lg-8">{$description|escape}</dd>
                    {/foreach}
                </dl>
            {/foreach}
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {$l10n->get('SYS_SAVE')}</button>
            <button class="btn btn-secondary" type="submit" name="standard" value="1" formnovalidate><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_NOTIFY_TEXT_STANDARD')}</button>
        </div>
    </div>
</form>
