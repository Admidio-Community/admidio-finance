# Übernahmeplan: Mitgliedsbeitrag in Finanzen

Version 0.16, 28.12.2026. Schritt 1 ist in 0.4.4-dev.1 gebaut, Schritt 2 in 0.4.5-dev.1, Schritt 3 in 0.4.6-dev.1, Schritt 4 in 0.4.7-dev.1, Schritt 5 in 0.4.9-dev.1 und 0.4.10-dev.1, Schritt 6 in 0.4.11-dev.1 und 0.4.15-dev.1, von Schritt 7 die Übernahme bezahlter Beiträge in 0.4.16-dev.1. Alles andere ist Plan. Nichts davon ist für den Produktivbetrieb freigegeben.

Neu in 0.2: Entscheidungen (Abschnitt 9), Zusammenspiel mit dem Mitgliedsantrag und Mitgliedsnummern (Abschnitt 10), Stand von Schritt 1. Neu in 0.3: Stand von Schritt 2. Neu in 0.4: Stand von Schritt 3 mit Jahresabschluss und Aufbewahrungsfrist. Neu in 0.5: Stand von Schritt 4. Neu in 0.6: Stand von Schritt 5, Teil 1. Neu in 0.7: Vorabinformation per E-Mail. Neu in 0.8: Stand von Schritt 6, Teil 1. Neu in 0.9: Finanzen vergibt Mitgliedsnummern. Neu in 0.10: Gliederung des Menüs (Abschnitt 11). Neu in 0.11: Zahlungsaufforderungen. Neu in 0.13: Beitragsanalyse. Neu in 0.14: Seite „Neue Mitglieder“ und drei Entscheidungen zur Aufnahme (Abschnitt 10). Neu in 0.15: Aufnahme über den Mitgliedsantrag.

Grundlage: Finanzen 0.4.3-dev.1 (`cb06fd7`) und Mitgliedsbeitrag `v7.0` (`df6876a`, 28.12.2026), nur gelesen. Alle Beispiele sind erfunden.

## 1. Das Wichtigste

- Finanzen bekommt **einen Kern und vier Bereiche**: Zahlungen, Lastschrift, Rechnungen und später das Kassenbuch. Jeder Verein schaltet nur ein, was er braucht.
- Übernommen wird **Baustein für Baustein**. Was der Kern schon kann, wird nicht noch einmal übernommen.
- **Die Familien kommen zuerst.** Ohne verknüpfte Familien lässt sich in einem großen Verein kein Beitrag vergleichen. Dieser Schritt nützt sofort und ändert an Mitgliedsbeitrag nichts.
- Bis zum Umstieg zieht **nur Mitgliedsbeitrag** Geld ein. Finanzen rechnet und vergleicht.
- Erst wenn alles steht, geht das Ergebnis zurück in das Repository von Mitgliedsbeitrag.

**Festgelegt (28.12.2026):** Aufbau in admidio-finance, Übernahme von Code aus Mitgliedsbeitrag, keine doppelten Funktionen und Klassen, Bereiche einzeln nutzbar, Migration bei jedem Schritt mitdenken, spätere Übertragung zu Mitgliedsbeitrag.

**Vorschlag in diesem Plan:** alles Übrige, also Aufteilung, Reihenfolge und Schnittstellen.

## 2. Bausteine und Bereiche

### Der Kern (immer an)

| Baustein in Mitgliedsbeitrag | In Finanzen | Was zu tun ist |
| --- | --- | --- |
| Neuberechnung (`recalculation.php`) | Rechenkern vorhanden | Nicht übernehmen. Es fehlen: Beitrag speichern, Betrag von Hand ändern, Beitragstext. |
| Individualbeiträge | als Tarifart „Betrag × Profilfeld“ vorhanden | Nicht übernehmen. |
| Altersrollen und Neuzuordnung (`remapping.php`) | Altersgrenze am Tarif | Entfällt nach dem Umstieg. |
| Familienrollen und deren Abgleich (`familyroles_update.php`) | Beziehung „Beitragszahler“ und ein Tarif für alle | Entfällt nach dem Umstieg. |
| Rollenübersicht | Tarifliste | Entfällt. |
| Beitragsanalyse | seit 0.4.17-dev.1 vorhanden | Neu geschrieben, aus gespeicherten Beiträgen. |
| Prüfungen (`tests.php`) | teilweise in „Bitte prüfen“ | Pflicht- und Ausschlussrollen übernehmen, der Rest gehört zum jeweiligen Bereich. |

### Die Bereiche (einzeln abschaltbar)

| Bereich | Aus Mitgliedsbeitrag | Neu dazu |
| --- | --- | --- |
| **Zahlungen** | Bezahlt-Datum setzen und löschen, Klasse `PaymentService` aus einem Fork | Teilzahlungen, Rücklastschrift, offene Restbeträge |
| **Lastschrift** | Kontodaten, Mandatsreferenz, Mandatswechsel, Fälligkeit, Vorabinformation, SEPA-Datei (zwei Formate), Prüfung von IBAN und BIC | „Letzter Einzug“ und die Prüfung der 36 Monate |
| **Rechnungen** | Rechnungsliste, E-Mail an Mitglieder, Export als CSV und Excel | – |
| **Kassenbuch** (später) | nichts, das gibt es dort nicht | eigene Entscheidung, siehe Schritt 8 |

**Mitgliedsnummern** gehören zum Kern (Entscheidung 5, Abschnitt 10). Ob „Profildaten kopieren“ gebraucht wird, ist noch offen.

**Nicht übernommen** werden die Einrichtung, die eigene Konfigurationstabelle und die große Einstellungsseite, zusammen rund 5.100 Zeilen. Installation, Update und einfache Einstellungen erledigt Admidio 6.1 für Finanzen schon selbst.

## 3. Reihenfolge

Jeder Schritt endet mit einer lauffähigen Version, eigenen Tests und einer erweiterten Umstiegsseite.

