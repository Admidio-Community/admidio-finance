# Umstieg von Mitgliedsbeitrag auf Finanzen

Stand 28.12.2026, Finanzen 0.4.65-dev.1. Verglichen mit dem Quellcode von Mitgliedsbeitrag 7.0.0-beta.5. Alle Namen und Beträge sind erfunden.

## Das Wichtigste zuerst

**Heute muss ein Verein nichts tun.** Finanzen berechnet Beiträge und kann sie zur Probe speichern, auch Zahlungen lassen sich schon erfassen. Die Beiträge in Mitgliedsbeitrag bleiben davon unberührt. Bis zum Umstieg zieht nur Mitgliedsbeitrag ein und bleibt maßgeblich dafür, was bezahlt ist. Beide Plugins dürfen nebeneinander installiert sein, Finanzen ändert keine Daten von Mitgliedsbeitrag.

Der Umstieg lässt sich aber schon vorbereiten: Tarife anlegen, Familien verknüpfen und vergleichen, ob beide Plugins auf dieselben Beiträge kommen. Mach das zuerst in einer Testumgebung.

## Der Assistent

Ab 0.4.67-dev.1 führt „Umstieg von Mitgliedsbeitrag“ in sechs Schritten durch alles. Er steht in Finanzen hinter dem Zahnrad, solange der Umstieg läuft auch als Hinweis auf der Startseite. Öffnen kann ihn nur ein Administrator. Schritte, in denen nichts zu tun ist, gelten als erledigt. Der Stand wird je Organisation gespeichert.

| Schritt | Was passiert |
| --- | --- |
| 1. Vorbereiten | Sicherung und letzten Einzug bestätigen |
| 2. Einstellungen | Stichtag, Mindestbetrag, Abrunden, Beitrittsdatum und Format der Mitgliedsnummern übernehmen. Unklare Werte trägst du selbst ein |
| 3. Tarife und Familien | Zahler bestätigen, Tarife anlegen. Aus mehreren Familienrollen wird auf Wunsch eine gemeinsame Rolle mit dem bisherigen Beginn der Mitgliedschaft |
| 4. Vergleichen | Nur Abweichungen brauchen eine Erklärung |
| 5. Umschalten | Beiträge speichern, bezahlte übernehmen, Mitgliedsbeitrag deaktivieren |
| 6. Umstieg abschließen | Mitgliedsbeitrag entfernen, danach die angezeigte Liste löschen |

**Bis Schritt 5 ist der Einzug in Finanzen gesperrt**, auch für Administratoren. Gesperrt ist nur, wo es Daten von Mitgliedsbeitrag gibt. Nach Schritt 5 ist Finanzen normal nutzbar, auch wenn Mitgliedsbeitrag nur deaktiviert ist. Wird es wieder aktiviert, greift die Sperre erneut.

Zum Entfernen in Schritt 6:

- **Version 6** nur unter Administration → Erweiterungen entfernen, nie über ihre eigene Seite „Deinstallation“. Diese löscht Bankdaten und Mandate.
- **Version 7** erst entfernen, wenn der Assistent es sagt. Er prüft, ob die installierte Version die Profilfelder für Finanzen behält. Sonst bleibt sie deaktiviert installiert.
- Bei mehreren Organisationen müssen zuerst alle umgeschaltet haben, die Finanzen oder Mitgliedsbeitrag benutzen.

Gelöscht werden in der aktuellen Organisation die Einstellungen von Mitgliedsbeitrag, seine E-Mail-Texte, seine Zugriffsrolle, sein Menüeintrag und die Profilfelder Beitrag, Beitragstext, Bezahlt und Fälligkeit. Was Finanzen noch benutzt, bleibt. **Immer erhalten bleiben** IBAN, BIC, Bank, Kontoinhaber mit Anschrift, alle Mandatsfelder, Mitgliedsnummer und Beitrittsdatum.

Den Umstieg gibt es in der ganzen Reihe 1.x von Finanzen. Ab 2.0 fällt er weg: Dann zuerst 1.x installieren, den Umstieg abschließen und danach aktualisieren.

## Checkliste

Die Checkliste beschreibt dieselben Schritte ausführlich.

### 1. Vorbereiten

