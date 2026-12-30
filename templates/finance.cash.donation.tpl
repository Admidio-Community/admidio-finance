{if !$printView}
    <div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-primary" href="{$urlPrint}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_HANDOVER_PRINT')}</a></div>
    <p class="text-body-secondary">{$l10n->get('PLG_FINANCE_DONATION_SIGN')}</p>
    {if $certificate->reason !== ''}<div class="alert alert-warning d-flex gap-2" role="note"><i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i><div>{$l10n->get('PLG_FINANCE_DONATION_REVOKED_BY', array($certificate->revokedBy))|escape}: {$certificate->reason|escape}</div></div>{/if}
{/if}
{* Words and order are prescribed by the letter of the ministry of finance from 7 November 2013, appendix 3 and 14. They must not
   be changed or translated, and the page must fit on one sheet A4. *}
<div class="text-start{if !$printView} border rounded p-3 mb-4{/if}" lang="de" style="font-size: .8rem; line-height: 1.35">
    {if $certificate->reason !== ''}<p class="fs-4 fw-bold">UNGÜLTIG</p>{/if}
    <div class="d-flex justify-content-between gap-3 mb-2"><div>{foreach $issuer as $line}<span class="d-block text-break{if $line@first} fw-semibold{/if}">{$line|escape}</span>{/foreach}</div><span class="text-nowrap">Nr. {$number|escape}</span></div>
    <h2 class="h5 mb-1">{if $isCollective}Sammelbestätigung über Geldzuwendungen/Mitgliedsbeiträge{else}Bestätigung über Geldzuwendungen/Mitgliedsbeitrag{/if}</h2>
    <p class="mb-2">im Sinne des § 10b des Einkommensteuergesetzes an eine der in § 5 Abs. 1 Nr. 9 des Körperschaftsteuergesetzes bezeichneten Körperschaften, Personenvereinigungen oder Vermögensmassen</p>
    <p class="mb-2">Name und Anschrift des Zuwendenden:<span class="d-block fw-semibold text-break">{$certificate->name|escape}</span>{foreach $address as $line}<span class="d-block text-break">{$line|escape}</span>{/foreach}</p>
    <div class="row g-2 mb-2">
        <div class="col-3">{if $isCollective}Gesamtbetrag{else}Betrag{/if} der Zuwendung - in Ziffern -<span class="d-block fw-semibold">{$amount|escape}</span></div>
        <div class="col-6">- in Buchstaben -<span class="d-block fw-semibold">{$words|escape}</span></div>
        <div class="col-3">{if $isCollective}Zeitraum der Sammelbestätigung:<span class="d-block fw-semibold">{$begin} - {$end}</span>{else}Tag der Zuwendung:<span class="d-block fw-semibold">{$begin}</span>{/if}</div>
    </div>
    {if !$isCollective}<p class="mb-2">Es handelt sich um den Verzicht auf Erstattung von Aufwendungen &nbsp; Ja {if $gifts[0].waiver}☒{else}☐{/if} &nbsp; Nein {if $gifts[0].waiver}☐{else}☒{/if}</p>{/if}
    {if $isExemption}
        <p class="mb-2">☒ Wir sind wegen Förderung {$certificate->notice->purposes|escape} nach dem Freistellungsbescheid bzw. nach der Anlage zum Körperschaftsteuerbescheid des Finanzamtes {$certificate->notice->office|escape}, StNr. {$certificate->notice->taxNumber|escape}, vom {$noticeDate} für den letzten Veranlagungszeitraum {$certificate->notice->period|escape} nach § 5 Abs. 1 Nr. 9 des Körperschaftsteuergesetzes von der Körperschaftsteuer und nach § 3 Nr. 6 des Gewerbesteuergesetzes von der Gewerbesteuer befreit.</p>
    {else}
        <p class="mb-2">☒ Die Einhaltung der satzungsmäßigen Voraussetzungen nach den §§ 51, 59, 60 und 61 AO wurde vom Finanzamt {$certificate->notice->office|escape}, StNr. {$certificate->notice->taxNumber|escape} mit Bescheid vom {$noticeDate} nach § 60a AO gesondert festgestellt. Wir fördern nach unserer Satzung {$certificate->notice->purposes|escape}.</p>
    {/if}
    <p class="mb-2">Es wird bestätigt, dass die Zuwendung nur zur Förderung {$certificate->notice->purposes|escape} verwendet wird.</p>
    {if !$certificate->notice->hasDeductibleFees}<p class="mb-2">☒ Es wird bestätigt, dass es sich nicht um einen Mitgliedsbeitrag handelt, dessen Abzug nach § 10b Abs. 1 des Einkommensteuergesetzes ausgeschlossen ist.</p>{/if}
    {if $isCollective}
        <p class="mb-2">Es wird bestätigt, dass über die in der Gesamtsumme enthaltenen Zuwendungen keine weiteren Bestätigungen, weder formelle Zuwendungsbestätigungen noch Beitragsquittungen oder Ähnliches ausgestellt wurden und werden.</p>
        <p class="mb-2">Ob es sich um den Verzicht auf Erstattung von Aufwendungen handelt, ist der Anlage zur Sammelbestätigung zu entnehmen.</p>
    {/if}
    <p class="mt-3 mb-0">{$certificate->notice->place|escape}, {$issued}</p>
    <p class="border-top pt-1 mt-4">(Ort, Datum und Unterschrift des Zuwendungsempfängers)</p>
    <p class="mb-1 fw-semibold">Hinweis:</p>
    <p class="mb-1">Wer vorsätzlich oder grob fahrlässig eine unrichtige Zuwendungsbestätigung erstellt oder veranlasst, dass Zuwendungen nicht zu den in der Zuwendungsbestätigung angegebenen steuerbegünstigten Zwecken verwendet werden, haftet für die entgangene Steuer (§ 10b Abs. 4 EStG, § 9 Abs. 3 KStG, § 9 Nr. 5 GewStG).</p>
    <p class="mb-0">Diese Bestätigung wird nicht als Nachweis für die steuerliche Berücksichtigung der Zuwendung anerkannt, wenn das Datum des Freistellungsbescheides länger als 5 Jahre bzw. das Datum der Feststellung der Einhaltung der satzungsmäßigen Voraussetzungen nach § 60a Abs. 1 AO länger als 3 Jahre seit Ausstellung des Bescheides zurückliegt (§ 63 Abs. 5 AO).</p>
    {if $isCollective}
        <div style="break-before: page">
            <h2 class="h5">Anlage zur Sammelbestätigung Nr. {$number|escape}</h2>
            <p>{$certificate->name|escape}</p>
            <div class="table-responsive">
                <table class="table table-sm w-100">
                    <thead><tr><th scope="col">Datum der Zuwendung</th><th scope="col">Art der Zuwendung (Geldzuwendung/Mitgliedsbeitrag)</th><th scope="col">Verzicht auf die Erstattung von Aufwendungen (ja/nein)</th><th class="text-end" scope="col">Betrag</th></tr></thead>
                    <tbody>{foreach $gifts as $gift}<tr><td>{$gift.date}</td><td>Geldzuwendung</td><td>{if $gift.waiver}ja{else}nein{/if}</td><td class="text-end text-nowrap">{$gift.amount|escape}</td></tr>{/foreach}</tbody>
                    <tfoot><tr class="fw-semibold"><th colspan="3" scope="row">Gesamtsumme</th><td class="text-end text-nowrap">{$amount|escape}</td></tr></tfoot>
                </table>
            </div>
        </div>
    {/if}
</div>
{if !$printView && $certificate->reason === ''}
    <details class="mb-4">
        <summary class="focus-ring rounded py-2">{$l10n->get('PLG_FINANCE_DONATION_REVOKE')}</summary>
        <form action="{$urlRevoke}" method="post">
            <input type="hidden" name="adm_csrf_token" value="{$csrfToken}">
            <p>{$l10n->get('PLG_FINANCE_DONATION_REVOKE_DESC')}</p>
            <label class="form-label" for="adm_finance_donation_reason">{$l10n->get('PLG_FINANCE_BOOKING_REASON')}</label>
            <textarea class="form-control focus-ring mb-3" id="adm_finance_donation_reason" name="reason" rows="2" maxlength="250" required></textarea>
            <button class="btn btn-secondary" type="submit"><i class="bi bi-x-circle" aria-hidden="true"></i> {$l10n->get('PLG_FINANCE_DONATION_REVOKE')}</button>
        </form>
    </details>
{/if}