| Schritt | Inhalt | Warum an dieser Stelle | Größe |
| --- | --- | --- | --- |
| **1. Familien und Vergleich** | Familienrollen in Zahler umwandeln, Beiträge alt gegen neu vergleichen | Größte Unsicherheit bei der Migration. Braucht keinen Code aus Mitgliedsbeitrag. | mittel |
| **2. Beiträge speichern** | Beitragslauf, offene Beiträge, Beitragstext, Betrag von Hand ändern | Grundlage für alle Bereiche | groß |
| **3. Zahlungen** | bezahlt, Teilzahlung, Rückbuchung | Funktioniert auch ohne Lastschrift, also für jeden Verein | mittel |
| **4. Konto und Mandat** | Kontodaten, IBAN-Prüfung, Mandatsreferenz, Mandatswechsel | Voraussetzung für den Einzug | mittel |
| **5. Lastschrift** | Fälligkeit, Vorabinformation, SEPA-Datei, Prüfung der 36 Monate | Hier hängt echtes Geld daran, deshalb erst nach 2 bis 4 | groß |
| **6. Rechnungen und Exporte** | Listen, E-Mail, CSV und Excel | Unabhängig, kann auch vorgezogen werden | mittel |
| **7. Probelauf und Umstieg** | ein ganzer Beitragslauf in einer Testkopie, dann der erste Verein | Nachweis vor dem Einsatz | mittel |
| **8. Danach** | Übertragung in das Repository von Mitgliedsbeitrag, Entscheidung zum Kassenbuch | Erst wenn alles steht | offen |

Der Export war schon für Schritt 5 vorgesehen, weil die Kontrolldatei zur SEPA-Datei ihn braucht. Gebaut ist beides jetzt zusammen in Schritt 6, Teil 1.

**So arbeitet Schritt 2 (0.4.5-dev.1)**

- Je Zahler und Jahr gibt es genau einen Beitrag. Der Beitragslauf zeigt zuerst, was sich ändert, und speichert erst nach der Bestätigung. Hat sich bis dahin etwas geändert, speichert er nichts.
- Der Modus „Überschreiben“ aus Mitgliedsbeitrag entfällt. Geänderte Beiträge werden aktualisiert, von Hand geänderte nie.
- Der Modus „Summieren“ wurde nicht übernommen, weil er bei jedem Lauf erneut addiert.
- Unklare Beiträge werden nicht gespeichert. Beiträge, die nicht mehr berechnet werden, bleiben stehen, bis jemand sie löscht.

**So arbeitet Schritt 3 (0.4.6-dev.1)**

- Jede Zahlung ist ein eigener Eintrag mit Datum, Betrag und Notiz. Eine Rückbuchung ist ein eigener negativer Eintrag, die Zahlung bleibt sichtbar.
- Hat ein Beitrag Zahlungen, ändert ihn der Beitragslauf nicht mehr, sondern meldet ihn.
- Ein abgeschlossenes Jahr ist gegen Änderungen an Beiträgen gesperrt. Zahlungen lassen sich weiter erfassen, aber nicht löschen. Jedes Schließen und Öffnen wird festgehalten.
- Die Aufbewahrungsfrist ist eine Einstellung. Sie zählt ab dem Ende des Beitragsjahres oder des Jahres der letzten Zahlung.
- Zahlungen aus Mitgliedsbeitrag übernimmt Schritt 7.

**So arbeitet Schritt 4 (0.4.7-dev.1)**

- Konto und Mandat bleiben in den Profilfeldern von Mitgliedsbeitrag, mit denselben internen Namen. Beide Plugins sehen also dieselben Werte.
- Der Code ist neu geschrieben, aus Mitgliedsbeitrag wurden nur Feldnamen und Bedeutung übernommen.
- In Mitgliedsbeitrag wählt man selbst, ob die Bank gewechselt hat. Finanzen erkennt es bei deutschen Konten an der Bankleitzahl.
- Neue Referenzen bestehen aus einem einstellbaren Anfang und der internen Nummer der Person. Die drei verschiedenen Anfänge und das wählbare Datenfeld aus Mitgliedsbeitrag gibt es nicht. Vorhandene Referenzen bleiben.
- Beim gesammelten Vergeben verschickt Finanzen keine Änderungsmails. Die Änderungshistorie läuft weiter.
- Seit 0.4.8-dev.1 legt eine Einstellung fest, welche Rollen Kontodaten verwalten.
- Prüfung der 36 Monate, Löschen der gemerkten Angaben nach dem Einzug und Anschrift des Kontoinhabers kamen mit Schritt 5.

**So arbeitet Schritt 5, Teil 1 (0.4.9-dev.1)**

- Ein Einzug wird vorbereitet, als Datei heruntergeladen und nach der Fälligkeit abgeschlossen. Erst der Abschluss trägt Zahlungen ein.
- Der Code ist neu geschrieben. Erstellt wird nur das Format pain.008.001.08, das ältere 008.001.02 aus Mitgliedsbeitrag gibt es nicht.
- Mitgliedsbeitrag unterscheidet Erst- und Folgelastschrift. Finanzen kennzeichnet alle als Folgelastschrift (RCUR), wie es in Deutschland empfohlen wird. Das Feld für die Art der Lastschrift wird nicht gelesen.
- Jeder Kontowechsel wird mit „SMNDA“ gemeldet, auch bei derselben Bank.
- Fälligkeiten aus Mitgliedsbeitrag werden nicht übernommen, sie gelten je Einzug.
- Den letzten Einzug aus Mitgliedsbeitrag kennt Finanzen nicht. Bei Mandaten, die älter als 36 Monate sind, warnt es deshalb beim ersten Einzug.
- **Noch offen:** Prüfung der Datei gegen das offizielle Schema und bei einer Bank.

**So arbeitet Schritt 5, Teil 2 (0.4.10-dev.1)**