- [ ] Datensicherung von Admidio anlegen.
- [ ] In Mitgliedsbeitrag unter Extras die „Prüfungen“ ausführen und Fehler beheben.
- [ ] Finanzen installieren und als Administrator öffnen.
- [ ] „Umstieg von Mitgliedsbeitrag“ öffnen. Die Seite zeigt Vorschläge für Tarife und Einstellungen. Tarife und Einstellungen übernimmt sie erst nach Bestätigung.

### 2. Einstellungen übernehmen

- [ ] Stichtag, Verschiebung, Mindestbetrag und Abrunden im Assistenten prüfen und übernehmen.

Mitgliedsbeitrag zählt das Alter am 31.12. des **vergangenen** Jahres. In Finanzen heißt das: Stichtag „31. Dezember“, verschoben um -12 Monate. Die Vorschlagsseite rechnet einen eingestellten Monatsversatz um.

### 3. Tarife anlegen

- [ ] Auf der Vorschlagsseite die passenden Tarife auswählen und „Ausgewählte Tarife anlegen“. Altersrollen kommen in die gemeinsame Tarifgruppe, alle anderen bekommen eine eigene, weil Mitgliedsbeitrag sie dazurechnet.
- [ ] Für mehrere Familienrollen „Gemeinsame Rolle anlegen“ öffnen. Dafür müssen die Zahler verknüpft sein, siehe Punkt 4. Die Tabelle weiter unten erklärt die fünf Arten.
- [ ] Beiträge und Zeiträume in den alten Rollen stehen lassen. Mitgliedsbeitrag braucht sie weiter.

### 4. Familien verknüpfen

- [ ] Unter „Familien und Beitritt“ den Beziehungstyp „Beitragszahler“ anlegen.
- [ ] „Umstieg von Mitgliedsbeitrag“ → „Familien übernehmen“ öffnen. Die Seite schlägt je Familienrolle einen Zahler vor.
- [ ] Unter „Eindeutig“ die Liste durchsehen und gesammelt verknüpfen. Danach „Bitte bestätigen“, „Zahler wählen“ und „Erst klären“ abarbeiten.
- [ ] Auf Rollen achten, in denen zwei Familien stehen. Das erkennt die Seite nur, wenn es mehrere Leiter gibt.
- [ ] Stimmt etwas nicht, die Übernahme unten auf der Seite zurücknehmen. Gelöscht werden nur die Beziehungen aus dieser Übernahme.
- [ ] Die alten Familienrollen behalten, bis der Umstieg abgeschlossen ist.

Beispiel: In der Rolle „Fam100 Muster“ sind Anna (Leiterin), Tom und Mia. Die Seite trägt bei Tom und Mia „Beitragszahler: Anna“ ein, bei Anna nichts.

### 5. Geburts- und Beitrittsdaten prüfen

- [ ] Geburtsdatum bei allen eintragen, für die ein Tarif mit Altersgrenze, eine Staffel oder eine Zusammensetzung der Familie gilt.
- [ ] Unter „Familien und Beitritt“ das Beitrittsdatum so wählen, wie es die Vorschlagsseite nennt.
- [ ] Empfohlen ist ein eigenes Profilfeld mit dem Datentyp „Datum“, zum Beispiel „Eintrittsdatum“. Ohne Profilfeld zählt der Beginn der Rollenzugehörigkeit. Nach einem Rollenwechsel kann er vom echten Eintritt in den Verein abweichen. Nennt die Vorschlagsseite keine Auswahl, das Feld erst nach dem Vergleich der Beträge wählen.
- [ ] Leere Beitrittsdaten nachtragen, gesammelt unter „Familien und Beitritt“ → „Beitrittsdatum nachtragen“. Mitgliedsbeitrag rechnet ohne Datum das volle Jahr, Finanzen nimmt dann den Beginn der Rolle.

### 6. Alt gegen neu vergleichen

Der Vergleich liest die Beiträge, die Mitgliedsbeitrag in den Profilen gespeichert hat. Alte oder von Hand geänderte Beträge erscheinen als Abweichung.

