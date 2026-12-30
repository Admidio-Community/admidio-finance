{if $canDeputize || $deputies}
    <section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_deputy_title">
        <div class="card-body">
            <h2 class="card-title h5" id="adm_finance_deputy_title">{$l10n->get('PLG_FINANCE_DEPUTY')}</h2>
            {foreach $deputies as $deputy}
                <form class="border-top py-2" action="{$urlDeputy}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <input type="hidden" name="user" value="{$deputy@key}">
                    <p class="mb-2 text-break"><span class="fw-semibold">{$l10n->get('PLG_FINANCE_DEPUTY_UNTIL', array($deputy.user, $deputy.until))|escape}</span><br>{$deputy.reason|escape}</p>
                    <div class="d-flex flex-wrap gap-2">
                        {if $deputy.isOwn && $canDeputize}<button class="btn btn-secondary" type="submit" name="action" value="start">{$l10n->get('PLG_FINANCE_DEPUTY_EXTEND', array($deputyDays))}</button>{/if}
                        <button class="btn btn-secondary" type="submit" name="action" value="end">{$l10n->get('PLG_FINANCE_DEPUTY_END')}</button>
                    </div>
                </form>
            {/foreach}
            {if $canDeputize && !$isDeputyActive}
                <p>{$l10n->get('PLG_FINANCE_DEPUTY_DESC', array($deputyDays))}</p>
                <form action="{$urlDeputy}" method="post">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <label class="form-label" for="adm_finance_deputy_reason">{$l10n->get('PLG_FINANCE_BOOKING_REASON')}</label>
                    <input class="form-control mb-2" type="text" id="adm_finance_deputy_reason" name="reason" maxlength="250" required>
                    <button class="btn btn-primary" type="submit" name="action" value="start"><i class="bi bi-person-check" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DEPUTY_START')}</button>
                </form>
            {/if}
        </div>
    </section>
{/if}