- Die Vorabinformation gehört zu einem vorbereiteten Einzug. Betrag und Tag können deshalb nicht von der SEPA-Datei abweichen.
- Verschickt wird je Person eine eigene E-Mail, nur nach Bestätigung und nur einmal. Bei vielen Personen geschieht das in mehreren Durchgängen.
- Der Text liegt in der Texttabelle von Admidio und wird beim Entfernen des Plugins gelöscht. Der Text von Mitgliedsbeitrag bleibt unberührt und wird nicht automatisch übernommen.

**So arbeitet Schritt 6, Teil 1 (0.4.11-dev.1)**

- Alle Listen entstehen an einer Stelle. Je Liste sind nur noch die Spalten festgelegt. Mitgliedsbeitrag hat dafür vier getrennte Stellen.
- Excel-Dateien erstellt die Bibliothek, die Admidio mitbringt. Eine eigene liegt dem Plugin nicht bei.
- Die Spalten sind fest. Telefon und Geburtstag aus den Listen von Mitgliedsbeitrag fehlen, weil sie nicht gebraucht werden (entschieden 28.12.2026). Die Mitgliedsnummer steht seit 0.4.12-dev.1 in allen Listen, wenn es das Profilfeld gibt.
- Zahlungen gibt es seit 0.4.12-dev.1 nach Beitragsjahr und nach Haushaltsjahr (Kalenderjahr).

**So arbeitet Schritt 6, Teil 2 (0.4.15-dev.1)**

- Zahlungsaufforderungen gehen an Zahler mit offenem Beitrag. Mitgliedsbeitrag wählt danach aus, ob eine IBAN fehlt. Finanzen macht das genauso, lässt andere aber von Hand dazunehmen, zum Beispiel nach einer Rücklastschrift.
- Texte, Platzhalter und Versand liegen an einer Stelle (`MailService`, `MailText`, `MailKind`). Vorabinformation und Zahlungsaufforderung nutzen sie gemeinsam.
- Beim Beitrag steht, wann zuletzt aufgefordert wurde. Zwei Klicks verschicken nichts doppelt.
- Der Bereich hat einen eigenen Schalter und ist ab Werk aus.
- Umstieg: Einen eigenen Rechnungstext aus Mitgliedsbeitrag überträgt der Verein von Hand.
- Nicht übernommen: Rechnungen als PDF gibt es auch in Mitgliedsbeitrag nicht. Mahnungen fehlen in beiden.

**So arbeitet die Beitragsanalyse (0.4.17-dev.1)**

- Mitgliedsbeitrag rechnet je Rolle Beitrag mal Anzahl der Mitglieder. Finanzen addiert, was wirklich gespeichert ist, also auch anteilige Beiträge und Ermäßigungen.
- Mindestbetrag, Höchstbetrag, Runden und Änderungen von Hand stehen als eigene Zeilen. So ergeben die Tarife immer die Summe der Beiträge.
- Wie in Mitgliedsbeitrag wird nach vorhandener IBAN aufgeteilt, aber nur, wenn der Verein Lastschriften nutzt.
- Umstieg: Es gibt nichts zu übernehmen. Die Summen beider Plugins können abweichen, weil sie anders gebildet werden.

**So arbeitet Schritt 7, Teil 1 (0.4.16-dev.1)**

- Mitgliedsbeitrag speichert je Person einen Beitrag und ein Bezahlt-Datum, aber nicht das Beitragsjahr. Das Jahr wählt deshalb ein Administrator.
- Zuerst speichert der Beitragslauf die Beiträge in Finanzen. Erst danach werden die Zahlungen zugeordnet, bei Familien zum Zahler.
- Vorausgewählt ist nur, was genau passt: gleicher Betrag, Zahlung im gewählten Jahr. Übernommen wird immer der Betrag aus Mitgliedsbeitrag.
- Hat ein Beitrag schon eine Zahlung, wird nichts mehr dazu übernommen. So zählt nichts doppelt.
- Jede Übernahme lässt sich zurücknehmen. Mitgliedsbeitrag bleibt unverändert.
- Mit 700 erfundenen Mitgliedern auf einem Entwicklungsrechner: Übernehmen 1 bis 2 Sekunden.
- Nicht übernommen werden Beiträge früherer Jahre, weil Mitgliedsbeitrag sie überschreibt, und Einzüge samt Fälligkeit.
- Teil 2 (0.4.25-dev.1 bis 0.4.27-dev.1): Beitrittsdatum gesammelt nachtragen, Rollen prüfen, vorgeschlagene Tarife anlegen, Warnung vor dem Entfernen von Mitgliedsbeitrag.
- Handarbeit bleiben die gemeinsame Rolle für viele Familienrollen und die allgemeinen Einstellungen wie der Stichtag.
- Offen in Schritt 7: der Probelauf mit einer Testkopie eines echten Vereins und der Umstieg selbst. Beides macht der Verein.

## 4. Schnittstellen zwischen Kern und Bereichen

Eine Schnittstelle ist hier eine feste Absprache: Wer fragt wen, und was kommt zurück.

| Der Kern liefert | Wer nutzt es |
| --- | --- |
| Tarife, Familien und Zahler | alle |
| berechnete Beiträge mit Hinweisen | Vorschau, Beitragslauf, Vergleich |
| **offene Beiträge**: wer, wofür, wie viel, wie viel davon bezahlt | Zahlungen, Lastschrift, Rechnungen |
| Beträge rechnen und runden, Mitglieder gesammelt ändern, Tabellen exportieren | alle |

| Ein Bereich meldet an den Kern | Beispiel |
| --- | --- |
| Zahlung eingegangen | „Muster, Anna: 60 € am 15.02.“ Der Kern zeigt danach den offenen Rest. |
| Zahlung zurückgegangen | Rücklastschrift: Der Beitrag ist wieder offen. |

### Vier Regeln

