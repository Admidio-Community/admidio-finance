{* the logo is the one from the design settings of Admidio *}
{if $printView && ($logoFile || $letterhead)}
    <div class="d-flex justify-content-between align-items-start gap-4 border-bottom pb-3 mb-4">
        <div>{foreach $letterhead as $line}<div class="text-break{if $line@first} fw-semibold{/if}">{$line|escape}</div>{/foreach}</div>
        {if $logoFile}<img src="{$urlAdmidio}/{$logoFile|escape}" alt="" style="max-height: 6rem; max-width: 45%">{/if}
    </div>
{/if}