- [ ] Am besten eine **Testkopie** der Installation verwenden. Dort in Mitgliedsbeitrag die „Neuberechnung“ mit dem Modus „Überschreiben“ ausführen und speichern, danach die Individualbeiträge. „nicht bezahlt“ und die Rollenauswahl leer lassen, sonst fehlen Mitglieder. **Im laufenden Verein nicht nur für den Vergleich neu berechnen**, das überschreibt die gespeicherten Beiträge.
- [ ] In Finanzen die „Beitragsvorschau“ für dasselbe Jahr öffnen und alle Hinweise unter „Bitte prüfen“ klären.
- [ ] „Umstieg von Mitgliedsbeitrag“ → „Vergleich mit Mitgliedsbeitrag“ öffnen.
- [ ] Jede Zeile unter „Offen“ klären. Ist der Unterschied richtig, den Grund eintragen, dann steht sie unter „Erklärt“.

| Zahler | Mitgliedsbeitrag | Finanzen | Grund der Abweichung | Geklärt |
| --- | --- | --- | --- | --- |
| Muster, Anna | 260 € | 260 € | | ja |
| Beispiel, Bernd | – | 24 € | Im Juni ausgetreten, siehe unten | ja |

### 7. Erst dann umstellen

- [ ] Für die Lastschrift: unter Finanzen → Zahnrad → Module „Zahlungen“ und „Lastschrift“ einschalten und unter „Kontodaten und Mandate“ die Gruppe „Unvollständig“ durchgehen. Kopieren muss niemand etwas, Finanzen liest dieselben Profilfelder. Solange Mitgliedsbeitrag einzieht, wirken Änderungen dort sofort mit.
- [ ] Alle Abweichungen sind erklärt, und der Vorstand hat dem Umstieg zugestimmt.
- [ ] Mitgliedsnummern: Finanzen benutzt die vorhandenen weiter. Trage das Format aus Mitgliedsbeitrag in den Einstellungen von Finanzen ein und vergib neue Nummern ab dem Umstieg nur noch dort.
- [ ] Die Bank hat eine Testdatei aus Finanzen geprüft. Die SEPA-Datei gibt es seit 0.4.9-dev.1, die Vorabinformation per E-Mail seit 0.4.10-dev.1. Den Text aus Mitgliedsbeitrag überträgst du von Hand, Platzhalter für Anschrift, Telefon, Geburtstag, Bank und Mitgliedsnummer gibt es in Finanzen nicht. Bis zum Umstieg zieht **nur Mitgliedsbeitrag** ein, sonst wird doppelt abgebucht. Die geplanten Schritte stehen im [Übernahmeplan](UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md).
- [ ] In Finanzen den Beitragslauf für das laufende Jahr speichern.
- [ ] „Umstieg von Mitgliedsbeitrag“ → „Bezahlte Beiträge übernehmen“ öffnen und das Jahr wählen, für das Mitgliedsbeitrag zuletzt gerechnet hat. „Passt genau“ gesammelt übernehmen, „Bitte prüfen“ einzeln ansehen. Das erst nach dem letzten Einzug mit Mitgliedsbeitrag machen, spätere Zahlungen dort kennt Finanzen nicht.
- [ ] Unter „Beiträge“ prüfen, ob die Summe der offenen Beiträge stimmt, bevor Finanzen zum ersten Mal einzieht oder zur Zahlung auffordert.
- [ ] Mitgliedsbeitrag nur deaktivieren, **nicht entfernen**. Beim Entfernen löscht es seine Profilfelder mit IBAN und Mandaten, außer CashBook ist installiert. Finanzen warnt davor in der Plugin-Verwaltung, solange es aktiv ist.

## Was wird aus welcher Rolle?