1. **Der Kern kennt keinen Bereich.** Er funktioniert auch, wenn alle Bereiche aus sind.
2. **Bereiche sprechen nicht direkt miteinander.** Die Lastschrift meldet einen Einzug an den Kern, nicht an „Zahlungen“. So bricht nichts, wenn ein Bereich aus ist.
3. **Jede Angabe hat genau einen Besitzer.** Nur er ändert sie.
4. **Aus heißt unsichtbar, nicht gelöscht.** Menüpunkte und Prüfungen verschwinden, die Daten bleiben.

Damit Regel 2 aufgeht, gehört das Merken von Zahlungen zum Kern. Der Bereich „Zahlungen“ ist die Seite, auf der man sie einträgt und auswertet.

### Wo die Daten liegen (Entscheidung 1)

| Angabe | Heute | Künftig |
| --- | --- | --- |
| IBAN, BIC, Bank, Kontoinhaber, Mandat | Profilfelder von Mitgliedsbeitrag | **Dieselben Profilfelder weiter nutzen.** Niemand muss Kontodaten umziehen. |
| Beitrag, Beitragstext, Fälligkeit, bezahlt am | je ein Profilfeld, also nur ein Beitrag je Person | **Eigene Tabellen für Beiträge und Zahlungen.** Teilzahlungen und offene Beträge früherer Jahre gehen sonst nicht. |
| Letzter Einzug | nicht vorhanden | ergibt sich aus den gespeicherten Einzügen, für Altbestand von Hand nachtragbar |

CashBook liest heute den Beitrag aus der Rolle und den Profilfeldern. Es müsste später angepasst werden. An CashBook ändert dieser Plan nichts.

### Eine Einstellungsseite

Die Bereiche werden an einer Stelle ein- und ausgeschaltet. Einstellungen eines ausgeschalteten Bereichs sind nicht zu sehen. Ab Werk ist nur der Kern an, damit neue Nutzer nicht mit allem auf einmal anfangen.

## 5. Doppelter Code und wie er wegfällt

Eine Messung vom 26.12.2026 ergab rund **21 % doppelte Zeilen** (2.660 von 12.883), gemessen an einem etwas älteren Stand. Die Stellen in der Tabelle habe ich heute an `df6876a` nachgesehen, die Gesamtzahl nicht neu gemessen.

| Heute doppelt | Wie oft | In Finanzen | Schritt |
| --- | --- | --- | --- |
| Anteiliger Beitrag, einmal für Mitglieder und einmal für Familien | 2 | ein Rechenkern, schon fertig | erledigt |
| SEPA-Datei: Daten sammeln, prüfen, Kontrolldatei. Über 500 von rund 700 Zeilen sind gleich. | 2 | einmal sammeln und prüfen, je Format nur der Aufbau der Datei | 5 |
| CSV- und Excel-Ausgabe | 4 | ein Export | 5 |
| Mitglieder gesammelt ändern, dabei Historie und Benachrichtigung aussetzen | 10 | eine Stelle, die auch nach einem Abbruch wieder einschaltet | 4 |
| „Als bezahlt markieren“ in der Seite und im `PaymentService` | 2 | eine Stelle im Kern | 3 |
| Listen: Zahlungen, Fälligkeiten, Mandate, Rechnungen | 4 | eine gemeinsame Listenseite, je Liste nur Spalten, Filter und Aktion | 3 bis 6 |
| Seiten mit Vorschau, Speichern und Drucken | 6 | eine gemeinsame Vorschau. Drei der sechs Seiten entfallen ganz: Individualbeiträge, Neuzuordnung, Familienrollen. | 2 und 4 |

**Vor jeder Übernahme gilt diese Reihenfolge:**

1. Kann es der Kern schon? Dann nichts übernehmen.
2. Kann es Admidio 6.1 schon? Dann das benutzen.
3. Braucht es mehr als ein Bereich? Dann kommt es in den Kern.
4. Erst danach wird der Baustein übernommen, mit einem Test für das bisherige Verhalten.

### Urheberhinweise

- Der Dateikopf bleibt in übernommenen Dateien unverändert stehen. Darunter kommt eine Zeile, dass die Datei für Finanzen geändert wurde.
- In den meisten Dateien von Mitgliedsbeitrag steht als Urheber nur „The Admidio Team“, einzelne nennen weitere Urheber. Deshalb kommt zusätzlich eine Zeile „Übernommen aus Mitgliedsbeitrag von …“ dazu (Entscheidung 6).
- Die Lizenz passt: Beide Plugins stehen unter GPL v2. Die mitgelieferte Excel-Bibliothek steht unter der MIT-Lizenz, deren Text muss mitgeliefert werden.

## 6. Tests

### Die Rechenfälle

Die Liste in Version 0.2 enthält **28 Fälle**: R01 bis R18 und V01 bis V10. Alle 28 laufen schon als Tests in Finanzen (`tests/Unit/CalculationCasesTest.php`). Sie laufen bei jedem Schritt mit. Jeder neue Sonderfall aus einem Verein wird eine weitere Zeile.

### Die drei Auffälligkeiten

Alle drei stehen auch im Stand von heute noch in `modules/recalculation.php`. Nachgewiesen wurden sie früher mit dem herausgelösten Rechenblock und erfundenen Daten, nicht in einer laufenden Installation.

| Auffälligkeit | Beispiel | In Finanzen | Test |
| --- | --- | --- | --- |
| Beim anteiligen Familienbeitrag zählt das Austrittsdatum des letzten Mitglieds in der Liste statt des Zahlers (Zeile 377 bis 381). | Familie 120 €, ein Kind geht zum 30.06.: 60 € oder 120 €, je nach Reihenfolge | richtig, 120 € | R13, läuft |
| Eine Ermäßigung wirkt nur beim Zahler (Zeile 350). | Familie 120 €, Kind mit −20 €: 120 € statt 100 € | richtig, 100 € | R12, läuft |
| Ohne Rollenleiter und ohne IBAN wird das letzte Mitglied Zahler, laut Handbuch wäre es das erste (Zeile 216 bis 223). | Familie ohne Kontodaten | Finanzen rät keinen Zahler, er wird ausgewählt | `FamilyPlannerTest`, läuft |

