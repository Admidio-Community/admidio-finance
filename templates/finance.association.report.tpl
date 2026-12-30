{if $marked !== null}
    <div class="alert alert-success d-flex gap-2" role="status">
        <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
        <div>{$l10n->get('PLG_FINANCE_REPORT_MARKED', array($marked))}</div>
    </div>
{/if}
<p class="fs-5 text-break">{$association|escape}</p>
<form class="card admidio-card mb-4" style="min-height: 0" method="get" action="{$urlPage}">
    <div class="card-body">
        <input type="hidden" name="mode" value="association_report">
        <input type="hidden" name="uuid" value="{$uuid}">
        <fieldset class="mb-3">
            <legend class="h5">{$l10n->get('PLG_FINANCE_REPORT_KIND')}</legend>
            {foreach $kinds as $key => $title}
                <div class="form-check py-1">
                    <input class="form-check-input" type="radio" name="kind" id="adm_finance_kind_{$key}" value="{$key}"{if $key === $kind} checked{/if}>
                    <label class="form-check-label fw-normal" for="adm_finance_kind_{$key}">{$title}</label>
                </div>
            {/foreach}
        </fieldset>
        <div class="row g-3 align-items-end">
            <div class="col-sm-4">
                <label class="form-label" for="adm_finance_since">{$l10n->get('PLG_FINANCE_REPORT_DATE')}</label>
                <input class="form-control" type="date" name="since" id="adm_finance_since" value="{$since}">
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="adm_finance_level">{$l10n->get('PLG_FINANCE_LEVEL')}</label>
                <select class="form-select" name="level" id="adm_finance_level">
                    <option value="">{$l10n->get('SYS_ALL')}</option>
                    {foreach $levels as $key => $title}<option value="{$key}"{if $key === $level} selected{/if}>{$title|escape}</option>{/foreach}
                </select>
            </div>
            <div class="col-sm-4 d-grid"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REPORT_SHOW')}</button></div>
        </div>
    </div>
</form>
<section class="card admidio-card mb-4" style="min-height: 0" aria-labelledby="adm_finance_report_title">
    <div class="card-body">
        <h2 class="card-title h5" id="adm_finance_report_title">{$kinds[$kind]}</h2>
        {if $missingEnds !== ''}
            <div class="alert alert-warning d-flex gap-2" role="status">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
                <div class="text-break">{$l10n->get('PLG_FINANCE_REPORT_LEFT_MISSING', array($missingEnds|escape))} <a class="alert-link" href="{$urlMembers}">{$l10n->get('PLG_FINANCE_MEMBERS')}</a></div>
            </div>
        {/if}
        {if count($rows) === 0}
            <p class="mb-0">{$l10n->get('PLG_FINANCE_NEW_NOBODY')}</p>
        {else}
            {include 'finance.export.tpl' exports=$exports}
            {if $openPeople !== ''}
                <form class="border-top py-3" method="post" action="{$urlMark}">
                    <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
                    <input type="hidden" name="people" value="{$openPeople}">
                    <p>{$l10n->get('PLG_FINANCE_REPORT_MARK_DESC')}</p>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-send-check" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_REPORT_MARK')}</button>
                </form>
            {/if}
            <ul class="list-unstyled mb-0">
                {foreach $rows as $row}
                    <li class="border-top py-2 text-break">
                        {if $row.type !== ''}<span class="badge border text-body ms-0">{$row.type}</span>{/if}
                        <span class="fw-semibold">{$row.name|escape}</span> · {$row.level|escape}
                        {if $row.changes !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_REPORT_CHANGED')}: {$row.changes|escape}</span>{/if}
                        {if $row.number !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_MEMBER_NUMBER', array($label|escape))}: {$row.number|escape}</span>{/if}
                        {if $row.main !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_MEMBER_MAIN')}: {$row.main|escape}</span>{/if}
                        {if $row.end !== ''}<span class="d-block small">{$l10n->get('PLG_FINANCE_REPORT_LEFT_DAY')}: {$row.end}</span>{/if}
                        {if $row.reported !== ''}<span class="d-block small text-body-secondary">{$l10n->get('PLG_FINANCE_REPORT_REPORTED', array($row.reported))}</span>{/if}
                        {if count($row.issues) > 0}
                            <span class="d-flex flex-wrap gap-1 mt-1">{foreach $row.issues as $issue}<span class="badge text-bg-warning fw-normal text-wrap text-start ms-0">{$issue|escape}</span>{/foreach}</span>
                        {/if}
                    </li>
                {/foreach}
            </ul>
        {/if}
    </div>
</section>
