# Umstieg von Mitgliedsbeitrag auf Finanzen

[English](MIGRATION.md) · **Deutsch**

Stand 01.01.2027, Finanzen 0.4.80-dev.1. Verglichen mit dem Quellcode von Mitgliedsbeitrag 6.1.0, 7.0.0-beta.5 und dem Stand für 7.0.0 vom 01.01.2027, der noch nicht veröffentlicht ist. Alle Namen und Beträge sind erfunden.

[Das Wichtigste zuerst](#das-wichtigste-zuerst) · [Der Assistent](#der-assistent) · [Mitgliedsbeitrag 6 und 7](#mitgliedsbeitrag-6-und-7) · [Später umsteigen](#später-umsteigen) · [Welche Rolle wird was?](#was-wird-aus-welcher-rolle) · [Abweichungen](#warum-beträge-abweichen-können) · [Grenzen](#grenzen-der-vorschläge)

## Das Wichtigste zuerst

**Heute muss ein Verein nichts tun.** Finanzen ist noch nicht für den Produktivbetrieb freigegeben. Probiere den Umstieg nur in einer Testkopie aus.

- Beide Plugins dürfen nebeneinander installiert sein. Bis zum Umschalten bleibt Mitgliedsbeitrag zuständig, nur dort wird eingezogen.
- Finanzen ändert bis zum letzten Schritt keine Daten von Mitgliedsbeitrag. Erst dort wird etwas gelöscht, und nur nach Bestätigung.
- IBAN, Kontoinhaber und Mandate muss niemand kopieren. Beide Plugins benutzen dieselben Profilfelder. Solange Mitgliedsbeitrag einzieht, wirken Änderungen in Finanzen dort sofort mit.
- **Entferne Mitgliedsbeitrag erst, wenn der Assistent es empfiehlt**, und benutze nicht seine Seite „Deinstallation“. Vor Version 7.0.0 kann beides Bankdaten und Mandate löschen, siehe [Mitgliedsbeitrag 6 und 7](#mitgliedsbeitrag-6-und-7).

## Der Assistent

„Umstieg von Mitgliedsbeitrag“ steht in Finanzen hinter dem Zahnrad. Solange der Umstieg läuft, weist auch die Startseite darauf hin. Öffnen kann ihn nur ein Administrator.

- Der Assistent hat sechs Schritte. Der Stand wird **je Organisation** gespeichert, du kannst jederzeit unterbrechen.
- Ein Schritt nach dem anderen wird frei. Mit „Schritt abschließen“ geht es weiter, dafür müssen alle Haken gesetzt sein. Schritt 6 endet mit dem Löschen.
- Schritte 2 bis 4 gelten von selbst als erledigt, wenn es dort nichts zu tun gibt.
- Die Seiten hinter den Schritten 3 bis 6 zeigen oben zum Beispiel „Schritt 3 von 6 · Tarife und Familien“ und unten „Zurück“ und „Weiter“. „Weiter“ ist hervorgehoben, sobald auf der Seite nichts mehr offen ist. Einen Schritt schließt „Weiter“ nie ab, das geht nur in der Übersicht. Die Seite „Gemeinsame Rolle anlegen“ und die Löschliste haben nur „Zurück“.

**Bis Schritt 5 abgeschlossen und Mitgliedsbeitrag 7 deaktiviert ist, ist der Einzug in Finanzen gesperrt**, auch für Administratoren. Neue Einzüge, SEPA-Dateien und Vorabinformationen sind dann nicht möglich. Finanzen meldet:

> Der Einzug mit Finanzen ist gesperrt, bis im Umstieg der Schritt „Umschalten“ abgeschlossen und Mitgliedsbeitrag hier deaktiviert ist. Sonst könnten beide Plugins dieselben Beiträge einziehen.

Auch Mitgliedsnummern vergibt Finanzen so lange nicht automatisch. Beides gilt nur, wo es Daten von Mitgliedsbeitrag gibt. Wird Version 7 vor dem Ende von Schritt 6 wieder aktiviert, greift die Sperre erneut.

### Vor dem ersten Schritt: frühere Beiträge sichern

Mitgliedsbeitrag 6 und 7 speichert je Person nur **einen** Beitrag und **ein** Bezahlt-Datum. Neue Werte ersetzen die alten. Finanzen kann deshalb nur diesen letzten Stand übernehmen, keine früheren Jahre.

- [ ] Eine Sicherung der Datenbank und der Dateien machen. Sie und alte Exporte aus Mitgliedsbeitrag aufheben.
- [ ] Wer frühere Beiträge braucht, sieht **vor Schritt 6** in der Änderungshistorie von Admidio nach. Im Profil der Person führt „Änderungshistorie“ dorthin. Zu Beitrag und Bezahlt-Datum stehen dort Zeitpunkt, „Vorheriger Wert“ und „Neuer Wert“, aber nicht das Beitragsjahr.

Grenzen der Änderungshistorie, geprüft am Code von Admidio 6.0.0 Beta 3 und 6.1-dev:

- **Sind die Profilfelder gelöscht, zeigt Admidio ihre Einträge nicht mehr an**, auch Administratoren nicht. Das gilt nach Schritt 6 und nach der Seite „Deinstallation“ von Mitgliedsbeitrag. In der Datenbank bleiben die Einträge stehen.
- Sie enthält nur Änderungen aus der Zeit, in der sie eingeschaltet war. In einer neuen Installation ist sie für Profildaten eingeschaltet. Wer von Admidio 4 kommt, behält die damalige Einstellung. Sie steht unter Administration → Einstellungen → „Änderungshistorie“.
- Ist dort eine „Aufbewahrungsdauer der Änderungshistorie (Tage)“ eingetragen, löscht Admidio ältere Einträge.
- War in Mitgliedsbeitrag „Änderungsprotokoll aussetzen“ eingeschaltet, fehlen zum Beispiel Neuberechnungen und eingetragene Zahlungen.
- Die Seite zeigt zunächst nur die letzten 365 Tage, wenn der Verein das nicht geändert hat. Für ältere Einträge den Zeitraum erweitern.
- Sehen können sie Administratoren und wer das Profil der Person bearbeiten darf. Ein Verein kann sie auf Administratoren beschränken.

### 1. Vorbereiten

Zu bestätigen:

- [ ] „Es gibt eine aktuelle Sicherung der Datenbank und der Dateien von Admidio.“
- [ ] „Der letzte Einzug mit Mitgliedsbeitrag ist abgeschlossen, alle Zahlungen sind dort eingetragen.“

Vorher zu empfehlen:

- In Mitgliedsbeitrag unter Extras die „Prüfungen“ ausführen und Fehler beheben.
- Die gespeicherten Beiträge aktualisieren, weil Schritt 4 sie vergleicht. Am besten in einer **Testkopie** die „Neuberechnung“ mit dem Modus „Überschreiben“ ausführen und speichern, danach die Individualbeiträge. „nicht bezahlt“ und die Rollenauswahl leer lassen, sonst fehlen Mitglieder. **Im laufenden Verein nicht nur für den Vergleich neu berechnen**, das überschreibt die gespeicherten Beiträge.

### 2. Einstellungen

Der Assistent zeigt sechs Werte: „Stichtag für das Alter“, „Stichtag um Monate verschieben“, „Mindestbetrag“, „Auf ganze Beträge abrunden“, „Beitrittsdatum“ und „Format der Mitgliedsnummer“.

- [ ] „Werte übernehmen“ speichert alles, was eindeutig ist. War alles eindeutig, ist der Schritt damit erledigt.
- [ ] Steht bei einem Wert „bitte prüfen“, trägst du ihn selbst in den Einstellungen von Finanzen ein. Danach bestätigst du: „Ich habe die übrigen Werte geprüft und in den Einstellungen von Finanzen eingetragen.“

Gut zu wissen:

- Mitgliedsbeitrag zählt das Alter am 31.12. des **vergangenen** Jahres. In Finanzen heißt das: Stichtag „31. Dezember“, verschoben um -12 Monate. Einen Versatz aus Mitgliedsbeitrag rechnet der Assistent ein.
- „mit dem bisherigen Format beginnt die Zählung wieder bei 1“ heißt: Keine vorhandene Mitgliedsnummer passt zum Format.
- Leere Beitrittsdaten kannst du unter Finanzen → Zahnrad → „Familien und Beitritt“ gesammelt nachtragen. Ohne Datum rechnet Mitgliedsbeitrag das volle Jahr, Finanzen nimmt den Beginn der Rolle.
- Trage das Geburtsdatum bei allen ein, für die ein Tarif mit Altersgrenze oder eine Staffel gilt.

### 3. Tarife und Familien

Zuerst „Familien übernehmen“, dann „Vorschläge für Tarife“.

**Familien übernehmen**

- [ ] Fehlt die Beziehung zum Zahler, zuerst den Typ „Beitragszahler“ auswählen oder anlegen. Die Seite führt dorthin.
- [ ] Unter „Eindeutig“ die Liste durchsehen und „Ausgewählte Familien verknüpfen“. Achte auf Rollen, in denen zwei Familien stehen. Das erkennt die Seite nur an mehreren Leitern.
- [ ] „Bitte bestätigen“ und „Zahler wählen“ einzeln durchgehen.
- [ ] Unter „Erst klären“ widersprechen sich die Daten. Dort die Rollen oder Beziehungen im Profil korrigieren.
- [ ] Stimmt etwas nicht, unter „Bisherige Übernahmen“ auf „Zurücknehmen“ gehen. Gelöscht werden nur die Beziehungen, die dabei angelegt wurden.

Beispiel: In der Rolle „Fam100 Muster“ sind Anna (Leiterin), Tom und Mia. Die Seite trägt bei Tom und Mia „Beitragszahler: Anna“ ein, bei Anna nichts.

**Vorschläge für Tarife**

- [ ] Passende Tarife ankreuzen und „Ausgewählte Tarife anlegen“. Die [Tabelle weiter unten](#was-wird-aus-welcher-rolle) erklärt die Arten.
- [ ] Bei mehreren Familienrollen „Gemeinsame Rolle anlegen“ öffnen, die Liste prüfen und „Rolle und Tarif anlegen“. Aufgenommen werden nur die Zahler, mit dem bisherigen Beginn ihrer Mitgliedschaft. Vorher muss für alle diese Familien feststehen, wer zahlt.

Beiträge und Zeiträume in den alten Rollen stehen lassen, und die alten Familienrollen bis zum Ende des Umstiegs behalten. Der Schritt lässt sich abschließen, sobald es mindestens einen Tarif gibt. Bleibt etwas offen, bestätigst du bewusst: „Tarife und Familien sind vollständig. Was noch offen ist, wird nicht gebraucht.“

### 4. Vergleichen

- [ ] „Vergleich mit Mitgliedsbeitrag“ öffnen. Verglichen werden die Beiträge, die Mitgliedsbeitrag zuletzt im Profil gespeichert hat, mit denen aus Finanzen. In der Übersicht lässt sich auch das Jahr davor oder danach wählen. Nimm das Jahr, für das Mitgliedsbeitrag zuletzt gerechnet hat. Mitgliedsbeitrag speichert den Beitrag ohne Jahr, deshalb kann die Seite das nicht prüfen. Sie warnt, wenn es nicht das laufende Jahr ist.
- [ ] Jede Zeile unter „Offen“ klären. Ist der Unterschied richtig, den Grund eintragen und speichern. Dann steht sie unter „Erklärt“.
- [ ] Bestätigen: „Die Beiträge stimmen überein oder die Abweichungen sind erklärt.“

Solange Abweichungen ohne Erklärung übrig sind, lässt sich der Schritt nicht abschließen. Das verglichene Jahr gilt auch für Schritt 5.

| Zahler | Mitgliedsbeitrag | Finanzen | Erklärung | Gruppe |
| --- | --- | --- | --- | --- |
| Muster, Anna | 260 € | 260 € | | Gleich |
| Beispiel, Bernd | – | 24 € | Im Juni ausgetreten, siehe [unten](#warum-beträge-abweichen-können) | Erklärt |

### 5. Umschalten

Lass vorher den Vorstand zustimmen. Dann der Reihe nach:

- [ ] Unter Finanzen → Zahnrad → Module „Zahlungen“ einschalten, sonst lassen sich bezahlte Beiträge nicht übernehmen.
- [ ] Die „Beitragsvorschau“ öffnen, Hinweise klären und mit „Weiter“ zum „Beitragslauf“. Dort „Beiträge speichern“.
- [ ] „Bezahlte Beiträge übernehmen“ öffnen. Alles unter „Passt genau“ muss übernommen sein, bevor sich der Schritt abschließen lässt. „Bitte prüfen“ einzeln ansehen. Was dort und unter „Noch nicht möglich“ übrig bleibt, gilt in Finanzen als offen. Eine Übernahme lässt sich zurücknehmen, solange es zu keiner ihrer Zahlungen eine Rückbuchung gibt.
- [ ] Unter „Beiträge“ prüfen, ob die Summe der offenen Beiträge stimmt.
- [ ] Version 7: Mitgliedsbeitrag unter Administration → Erweiterungen **deaktivieren, aber noch nicht entfernen**. Bei Version 6 entfällt das.
- [ ] Bestätigen: „Ab jetzt berechnet und kassiert nur noch Finanzen. Die Liste der offenen Beiträge ist geprüft.“

Danach ist Finanzen zuständig und der Einzug frei. Vor dem ersten echten Einzug:

- [ ] Das Modul „Lastschrift“ einschalten und unter „Kontodaten und Mandate“ die Gruppe „Unvollständig“ durchgehen.
- [ ] Eine Testdatei von der Bank prüfen lassen. Wegen der Sperre lässt sie sich erst jetzt erstellen, oder vorher in einer Testkopie, in der schon umgeschaltet ist. Angenommen hat eine Datei aus Finanzen bisher noch keine Bank.
- [ ] Den E-Mail-Text der Vorabinformation von Hand übertragen. Platzhalter für Anschrift, Telefon, Geburtstag, Bank und Mitgliedsnummer gibt es in Finanzen nicht.

### 6. Umstieg abschließen

Dieser Schritt hat Zeit. Finanzen lässt sich schon normal benutzen.

- [ ] Mitgliedsbeitrag entfernen, aber nur so, wie es der Assistent sagt, siehe [Mitgliedsbeitrag 6 und 7](#mitgliedsbeitrag-6-und-7). Entfernen gilt für alle Organisationen. Nennt der Assistent andere Organisationen, die Mitgliedsbeitrag noch brauchen, muss zuerst dort umgeschaltet werden.
- [ ] „Anzeigen, was gelöscht wird“ öffnen und die Liste prüfen.
- [ ] „Ich habe eine Sicherung und möchte diese Daten endgültig löschen.“ ankreuzen und „Endgültig löschen“. Die Daten lassen sich danach nur aus einer Sicherung wiederherstellen.

| Wird gelöscht, nur in dieser Organisation | Bleibt immer |
| --- | --- |
| Einstellungen und E-Mail-Texte von Mitgliedsbeitrag | IBAN, BIC und Bank |
| Rolle für den Zugriff auf Mitgliedsbeitrag, außer sie wird noch gebraucht | Kontoinhaber mit Anschrift und E-Mail |
| Menüeintrag von Mitgliedsbeitrag | alle Mandatsfelder |
| Profilfelder Beitrag, Beitragstext, Bezahlt und Fälligkeit, außer Finanzen benutzt sie | Mitgliedsnummer und Beitrittsdatum |

## Mitgliedsbeitrag 6 und 7

| | Version 6 | Version 7 |
| --- | --- | --- |
| Läuft mit | Admidio 5. Unter Admidio 6 wird sie nur noch aufgelistet und nicht mehr ausgeführt. | Admidio 6 |
| Schritt 5 | Nichts zu deaktivieren | Unter Administration → Erweiterungen deaktivieren |
| Schritt 6 | Unter Administration → Erweiterungen entfernen. Admidio 6 löscht dabei nur den Ordner, auch wenn die Rückfrage alle Daten nennt. | Wenn nötig auf 7.0.0 aktualisieren. Entfernen, sobald der Assistent es empfiehlt |
| Seite „Deinstallation“ | **Nie benutzen**, sie löscht Bankdaten und Mandate | Vor 7.0.0 **nie benutzen**. Ab 7.0.0 deaktiviert sie nur, wird aber nicht gebraucht |

**Was die Seite „Deinstallation“ löscht:** In 6.1.0 und 7.0.0-beta.5 löscht sie die Profilfelder mit Mandaten, Mitgliedsnummer und Beitrittsdatum der Organisation und alle Einstellungen dort. IBAN, BIC, Bank und Kontoinhaber löscht sie auch, sobald keine andere Organisation das Plugin mehr eingerichtet hat. Vor dieser Seite warnt der Assistent bei jeder Version, die noch löscht.

**Was das Entfernen von Version 7 löscht:** Ab 7.0.0 nichts, solange Finanzen installiert ist. Profilfelder, Einstellungen, E-Mail-Texte und Zugriffsrollen bleiben in allen Organisationen stehen, bis Schritt 6 aufräumt ([PR 217](https://github.com/rmbinder/Mitgliedsbeitrag/pull/217)). 7.0.0-beta.5 löscht das alles noch. Ohne Finanzen löscht jede Version 7 alles.

**Du hast noch eine Beta von Version 7?** Aktualisiere sie vor dem Entfernen auf 7.0.0. Der Assistent prüft den Programmcode der installierten Version. Solange sie Daten löschen würde, zeigt er „Lass Mitgliedsbeitrag vorerst installiert und nur deaktiviert.“ Schritt 6 wartet dann, Finanzen ist trotzdem normal nutzbar.

**Du benutzt noch Admidio 5?** Finanzen braucht Admidio 6. Schließe den letzten Einzug ab und berechne die Beiträge ein letztes Mal, solange Version 6 noch läuft. Danach Admidio aktualisieren und Finanzen installieren. Version 7 ist für den Umstieg nicht nötig, weil der Assistent die gespeicherten Daten liest.

## Später umsteigen

**Heute:** Der Assistent gehört zu Finanzen. Eine Version 1.0 gibt es noch nicht.

**Geplant:**

- Den Assistenten gibt es in der ganzen Reihe 1.x.
- Ab 2.0 fällt er weg. Finanzen erkennt dann nur noch, dass es Daten von Mitgliedsbeitrag gibt, verweist auf 1.x und sperrt den Einzug, solange nicht umgeschaltet ist.

Wer erst nach 2.0 umsteigt, geht so vor:

1. Die letzte Version 1.x von Finanzen installieren.
2. Den Assistenten in jeder betroffenen Organisation durchgehen und den Umstieg abschließen.
3. Erst dann auf 2.0 oder neuer aktualisieren.

Entferne Mitgliedsbeitrag bis dahin nicht, sonst fehlen die Daten für den Umstieg.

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
| Jemand aus einer Familienrolle tritt im Jahr aus, Beitrag monatlich, vierteljährlich oder halbjährlich | Ab 7.0.0 zählt der Austritt des Zahlers, vorher der des letzten Mitglieds der Rolle ([PR 218](https://github.com/rmbinder/Mitgliedsbeitrag/pull/218)). | Jeder Tarif zählt für die Monate, in denen er gilt. |
| Familie ohne Leiter und ohne IBAN | Ab 7.0.0 zahlt das erste Mitglied der Rolle, vorher das letzte. | Du wählst den Zahler unter „Familien übernehmen“. |
| Eintritt später im Jahr | Erscheint erst ab dem Eintritt. | Steht schon vorher in der Vorschau. |
| Einmaliger Beitrag | Bei jeder Neuberechnung, solange die Person in der Rolle ist. | Nur im Eintrittsjahr. |
| Kein Beitrittsdatum | Volles Jahr. | Beginn der Rolle. |
| Neue gemeinsame Rolle ohne Beitrittsdatum | – | Zählt ab dem Beginn der neuen Rolle. Deshalb den alten Beginn übernehmen. |
| Multiplikator gilt nur einen Teil des Jahres | Wirkt auf den ganzen Beitrag. | Wirkt nur in den Monaten, in denen jemand die Rolle hat. |
| Individualbeiträge | Eigener Schritt mit eigenem Mindestbetrag und Abrunden, ohne Zuordnung zum Zahler der Familie. | Eine gemeinsame Rechnung je Zahler. |

## Grenzen der Vorschläge

- Der Assistent legt Tarife nur nach Bestätigung an, vorhandene ändert er nicht. Eine gemeinsame Rolle entsteht nur auf einer eigenen Seite mit Vorschau. Beziehungen entstehen nur auf „Familien übernehmen“ und nur nach Bestätigung.
- Beziehungen gelten für alle Organisationen einer Installation und haben kein Beginn- oder Enddatum.
- Der Assistent liest nur aktive Rollen mit Beitrag und Beitragszeitraum in der aktuellen Organisation.
- Der Assistent erkennt Alters- und Familienrollen wie Mitgliedsbeitrag am Namen. Ist dort das Präfix für Familienrollen leer, hält er alle Rollen für Familien und weist darauf hin.
- Die Rollenprüfungen (Pflicht und Ausschluss) stellst du in den Einstellungen von Finanzen neu ein. Statt einzelner Paare gibt es dort eine Gruppe von Rollen, von denen nur eine erlaubt ist.
- Der Vergleich rechnet Mitgliedsbeitrag nicht nach. Er zeigt nur, was dort gespeichert ist.
- Beitragstexte, Rechnungen und Texte für E-Mails werden nicht übernommen. Bankdaten und Mandate stehen schon in den gemeinsamen Profilfeldern.