Der Vergleich alt gegen neu nennt mögliche Gründe, wenn sie an den Daten erkennbar sind: Austritt im Jahr, Ermäßigung bei einem anderen Familienmitglied, anderer Zahler. Eine Abweichung kann also bedeuten, dass bisher zu wenig oder zu viel berechnet wurde.

### Tests je Schritt

| Schritt | Zusätzlich nötig |
| --- | --- |
| 1 | Familien mit einem, keinem und mehreren Leitern; Person in zwei Familienrollen; mehrere Familien in einer Rolle; erfundener Verein mit 700 Mitgliedern und 200 Familienrollen, auch für die Geschwindigkeit |
| 2 | Lauf wiederholen, ohne Beiträge doppelt anzulegen; von Hand geänderter Beitrag bleibt erhalten |
| 3 | Teilzahlung, Überzahlung, Rückbuchung, Korrektur des Datums nach einem Bankwechsel |
| 4 | gültige und ungültige IBAN, Bankwechsel, zwei Organisationen |
| 5 | Aufbau und Reihenfolge der SEPA-Datei, 36-Monats-Grenze, Schaltjahr, doppelter Einzug (erledigt); Datei gegen das offizielle Schema prüfen und mit der Ausgabe von Mitgliedsbeitrag vergleichen (offen) |
| 6 | Umlaute und lange Texte in CSV und Excel |

Alle Schritte laufen auf PostgreSQL und MariaDB, nur mit erfundenen Daten.

## 7. Migration bei jedem Schritt

### Was sich für den Verein ändert

| Bisher | Künftig |
| --- | --- |
| eine Rolle je Familie, zum Beispiel „Fam100 Muster“ | Beziehung „Beitragszahler“ im Profil |
| eine Rolle je Altersstufe | eine Rolle „Mitglied“ und Tarife mit Altersgrenze |
| Beitrag steht an der Rolle | Beitrag steht im Tarif |

### Schritt 1 im Einzelnen: der Familienvorschlag

Gebaut in 0.4.4-dev.1 als Seite „Familien übernehmen“. Sie schlägt je Familienrolle einen Zahler vor:

| Was in der Rolle steht | Vorschlag | Bestätigung |
| --- | --- | --- |
| genau ein Leiter | der Leiter | gesammelt möglich |
| kein Leiter, aber jemand mit IBAN | das erste Mitglied mit IBAN, wie bisher | je Familie |
| kein Leiter, keine IBAN | kein Vorschlag | Zahler wählen |
| mehrere Leiter | kein Vorschlag. Es könnten mehrere Familien in einer Rolle sein. | Zahler wählen |
| vorgeschlagener Zahler ist minderjährig | Vorschlag mit Warnung | je Familie |
| Person steht in zwei Familienrollen | kein Vorschlag | klären |
| Person hat schon einen anderen Beitragszahler | nichts überschreiben | klären |

- Die Familien stehen in fünf Gruppen: eindeutig, bitte bestätigen, Zahler wählen, erst klären, fertig. Eindeutige lassen sich gesammelt bestätigen, höchstens 200 auf einmal.
- Die Liste zeigt vor dem Eintragen, wer für wen zahlt. Jede Übernahme wird gemerkt und lässt sich einzeln zurücknehmen.
- Rollen mit denselben Mitgliedern, zum Beispiel Familie und Rabatt, zählen als eine Familie.
- Gemessen mit 700 erfundenen Mitgliedern in 200 Familien auf einem Entwicklungsrechner: Liste lesen unter 1 Sekunde, 180 Familien verknüpfen 3 bis 6 Sekunden.
- Die alten Familienrollen bleiben unverändert bestehen.
- **Nicht sicher erkennbar** ist, ob in einer Rolle mit nur einem Leiter zwei Familien stecken. Verschiedene Anschriften sind ein Hinweis, mehr nicht.
- Beziehungen gelten in Admidio für alle Organisationen einer Installation und haben kein Beginn- oder Enddatum.

### Der Vergleich alt gegen neu

Finanzen rechnet das Verfahren von Mitgliedsbeitrag **nicht** nach, sonst gäbe es wieder zwei Rechenkerne. Es liest die Beiträge, die Mitgliedsbeitrag gespeichert hat, und stellt sie je Zahler neben die eigene Vorschau. Jede Zeile bekommt einen Status: „gleich“, „erklärt“ oder „offen“. Gebaut in 0.4.4-dev.1 als Seite „Vergleich mit Mitgliedsbeitrag“. Ändert sich nach einer Erklärung einer der beiden Beträge, ist die Zeile wieder offen. Ist der neue Betrag noch vorläufig, gilt sie nie als gleich.

Das ist nur aussagekräftig, wenn der Stand in Mitgliedsbeitrag frisch berechnet ist. Von Hand geänderte und aufsummierte Beiträge fallen als Abweichung auf. Der Probelauf gehört deshalb in eine **Testkopie**. Dort darf neu berechnet und gespeichert werden.

### Migration je Schritt