| Bisher in Mitgliedsbeitrag | Tarif in Finanzen | Zu beachten |
| --- | --- | --- |
| **Altersrolle**, z. B. „Kinder \*0\* bis \*14\*“, 60 € | Fester Betrag 60 €, je Mitglied, Rolle „Kinder \*0\* bis \*14\*“ | Für den Vergleich ohne Altersgrenzen anlegen. Später reicht eine gemeinsame Rolle mit Tarifen für Alter 0 bis 14, 15 bis 17 und so weiter. Dann entfällt die „Neuzuordnung“. |
| **Familienrollen**, z. B. „Fam100 Muster“ und „Fam100 Beispiel“, je 100 € | Ein Tarif für alle: fester Betrag 100 €, je Familie | Ein Tarif hat nur eine Rolle. Deshalb eine gemeinsame Rolle ohne Beitrag anlegen und die Zahler aufnehmen. „Ersetzt Tarife“ bleibt leer, weil Mitgliedsbeitrag den Betrag dazurechnet. Deshalb eine eigene Tarifgruppe eintragen, z. B. „Familie“. |
| **Multiplikatorrolle**, z. B. „Rabatt Muster“ mit 60 | Prozent 60 | Auch hier eine gemeinsame Rolle mit den Zahlern. Gibt es Individualbeiträge, dürfen sie bei „Wirkt auf Tarife“ nicht ausgewählt sein. |
| **Festbeitragsrolle**, z. B. „Judo“, 24 € | Fester Betrag 24 €, je Mitglied, Rolle „Judo“ | Eins zu eins, mit eigener Tarifgruppe, z. B. „Judo“, wenn der Betrag zum Grundbeitrag dazukommt. Ermäßigungen bleiben negativ, Ehrenmitglieder bleiben bei 0 €. |
| **Individualbeitrag** ohne Profilfeld, z. B. Wasser Grundbetrag 30 € | Fester Betrag 30 €, je Mitglied, jährlich | Dieselbe Rolle wie bisher. |
| **Individualbeitrag** mit Profilfeld, z. B. 0,70 € × Verbrauch | Betrag × Profilfeld | Dieselbe Rolle und dasselbe Feld wie bisher. |

Beispiel mit der Familie Muster, vier Personen mit je 50 € Mitgliedsbeitrag:

- Familienrolle mit 60 €: 4 × 50 € + 60 € = 260 €
- Multiplikatorrolle mit 60: 4 × 50 € × 60 % = 120 €

Beide Plugins kommen hier auf dieselben Beträge.

## Warum Beträge abweichen können

| Fall | Mitgliedsbeitrag | Finanzen |
| --- | --- | --- |
| Im Jahr ausgetreten | Berechnet nur, wer am Tag der Berechnung Mitglied ist. | Berechnet das ganze Jahr, also auch die Monate vor dem Austritt. |
| Eintritt später im Jahr | Erscheint erst ab dem Eintritt. | Steht schon vorher in der Vorschau. |
| Einmaliger Beitrag | Bei jeder Neuberechnung, solange die Person in der Rolle ist. | Nur im Eintrittsjahr. |
| Kein Beitrittsdatum | Volles Jahr. | Beginn der Rolle. |
| Neue gemeinsame Rolle ohne Beitrittsdatum | – | Zählt ab dem Beginn der neuen Rolle. Deshalb den alten Beginn übernehmen. |
| Multiplikator gilt nur einen Teil des Jahres | Wirkt auf den ganzen Beitrag. | Wirkt nur in den Monaten, in denen jemand die Rolle hat. |
| Individualbeiträge | Eigener Schritt mit eigenem Mindestbetrag und Abrunden, ohne Zuordnung zum Zahler der Familie. | Eine gemeinsame Rechnung je Zahler. |

## Grenzen der Vorschlagsseite

- Sie legt Tarife nur nach Bestätigung an, ändert vorhandene nicht. Eine gemeinsame Rolle entsteht nur auf einer eigenen Seite mit Vorschau. Beziehungen entstehen nur auf „Familien übernehmen“ und nur nach Bestätigung.
- Beziehungen gelten für alle Organisationen einer Installation und haben kein Beginn- oder Enddatum.
- Der Vergleich rechnet Mitgliedsbeitrag nicht nach. Er zeigt nur, was dort gespeichert ist.
- Sie liest nur aktive Rollen mit Beitrag und Beitragszeitraum in der aktuellen Organisation.
- Sie erkennt Alters- und Familienrollen wie Mitgliedsbeitrag am Namen. Ist dort das Präfix für Familienrollen leer, hält sie alle Rollen für Familien und weist darauf hin.
- Die Rollenprüfungen (Pflicht und Ausschluss) stellst du in den Einstellungen von Finanzen neu ein. Statt einzelner Paare gibt es dort eine Gruppe von Rollen, von denen nur eine erlaubt ist.
- Beitragstexte, Mandate, Rechnungen und SEPA-Daten werden nicht übernommen.
