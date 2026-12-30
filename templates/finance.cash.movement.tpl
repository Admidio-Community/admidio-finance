<div class="d-flex justify-content-between gap-3">
    <span class="fw-semibold text-break">{$movement.name|escape}</span>
    <span class="text-nowrap fw-semibold{if !$movement.isNegative} text-success-emphasis{/if}">{$movement.amount|escape}</span>
</div>
<div class="small text-body-secondary text-break">{$movement.date|escape} · {$movement.account|escape}{if $movement.purpose !== ''} · {$movement.purpose|escape}{/if}</div>