| Schritt | Was der Verein davon hat | Was übernommen wird |
| --- | --- | --- |
| 1 | sieht, wie viele Familien klar sind und wo Beträge abweichen | Familien als Beziehungen, Tarife weiter als Vorschlag |
| 2 | kann einen Beitragslauf zur Probe speichern | nichts Gespeichertes. Der Beitragstext entsteht aus den Tarifen. Vor- und Nachsatz aus Mitgliedsbeitrag gibt es nicht, sie gehören in das Feld „Beitragstext“ des Tarifs. |
| 3 | sieht offene Beträge | offene und bezahlte Beiträge des laufenden Jahres (bezahlte seit 0.4.16-dev.1, offene entstehen durch den Beitragslauf) |
| 4 | muss keine Kontodaten neu erfassen | nichts zu kopieren, nur Vollständigkeit prüfen |
| 5 | kann die SEPA-Datei mit der bisherigen vergleichen, ohne sie einzureichen | laufende Mandatswechsel, sie stehen schon in den gemeinsamen Profilfeldern |
| 6 | behält Listen und Exporte | gewählte Spalten, soweit möglich |
| 7 | steigt um | Stichtag, ab dem nur noch Finanzen Beiträge schreibt |

### Der Umstieg

1. Bester Zeitpunkt: nach dem Jahreseinzug und vor der nächsten Berechnung.
2. Datensicherung und vollständiger Probelauf in einer Testkopie.
3. Alle Abweichungen sind geklärt, der Vorstand hat zugestimmt.
4. Ab dem Stichtag schreibt nur noch Finanzen. **Beide Plugins dürfen nie gleichzeitig einziehen**, sonst wird doppelt abgebucht.
5. Alte Rollen werden beendet, nicht gelöscht. Vorher prüfen, ob Rechte, E-Mail-Verteiler oder Termine daran hängen.

**Vorsicht beim Entfernen von Mitgliedsbeitrag:** Es löscht dann seine Profilfelder mit IBAN und Mandaten. Ausgenommen ist das nur, wenn ein Plugin auf seiner Liste installiert ist. Dort steht bisher nur CashBook (`src/Service/Installation.php`, `DEPENDENT_PLUGINS`). Vor dem ersten Umstieg muss Finanzen auf diese Liste. Bis dahin darf Mitgliedsbeitrag nur deaktiviert, nicht entfernt werden.

## 8. Risiken

| Risiko | Gegenmaßnahme |
| --- | --- |
| Falscher Zahler bei einer Familie | Vorschläge bestätigen, Unklares wird nicht geschätzt |
| Doppelte Abbuchung während des Umstiegs | ein Stichtag, vorher erzeugt nur Mitgliedsbeitrag die Datei für die Bank |
| SEPA-Datei wird von der Bank abgelehnt | Prüfung gegen das Schema, Vergleich mit der bisherigen Datei, Testdatei mit der Bank abstimmen |
| Mitgliedsbeitrag wird parallel weiterentwickelt | vor jedem Schritt den aktuellen Stand mit `df6876a` vergleichen |
| Das Plugin wird zu kompliziert | ab Werk nur der Kern, je Bereich ein kurzer Ablauf auf der Seite |
| Die spätere Übertragung wird schwer | kleine Schritte, die der Maintainer früh ansehen kann. Offen ist, wie Tabellen und Einstellungen den neuen Namen bekommen (Entscheidung 7). |

## 9. Entscheidungen

Alle vom 28.12.2026. Keine davon ist eine Freigabe für den Produktivbetrieb.

| Nr. | Frage | Entscheidung |
| --- | --- | --- |
| 1 | Beiträge und Zahlungen in eigenen Tabellen, Kontodaten in den bisherigen Profilfeldern? | Ja. |
| 2 | Mit Familienvorschlag und Vergleich beginnen? | Ja. Gebaut in 0.4.4-dev.1. |
| 3 | Mandat älter als 36 Monate? | Bei nachweislich abgelaufenem Mandat bleibt nur diese Person aus der Datei und wird gemeldet. Ist der letzte Einzug unbekannt, wird nur gewarnt. Ein Fall blockiert nie den Einzug aller. |
| 4 | Der Zahler scheidet aus? | Melden, der Verein bestimmt den neuen Zahler. Ein bezahlter Jahresbeitrag bleibt beim bisherigen Zahler. |
| 5 | Mitgliedsnummern und „Profildaten kopieren“? | Die **Mitgliedsnummern bleiben im Beitrags-Plugin**, weil sie für die Beiträge wichtig sind. Der Mitgliedsantrag muss damit zusammen und auch allein funktionieren (Abschnitt 10). „Profildaten kopieren“ bleibt ebenfalls hier, falls ein Verein es nutzt. Das ist noch zu klären. |
| 6 | Zeile „Übernommen aus Mitgliedsbeitrag von …“ in übernommenen Dateien? | Ja. Welcher Name dort steht, wird mit dem Maintainer abgestimmt. Bis dahin steht dort ein Platzhalter. Bisher wurde noch keine Datei übernommen. |
| 7 | Name des fertigen Plugins nach der Übertragung? | Vorläufig „Mitgliedsbeitrag“. Eine Umbenennung bleibt möglich. |
| 8 | Übersicht echter Familienrollen, nur als Zahlen und ohne Namen? | Wird eingeholt: Anzahl der Rollen, davon mit genau einem Leiter, ohne Leiter und ohne IBAN. |

**Noch offen:** der Name aus Nr. 6, die Übersicht aus Nr. 8, die Nutzung von „Profildaten kopieren“ sowie die Punkte in [Entscheidungen und offene Fragen](OFFENE-FRAGEN.md).

## 10. Zusammenspiel mit dem Mitgliedsantrag

Mitgliedsantrag heißt hier das Plugin DeclarationOfMembership, gelesen im Stand `v4.0` (`8936267`). Finanzen steht für das spätere Beitrags-Plugin. Das Ziel ist seit dem 28.12.2026 beschlossen, der Aufbau ist ein Vorschlag. Gebaut sind davon die Nummernvergabe von Hand (0.4.13-dev.1) und die Seite „Neue Mitglieder“ (0.4.18-dev.1), die ohne den Mitgliedsantrag auskommt, und seit 0.4.23-dev.1 die Aufnahme über den Mitgliedsantrag. Der Teil im Mitgliedsantrag liegt bisher in einem eigenen Branch.

**Ziel:** Beide Plugins funktionieren allein. Sind beide da, entfällt das Nachtragen von Hand.

### Entschieden am 28.12.2026

1. Wer Anträge aufnehmen darf, darf dabei auch Zahler und Mitgliedsnummer setzen, aber nur für die gerade aufgenommene Person. Auf der Seite „Neue Mitglieder“ darf das nur, wer alle Profile bearbeiten darf.
2. Als Eintritt gilt ab Werk der Tag der Aufnahme. Jeder Verein kann stattdessen das Datum des Vorstandsbeschlusses einstellen. Die Einstellung heißt `finance_entry_date` und ist seit 0.4.23-dev.1 da. Auf der Seite „Neue Mitglieder“ ist der Beginn der Rolle vorgeschlagen.
3. Nummern ausgetretener Mitglieder werden nicht neu vergeben.

Zuerst kommt die Seite „Neue Mitglieder“, weil sie auch ohne Mitgliedsantrag hilft. Die Aufnahme über den Mitgliedsantrag benutzt denselben Programmteil (`AdmissionService::complete()`). Seit 0.4.21-dev.1 ergänzt die Seite auch E-Mail, Adresse und Zahlen für Tarife und führt zu Konto und Mandat.

### Ausgangslage ohne die Verbindung

Beim Klick auf „Aufnehmen“ vergibt der Mitgliedsantrag die eingestellte Mitgliedsrolle und verschickt die Aufnahme-Mail (`ApplicationService::acceptApplicant()`). Beitragszahler, Eintrittsdatum und Mitgliedsnummer trägt danach jemand von Hand ein.

### Der Aufbau

Admidio bringt dafür schon das Passende mit, die sogenannten Hooks (`Admidio\Hooks\Hooks`). Ein Plugin ruft „das ist gerade passiert“, und wer sich dafür angemeldet hat, reagiert. Hört niemand zu, passiert nichts. Beide Plugins nutzen Hooks bereits für andere Zwecke. Keines muss das andere kennen oder voraussetzen.

| Schritt | Mitgliedsantrag | Finanzen |
| --- | --- | --- |
| Antrag ausfüllen | fragt, ob jemand Zahler verarbeiten kann. Nur dann erscheint das freiwillige Feld „Beitrag zahlt (Name)“. | meldet sich dafür an |
| Antrag bearbeiten | zeigt den eingetragenen Namen und eine Auswahl „Beitragszahler“ | liefert die möglichen Zahler |
| Aufnehmen | speichert die Aufnahme und ruft dann „Person aufgenommen“ mit Person, Organisation, Rolle, Datum und dem ausgewählten Zahler | legt die Beziehung „Beitragszahler“ an, vergibt die Mitgliedsnummer, trägt das Eintrittsdatum ein, falls dafür ein Profilfeld gewählt und noch leer ist |
| Aufnahme-Mail | wird erst danach verschickt und kann die Nummer enthalten | – |

**Wichtige Regeln**

- **Der Name im Antrag ist nur ein Hinweis.** Wer aufnimmt, wählt den Zahler selbst aus. Namen können doppelt sein, und niemand soll einen Fremden als Zahler eintragen können.
- **Das öffentliche Formular verrät nichts.** Es zeigt keine Mitgliederliste und sagt nicht, ob es den Namen gibt.
- **Die Aufnahme geht vor.** Sie wird zuerst gespeichert. Klappt in Finanzen etwas nicht, bleibt die Person aufgenommen. Der Mitgliedsantrag zeigt dann einen Hinweis, und „Neue Mitglieder“ in Finanzen zeigt, was fehlt.
- **Nichts wird überschrieben.** Hat die Person schon einen Zahler, eine Nummer oder ein Eintrittsdatum, bleibt es dabei.
- Kommt der Ruf zweimal an, ändert der zweite nichts.

### Die Mitgliedsnummer: eine Linie für alle Fälle

- **Besitzer ist das Beitrags-Plugin.** Es legt das Profilfeld an, und nur es vergibt Nummern. So entstehen keine doppelten.
- Finanzen benutzt das vorhandene Feld von Mitgliedsbeitrag weiter (`MEMBERNUMBER` mit der Nummer der Organisation). Nur wenn es fehlt, wird es unter demselben internen Namen angelegt.
- Neben der Vergabe beim Aufnehmen gibt es „Fehlende Nummern vergeben“ für alle, die ohne Antrag dazukommen.
- Bis zum Stichtag des Umstiegs vergibt nur Mitgliedsbeitrag Nummern, danach nur Finanzen.

- **Stand 0.4.13-dev.1:** Feld anlegen und „Fehlende Nummern vergeben“ sind gebaut. Die Vergabe beim Aufnehmen fehlt noch, sie braucht den Ruf aus dem Mitgliedsantrag.
- **Stand 0.4.18-dev.1:** Einzelne Nummern vergibt auch die Seite „Neue Mitglieder“. Beide Wege sperren die Vergabe in der Datenbank.
- **Stand 0.4.23-dev.1:** Auch beim Aufnehmen über den Mitgliedsantrag wird die Nummer vergeben, aber nur, wenn Mitgliedsbeitrag nicht mehr im Einsatz ist.

### Stand 0.4.23-dev.1

- Gebaut sind die Auswahl des Zahlers beim Aufnehmen und das Eintragen von Zahler, Mitgliedsnummer und Beitrittsdatum.
- Der Mitgliedsantrag bietet dafür zwei Hooks an: `declarationofmembership_payers` fragt nach den möglichen Zahlern, `declarationofmembership_accepted` meldet die Aufnahme. In Finanzen antwortet der `AcceptanceService`.
- Hat die Mitgliedsrolle keinen Tarif, tut Finanzen nichts.
- Seit 0.4.24-dev.1 gibt es auch das freiwillige Feld „Beitrag zahlt (Name)“ im Antrag und die Mitgliedsnummer in der Aufnahme-Mail (`#member_number#`, Hook `declarationofmembership_accept_mail`).

| Installiert | Was passiert |
| --- | --- |
| beide | Die Nummer entsteht beim Aufnehmen und kann in der Aufnahme-Mail stehen. |
| nur das Beitrags-Plugin | Nummern über „Fehlende Nummern vergeben“. |
| nur der Mitgliedsantrag | Aufnahme wie heute. Es werden keine Nummern vergeben. Ein vorhandenes Feld bleibt ein normales Profilfeld und lässt sich von Hand pflegen. |
| Beitrags-Plugin wird entfernt | **Feld und Nummern bleiben erhalten.** Mitgliedsbeitrag löscht das Feld heute, außer CashBook ist installiert. Das muss vor dem ersten Umstieg geändert sein. |
| Mitgliedsantrag wird entfernt | Keine Auswirkung auf Nummern und Zahler. |

### Reihenfolge

1. In Finanzen: Nummern vergeben und auf „Person aufgenommen“ reagieren. Frühestens nach Schritt 1, unabhängig von Schritt 2.
2. Im Mitgliedsantrag: den Ruf einbauen, dann Feld und Auswahl für den Zahler. Das ist eine Änderung in einem anderen Repository und braucht einen eigenen Auftrag.
3. Zusammen testen: beide, nur eines, eines abgeschaltet, Fehler in Finanzen während der Aufnahme.

### Risiken

| Risiko | Gegenmaßnahme |
| --- | --- |
| Zwei Aufnahmen gleichzeitig bekommen dieselbe Nummer | Die Vergabe ist seit 0.4.18-dev.1 in der Datenbank gesperrt. Geprüft am 28.12.2026: Zwei Prozesse mit je 12 Personen vergaben auf PostgreSQL und MariaDB 24 verschiedene Nummern. |
| Die Plugins haben verschiedene Versionen | Der Ruf bekommt feste Angaben. Neue kommen nur hinzu, alte werden nie umbenannt. |
| Wer aufnimmt, darf in Admidio keine Beziehungen anlegen | vorher festlegen, ob das Recht zum Aufnehmen dafür reicht |
| Der Zahler ist selbst noch Antragsteller | Er steht erst nach seiner Aufnahme zur Auswahl, also zuerst den Zahler aufnehmen |

### Fragen dazu

Alle drei Vorschläge wurden am 28.12.2026 angenommen und sind gebaut.

1. Reicht das Recht zum Aufnehmen, um Zahler und Nummer zu setzen? Vorschlag: Ja, aber nur für die gerade aufgenommene Person.
2. Welches Datum gilt als Eintritt: der Tag der Aufnahme oder das Datum des Vorstandsbeschlusses? Vorschlag: eine Einstellung, ab Werk der Tag der Aufnahme.
3. Sollen frei gewordene Nummern neu vergeben werden? Mitgliedsbeitrag kann das wahlweise. Vorschlag: ab Werk nein.

## 11. Grenzen dieses Plans

- Mitgliedsbeitrag wurde nur gelesen, nicht ausgeführt und nicht geändert. Der Mitgliedsantrag ist seit 0.4.23-dev.1 nur in einem eigenen Branch geändert, eingereicht ist davon noch nichts.
- Die Größen sind grobe Einschätzungen, keine Zeitangaben.
- Wie Familienrollen in der Praxis wirklich aussehen, ist nicht bekannt.
- Freigabestatus: Die Schritte 1 bis 7 sind beauftragt und gebaut, der Probelauf fehlt noch. Wie sich die letzten Versionen prüfen lassen, steht in der [Prüfanleitung](PRUEFUNG.md). Keine Freigabe für den Produktivbetrieb.

Verwandte Dokumente: [Umstieg von Mitgliedsbeitrag](UMSTIEG-MITGLIEDSBEITRAG.md), [Entscheidungen und offene Fragen](OFFENE-FRAGEN.md)

## 11. Gliederung des Menüs

Diese Gliederung ist seit dem 29.12.2026 beschlossen, sie ist seit 0.4.65-dev.1 gebaut und ersetzt die vom 28.12.2026. Kursive Einträge erscheinen nur, wenn das Modul eingeschaltet ist oder der Verein die Funktion nutzt.

| Menü | Einträge |
| --- | --- |
| **Beiträge** | Beiträge und Zahlungen, Beitragsvorschau, Neue Mitglieder, *Zahlungsaufforderungen*, *Lastschrift einziehen*, *Kontodaten und Mandate*, *Verbände* |
| ***Kassenbuch*** | Buchungen, Kontoauszüge, *Beiträge verbuchen*, *Offene Posten*, *Spenden*, *Kassenabrechnung* |
| **Auswertung** | Beitragsanalyse, *Rollen prüfen*, *Kassenbericht*, *Abschluss und Prüfung*, *Kassenprüfung*, *Umsatzsteuer*, *DATEV* |
| **Zahnrad** | Module, Tarife, Familien und Beitritt, Mitgliedsnummern, *Verbände*, *Konten und Kassen*, *Kategorien und Kostenstellen*, *Unterorganisationen*, *Umstieg*, Einstellungen von Admidio |

- Kein Menü hat mehr als sieben Einträge. Neue Seiten kommen in eines der drei Menüs oder hinter das Zahnrad.
- Jeder sieht nur, was der Verein eingeschaltet hat und was er öffnen darf. Leere Gruppen erscheinen nicht, eine Gruppe mit nur einer Seite wird ein einfacher Knopf.
- Listen zum Herunterladen bleiben auf der Seite, zu der sie gehören.
- Keinen eigenen Punkt bekommen aus Mitgliedsbeitrag: Neuzuordnung, Familienrollen aktualisieren, Rollenübersicht und Individualbeiträge (Tarife), Neuberechnung (Beitragslauf) und Prüfungen (Meldungen dort, wo etwas nicht stimmt).
