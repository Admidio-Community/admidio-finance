# Übernahmeplan: Kassenbuch in Finanzen

Version 0.4, 29.12.2026. Etappe 1 (Seite „Module“) ist mit Finanzen 0.4.40-dev.1 gebaut, Etappe 2 (Haushaltsjahr) mit 0.4.41-dev.1, Etappe 3 (Konten) mit 0.4.42-dev.1, der erste Teil von Etappe 4 (Buchungen) mit 0.4.43-dev.1, die Belege mit 0.4.44-dev.1, Umbuchungen und Kassensturz mit 0.4.45-dev.1, Etappe 5 (Zahlungen verbinden) mit 0.4.46-dev.1, der erste Teil von Etappe 6 (Kontoauszüge) mit 0.4.48-dev.1, die Zuordnung zu Beiträgen mit 0.4.49-dev.1, Regeln und Löschfrist mit 0.4.50-dev.1, Etappe 7 (Kassenprüfung, Jahresabschluss, Vertretung) mit 0.4.51-dev.1 bis 0.4.53-dev.1, aus Etappe 8 der Kassenbericht mit 0.4.54-dev.1, der Bericht der Kassenprüfung mit 0.4.55-dev.1, das Prüfer-Paket mit 0.4.56-dev.1 der Briefkopf mit 0.4.57-dev.1 und die Übersicht als Startseite mit 0.4.58-dev.1, der erste Teil von Etappe 9 (Unterorganisationen getrennt, gemeinsam oder ohne Nutzung) mit 0.4.59-dev.1, der zweite Teil (eigene Barkassen mit Kassenabrechnung) mit 0.4.60-dev.1, aus Etappe 10 die offenen Posten und wiederkehrenden Buchungen mit 0.4.61-dev.1 und die Auslagen mit 0.4.62-dev.1, Etappe 11 (Spenden) mit 0.4.63-dev.1, Etappe 12 (Umsatzsteuer und DATEV) mit 0.4.64-dev.1. Offen ist aus Etappe 7 das verschlüsselte Übergabe-Paket. Eine DATEV-Datei muss noch von einem Steuerbüro eingelesen werden. Für den Produktivbetrieb ist nichts freigegeben. Der Plan sagt auch nicht zu, dass die Buchführung damit steuerlich oder rechtlich in Ordnung ist. Das kann nur die Steuerberatung beurteilen.

Neu in 0.4: Am 29.12.2026 wurde entschieden, dass „Festschreibung aufheben“, „Zurücksetzen“ und „Sicherung einspielen“ entfallen (K-E3) und dass bei Teilzahlungen zuerst der Anteil des Dachverbands als bezahlt gilt (K-E4). Etappe 4 ist geteilt: Buchungen, Storno, Nummern, Prüfsummen, Protokoll, Kategorien und Monatsabschluss sind gebaut. Belege kamen mit 0.4.44-dev.1 dazu. „Kein Beleg nötig, weil“, Umbuchungen, Kassensturz und Export der Liste kamen mit 0.4.45-dev.1 dazu. Eigene Belegnummern kamen mit 0.4.47-dev.1 dazu. Kategorien und Kostenstellen stehen in einer gemeinsamen Tabelle `cash_labels`, weil sie sich nur in der Art unterscheiden. Eigene Regeln und die Frist für Namen kamen mit 0.4.50-dev.1 dazu, damit ist Etappe 6 fertig. Vorschläge kommen bisher aus der letzten Buchung für dieselbe Gegenseite, eine eigene Tabelle dafür gibt es nicht. Die Datei selbst wird nicht aufbewahrt, nur ihre Umsätze und Kontostände.

Neu in 0.3: Die Reihenfolge der Etappen (K-E1) und der einstellbare Zeitpunkt der Festschreibung (K-E2) sind seit dem 29.12.2026 entschieden. Abschnitt 5 beschreibt die Seite „Module“, wie sie gebaut ist.

Neu in 0.2: Der Zeitpunkt der Festschreibung ist als Einstellung vorgeschlagen (Abschnitt 7, K-E2). Es heißt überall „Dachverband“ statt des Namens eines bestimmten Verbands.

Grundlage, alles nur gelesen und nicht im Betrieb geprüft:

| Was | Stand |
| --- | --- |
| Finanzen | 0.4.39-dev.1, `3851351` |
| Bisheriges Kassenbuch | 1.0.0, unveröffentlicht, mit Handbuch |
| Veranstaltungsplanung | 1.0.0 |
| Admidio | 6.1.0 Beta 1, `07a4259` |

Mit **(F)** markierte Punkte wurden am 28. oder 29.12.2026 festgelegt. Alles andere ist Vorschlag. Alle Beispiele sind erfunden.

## 1. Das Wichtigste

- Das Kassenbuch wird ein **zuschaltbarer Bereich von Finanzen** und kein eigenes Plugin mehr. (F)
- Übernommen werden die **Regeln und Abläufe** des bisherigen Kassenbuchs, aber nicht sein technischer Aufbau. Dort liegt jede Buchung als änderbarer Textblock in der Datenbank, und der größte Teil der Logik läuft im Browser. Revisionssicherheit lässt sich darauf nicht aufsetzen.
- **Zuerst kommt die Seite „Module“.** Jeder Verein schaltet dort nur ein, was er braucht. (F)
- **Geld wird nur einmal erfasst.** Zahlungen und Buchungen hängen zusammen, statt nebeneinander zu stehen. (F)
- Es sind **zwölf Etappen**. Jede endet mit einer lauffähigen Version, Tests und einem Testpaket. Nach Etappe 5 ist das Kassenbuch zum ersten Mal im Kleinen benutzbar, nach Etappe 8 ersetzt es das bisherige.

## 2. Leitplanken

1. **Finanzen und Mitgliedsantrag laufen unabhängig voneinander.** (F) Verbunden sind sie nur über die vorhandenen Hooks `declarationofmembership_*`. Kein Bereich des Kassenbuchs darf den Antrag voraussetzen.
2. **Ein ausgeschalteter Bereich stört nicht.** Finanzen ohne Kassenbuch verhält sich wie heute.
3. **So wenig Code wie möglich.** (F) Vor jeder neuen Klasse wird geprüft, ob Admidio oder Finanzen das schon kann (Abschnitt 4).
4. **Festgeschriebenes wird nie geändert.** (F) Korrigiert wird durch Storno und neue Buchung. Einstellbar ist nur, wann festgeschrieben wird.
5. **Sicherheit gehört zu jeder Etappe** und wird nicht nachgerüstet. (F)
6. PostgreSQL und MariaDB, hell und dunkel, Handy zuerst, Deutsch (Du und Sie) und Englisch.
7. Mitgliedsbeitrag und das bisherige Kassenbuch bleiben unverändert.

## 3. Drei Zeiträume sauber trennen

| Begriff | Wofür | Wo eingestellt |
| --- | --- | --- |
| **Beitragsjahr** | Für welches Jahr ein Beitrag geschuldet ist | bleibt das Kalenderjahr |
| **Haushaltsjahr** | Welche Buchungen in Kassenbericht und Abschluss zählen | neu, je Organisation: erster Monat des Haushaltsjahres, Vorgabe Januar |
| **Stichtag für das Alter** | Welcher Tarif gilt | vorhanden (`finance_age_key_date`) |

Ein Beitrag für 2027, der am 28.12.2026 eingeht, erfüllt das Beitragsjahr 2027 und zählt im Haushaltsjahr 2026. So wurde es am 28.12.2026 festgelegt.

Seit 0.4.41-dev.1 gibt es dafür eine einzige Klasse `FinancialYear`, die alle Listen und Berichte benutzen. Ein abweichendes Haushaltsjahr heißt „2026-2027“. Solange es keine Buchungen gibt, lässt sich der erste Monat frei ändern. Ab Etappe 4 ist die Umstellung nur zu Beginn eines noch nicht begonnenen Haushaltsjahres möglich, damit keine Lücke und keine Überschneidung entsteht. Ob ein abweichendes Jahr steuerlich zulässig ist, klärt der Verein.

## 4. Was übernommen und was neu gebaut wird

### Aus dem bisherigen Kassenbuch

| Funktion | Entscheidung | Bemerkung |
| --- | --- | --- |
| Konten, Barkassen, Kassensturz, Höchstbestand, keine negative Kasse | Regeln übernehmen | Die Grenze von 10 Barkassen entfällt. (F: beliebig viele Konten) |
| Umbuchungen zwischen Konten, „unterwegs“, „Erhalt bestätigen“ | Regeln übernehmen | beide Seiten einer Umbuchung werden verknüpft |
| Splitbuchungen, Belegnummern nach eigenem Muster, „Kein Beleg nötig, weil“ | Regeln übernehmen | Nummern vergibt nur noch der Server |
| Kostenstellen mit steuerlichem Bereich | Regeln übernehmen | dazu Kategorien, siehe Etappe 4 |
| Import CSV und camt.053, Dublettenprüfung, gelernte Zuordnung | Regeln übernehmen, auf dem Server neu | bisher liest der Browser die Dateien |
| Belege hochladen, Fotos vom Handy | Prüfcode weitgehend übernehmen | zufällige Dateinamen, Typprüfung und SHA-256 gibt es schon |
| Kontoauszüge mit Lückenprüfung | übernehmen | |
| Kassenprüfung mit Haken, Rückfragen, Stichprobe | übernehmen | |
| Jahresabschluss und Vortrag | übernehmen | |
| Berichte, Prüfer-Paket, Berichtsvorlage mit Logo | übernehmen | PDF über die Bibliothek von Admidio, soweit sie reicht |
| Vertretung und Übergabe des Amtes | übernehmen | |
| Beiträge mit Soll und Rückstand | **entfällt** | kann der Kern von Finanzen besser |
| „Bezahlt“-Datum in Mitgliedsbeitrag eintragen | **entfällt** | nur bei getrennten Plugins nötig |
| Aufteilen einer Sammellastschrift mit der SEPA-Datei | **entfällt** für eigene Einzüge | Finanzen kennt seine Einzüge selbst |
| Festschreibung aufheben | **entfällt** | widerspricht der Revisionssicherheit |
| Alles zurücksetzen, Sicherung einspielen | **entfällt** | würde festgeschriebene Buchungen ersetzen. Sicherung über die Datenbanksicherung, dazu ein Exportpaket |
| Oberfläche (`app.js`, 235 KB) und Texttabelle (`texte.php`) | **entfällt** | neu mit Smarty-Vorlagen und Sprachdateien wie in Finanzen |

Bekannte Schwächen des bisherigen Kassenbuchs (zum Beispiel gelernte Zuordnungen mit Klarnamen ohne Löschfrist, zu viele Daten für Leserollen) werden dadurch nicht mitgeschleppt. Jede Etappe prüft die Punkte, die zu ihr gehören.

### Was es in Finanzen und Admidio schon gibt

| Gebraucht | Vorhanden |
| --- | --- |
| Beträge rechnen und lesen | `Calculation\Decimal` |
| CSV und Excel mit Formelschutz | `Export\Table` |
| Jahre schließen und öffnen mit Protokoll | `YearService`, wird um die Art des Zeitraums erweitert |
| Aufbewahrungsfrist und bestätigtes Löschen | `RetentionService` |
| E-Mails mit Vorlage | `MailService`, `MailText` |
| IBAN prüfen und kürzen | `DirectDebit\Iban` |
| Formulare mit CSRF-Schutz, Rollenauswahl, Einstellungen | Admidio |
| PDF, Excel, ZIP | Bibliotheken, die Admidio mitbringt |

## 5. Seite „Module“ (Etappe 1)

Administratoren finden sie in Finanzen hinter dem Zahnrad. Jeder Bereich steht dort mit einem Satz Erklärung, einem Schalter und dem, was er voraussetzt.

| Bereich | Braucht | Vorgabe bei neuer Installation |
| --- | --- | --- |
| Kern: Tarife, Beiträge, Mitgliedsnummern | – | immer an |
| Zahlungen | Kern | aus |
| Lastschrift | Zahlungen | aus |
| Zahlungsaufforderungen | Zahlungen | aus |
| Verbände | Kern | aus |
| Kassenbuch: Konten, Buchungen, Belege | – | aus |
| – Import und Kontoauszüge | Kassenbuch | aus |
| – Kassenprüfung und Abschluss | Kassenbuch | aus |
| – Unterorganisationen | Kassenbuch, Unterorganisation vorhanden | aus |
| – Offene Posten und Auslagen, Wiederkehrendes, Spenden, Umsatzsteuer, DATEV | Kassenbuch | aus |

- **Abhängigkeiten sind sichtbar.** Wer „Lastschrift“ einschaltet, schaltet „Zahlungen“ gleich mit ein. Wer „Zahlungen“ ausschaltet, schaltet auch alles aus, was sie braucht. Gespeichert wird erst mit dem Knopf, und der Server prüft die Auswahl noch einmal.
- **Ausgeschaltet heißt unsichtbar.** Menü, Knöpfe und Seiten sind weg, und auch der direkte Aufruf der Adresse wird abgelehnt. Die Daten bleiben erhalten.
- **Bestehende Installationen verlieren nichts.** Beim Update bleibt eingeschaltet, was schon Daten enthält oder eingeschaltet war.
- Die Schalter für Lastschrift und Zahlungsaufforderungen gibt es schon. Sie ziehen auf die neue Seite um, damit es keine zweite Stelle gibt.
- **Exporte sind kein eigener Bereich.** Jede Liste gehört zu der Seite, auf der sie steht, und verschwindet mit ihr.
- Das Kassenbuch braucht den Bereich „Zahlungen“ nicht. Ein Verein kann es auch nur als Kasse nutzen.

## 6. Datenmodell (Skizze)

Alle Tabellen beginnen mit `%PREFIX%_finance_`, führen die Organisation und sind relational. Texte als JSON gibt es nur, wo nie gefiltert oder gerechnet wird. Namen und Spalten sind vorläufig.

| Tabelle | Inhalt | Etappe |
| --- | --- | --- |
| `cash_accounts` | Konto: Name, Art (Bank, Barkasse, Rücklage, Sonstiges), IBAN, Anfangsbestand mit Datum, Zweckbindung, Höchstbestand, Vorgabe für Beiträge, ausgeblendet. Das Feld für eine Veranstaltung kommt erst mit der Anbindung | 3, gebaut |
| `cash_account_roles` | Rolle, Konto, Recht (sehen, buchen). Wirkt ab Etappe 4 | 3, gebaut |
| `cash_labels` | Kostenstelle mit steuerlichem Bereich oder Kategorie mit Einnahme, Ausgabe oder durchlaufend, später Steuersatz und DATEV-Konto | 4, gebaut |
| `entries` | Buchung: Konto, Datum, Betrag, Gegenseite, Zweck, Status (Entwurf, gebucht, festgeschrieben, ungültig), laufende Nummer, Haushaltsjahr, wer und wann, Verweis auf Storno und Umbuchung, Prüfsumme | 4 |
| `entry_lines` | Teile einer Buchung: Betrag, Kostenstelle, Kategorie, Belegnummer, Verband, später Steuer | 4 |
| `receipts`, `entry_receipts` | Beleg: Name, Typ, Größe, SHA-256, wer und wann. Zuordnung zu Buchungen | 4 |
| `log` | Änderungsspur, wird nur ergänzt | 4 |
| `statements`, `statement_lines` | Kontoauszug und einzelne Umsätze der Bank | 6 |
| `assignment_rules` | Regeln und gelernte Zuordnungen, mit Löschfrist | 6 |
| keine eigene | Kassenprüfung, Haken, Rückfragen: Ereignisse im Protokoll `cash_log`, das nie geändert wird (seit 0.4.51) | 7 |
| `settlements` | Kassenabrechnung einer Unterorganisation | 9 |
| `open_items`, `recurring`, `donations` | Extras | 10 bis 12 |

Dazu kommen zwei Erweiterungen vorhandener Tabellen:

- `finance_payments` bekommt einen Verweis auf den Teil der Buchung, zu dem die Zahlung gehört. Viele Zahlungen können auf einen Teil zeigen, zum Beispiel bei einer Sammellastschrift.
- `finance_year_log` unterscheidet künftig Beitragsjahr und Haushaltsjahr.

Beträge werden wie bisher als `decimal(12,2)` gespeichert und in Cent gerechnet.

## 7. Revisionssicherheit

**Ablauf einer Buchung**

1. **Entwurf:** frei änderbar, ohne Nummer. Dazu gehören auch Vorschläge aus dem Import. Ein verworfener Entwurf hinterlässt einen Eintrag im Protokoll.
2. **Buchen** vergibt die nächste laufende Nummer und speichert Zeitpunkt und Person.
3. **Festschreiben** bildet die Prüfsumme und sperrt die Buchung. Je nach Einstellung geschieht das sofort oder beim Abschluss des Monats.
4. **Korrigieren** einer festgeschriebenen Buchung legt eine Stornobuchung und einen neuen Entwurf mit den alten Werten an. Für den Anwender ist das ein Knopf. Die Storno-Buchung nennt den Grund und verweist auf das Original.

**Was einstellbar ist und was nicht (entschieden 29.12.2026, K-E2)**

| Einstellung | Bedeutung |
| --- | --- |
| **Sofort** (Vorgabe) | Mit dem Buchen ist die Buchung fest. |
| **Beim Monatsabschluss** | Bis zum Abschluss des Monats lässt sich eine Buchung noch ändern oder als ungültig kennzeichnen. Die Nummer bleibt vergeben, und jede Änderung steht mit altem und neuem Wert im Protokoll. |

- Das Protokoll, die lückenlosen Nummern und das Storno nach der Festschreibung lassen sich **nicht abschalten**. Sonst könnte jemand sie ausschalten, etwas ändern und wieder einschalten. Der ganze Nachweis wäre dann wertlos.
- Ein Wechsel der Einstellung gilt nur für neue Buchungen, wird protokolliert und ist Administratoren vorbehalten. Festgeschriebenes bleibt fest.
- Der Monat muss spätestens bis zur Kassenprüfung abgeschlossen sein. An einen offenen Monat erinnert das Plugin. Welche Einstellung für einen Verein ausreicht, klärt er mit der Steuerberatung.
- Altwerte im Protokoll sind bei Namen, IBAN und Zweck nur für die Rolle „Verwalten“ sichtbar und werden mit der Buchung gelöscht.

**Regeln**

- Laufende Nummern sind je Organisation und Haushaltsjahr lückenlos. Sie entstehen in derselben Datenbanktransaktion wie die Buchung, auch wenn zwei Personen gleichzeitig buchen. Das eigene Muster für Belegnummern kommt zusätzlich dazu.
- **Prüfsummenkette:** Die Prüfsumme jeder Buchung schließt die der vorigen, alle Teile und die SHA-256 der Belege ein. Eine Seite prüft die Kette auf Knopfdruck. Die Kette beginnt je Haushaltsjahr neu, die letzte Summe steht im Abschluss. So lassen sich alte Jahre nach Ablauf der Frist löschen, ohne spätere Jahre zu brechen.
- Ein Beleg lässt sich nach der Festschreibung nicht ersetzen oder entfernen. Nachreichen ist möglich und wird mit Zeitpunkt festgehalten.
- Ein geschlossener Monat oder ein geschlossenes Jahr nimmt keine Buchungen mehr an. Ein Administrator kann das Jahr mit Begründung wieder öffnen, wie schon entschieden. Danach sind nur zusätzliche Buchungen möglich, alte bleiben unverändert.
- Löschen gibt es nur für ganze Haushaltsjahre nach Ablauf der Frist und nach Bestätigung.

**Ehrliche Grenze:** Wer direkten Zugriff auf Datenbank und Server hat, kann dort alles ändern. Verhindern kann ein Plugin das nicht. Die Prüfsummenkette macht einzelne nachträgliche Änderungen erkennbar. Wer die ganze Kette neu berechnet, fällt nur auf, wenn die Endsumme außerhalb aufbewahrt wird. Deshalb steht sie im Abschlussbericht. Auch das Entfernen des Plugins löscht alle Buchungen. Admidio warnt vorher, und der Verein muss die Unterlagen vorher exportieren.

## 8. Eine Quelle für Geld

**Grundsatz:** Ist das Kassenbuch eingeschaltet, gehört zu jeder Zahlung ab dem Startdatum genau eine Buchung. Welche Seite man zuerst öffnet, ist egal.

| Vorgang | Was Finanzen tut |
| --- | --- |
| Zahlung bei einem Beitrag erfassen | fragt nach dem Konto und legt die Buchung mit an |
| Gutschrift aus dem Kontoauszug einem Beitrag zuordnen | bucht und trägt die Zahlung ein |
| Einzug abschließen | Zahlungen gelten als bezahlt und stehen als „erwartete Gutschrift“ bereit. Kommt die Sammelgutschrift auf dem Auszug, wird sie einmal gebucht und mit allen Zahlungen verknüpft |
| Rücklastschrift | negative Zahlung und Buchung gehören zusammen, die Bankgebühr ist ein eigener Teil |
| Festgeschriebene Zahlung zurücknehmen | nur über das Storno der Buchung, der Knopf „Löschen“ entfällt |

- Welches Konto Beiträge und Einzüge aufnimmt, ist eine Einstellung. (F)
- Zahlungen vor dem Startdatum stecken im Anfangsbestand und werden nicht nachgebucht.
- Ist das Kassenbuch aus, bleibt die Zahlungserfassung wie heute.

**Durchlaufende Posten:** Der Anteil für einen Dachverband steht seit 0.4.29 getrennt am Beitrag. Beim Buchen wird er ein eigener Teil „durchlaufend“ mit dem Namen des Dachverbands und zählt nicht als Einnahme des Vereins. Bucht der Dachverband seine Beiträge gesammelt ab, wird die Abbuchung auf denselben durchlaufenden Posten gebucht. Eine Übersicht zeigt je Dachverband: eingenommen, weitergegeben, Rest. Weicht die Abbuchung ab, zeigt sie den Unterschied. Ob der Beitrag für den Dachverband wirklich durchlaufend ist, klärt jeder Verein mit seiner Steuerberatung. Deshalb ist es je Dachverband einstellbar.

**Umbuchungen:** Geld von der Barkasse zur Bank besteht aus zwei verknüpften Buchungen ohne Kategorie. Berichte zählen sie nur beim Kontostand, nie als Einnahme oder Ausgabe.

**Rücklagen:** Eine Rücklage ist ein Konto der Art „Rücklage“ mit Zweck und kann ein echtes Bankkonto oder ein gedachter Teil eines Kontos sein. Zuführung und Entnahme sind Umbuchungen. Beim Entnehmen erinnert das Plugin an den Zweck.

## 9. Unterorganisationen

Eine Einstellung in der **Hauptorganisation** legt je Unterorganisation fest: (F)

| Möglichkeit | Bedeutung |
| --- | --- |
| **Keine Nutzung** | Finanzen ist dort nicht erreichbar |
| **Getrennt** | eigene Tarife, Beiträge, Konten und Berichte |
| **Gemeinsam** | die Unterorganisation arbeitet in den Finanzen der Hauptorganisation, mit eigener Kostenstelle und eigenen Rechten je Konto |

Eine vierte Möglichkeit, gebaut mit 0.4.60-dev.1, legt fest, dass die Unterorganisation **nur eigene Barkassen** führt und an die Hauptorganisation übergibt. (F)

**Übergabe einer Barkasse**

1. Die Unterorganisation bucht in ihrer Kasse und schließt einen Zeitraum ab. Danach nimmt er keine Buchungen mehr an.
2. Sie übergibt ihn mit Anfangsbestand, Einnahmen und Ausgaben je Kategorie, Endbestand und Prüfsumme.
3. Der Kassenwart der Hauptorganisation bestätigt oder gibt mit Begründung zurück.
4. Mit der Bestätigung entstehen in der Hauptorganisation festgeschriebene Summenbuchungen. Korrigiert wird danach nur noch durch Storno in einem offenen Zeitraum. (F)

- **Sichtbarkeit:** Die Hauptorganisation sieht nur Summen oder auch Einzelbuchungen mit Belegen. Beides ist einstellbar, Vorgabe sind Summen. (F: entschieden 29.12.2026)
- **Rhythmus:** frei, zum Beispiel nach einer Veranstaltung, monatlich oder jährlich. (F: entschieden 29.12.2026)
- Die Unterorganisation kann diese Einstellungen sehen, aber nicht ändern.
- Installieren und entfernen darf Plugins in Admidio 6.1 nur noch die Hauptorganisation. Eine Unterorganisation kann nach dem Code dieses Stands also nicht mehr alles löschen.
- **Hinweis für die Anleitung (F):** Völlig getrennte Vereine in einer gemeinsamen Installation sind nicht vorgesehen. Haupt- und Unterorganisationen teilen sich in Admidio die Kontakte, das ist auch eine Frage des Datenschutzes.

**Achtung beim Update:** Heute arbeitet jede Organisation getrennt. Diese Vorgabe bleibt für bestehende Installationen, damit nichts verschwindet.

## 10. Rechte

| Recht | Darf |
| --- | --- |
| Verwalten (vorhandene Rolle) | alles in Finanzen außer Administratoraufgaben |
| Konto buchen | im zugewiesenen Konto buchen und Belege anhängen |
| Konto sehen | Buchungen des Kontos lesen, IBAN der Gegenseite gekürzt |
| Kassenprüfung | freigegebenes Jahr mit Belegen lesen, Haken und Rückfragen setzen, nichts buchen |
| Vertretung | befristet buchen, mit Grund, jede Buchung ist gekennzeichnet |
| Administrator | Bereiche einschalten, Jahre wieder öffnen, Fristen festlegen |

- Wer nur eine Barkasse betreut, sieht nur diese. (F: Rechte je Konto)
- Niemand prüft ein Jahr, in dem er selbst gebucht hat. Das Plugin weist darauf hin, sperrt es aber nicht, weil kleine Vereine sonst feststecken.
- Zwei-Faktor-Anmeldung als Voraussetzung für das Kassenbuch bleibt als Einstellung erhalten.

## 11. Etappen

| Etappe | Inhalt | Ergebnis für den Verein | Größe |
| --- | --- | --- | --- |
| **1. Module** | Seite „Module“, Abhängigkeiten, Schutz ausgeschalteter Seiten, Tests in drei Varianten mit dem Mitgliedsantrag | Finanzen wird übersichtlicher | mittel |
| **2. Haushaltsjahr** | Einstellung, eine Klasse für den Zeitraum, vorhandene Listen umstellen | Zahlungslisten stimmen auch bei abweichendem Jahr | klein |
| **3. Konten** | Konten aller Arten, Anfangsbestand, Rechte je Konto, Vorgabekonto | Konten sind eingerichtet | mittel |
| **4. Buchungen und Belege** | Entwurf, Festschreiben, Storno, Nummern, Prüfsummen, Protokoll, Belege samt Foto vom Handy, Kostenstellen, Kategorien, Umbuchungen, Kassensturz, einfache Buchungsliste mit Export | Kasse und Bank lassen sich von Hand führen | groß |
| **5. Zahlungen verbinden** | Zahlung und Buchung als ein Vorgang, Sammelgutschrift, Rücklastschrift, durchlaufende Beiträge für Dachverbände | nichts wird doppelt gebucht | groß |
| **6. Import und Abgleich** | camt.053 und CSV, Dubletten, Vorschläge mit gelernter Zuordnung, Kontoauszüge, Lücken- und Saldenprüfung | Kontoauszug einlesen statt abtippen | groß |
| **7. Kassenprüfung und Abschluss** | Zeiträume schließen, Prüfung mit Haken und Rückfragen, Jahresabschluss, Vortrag, Vertretung, Übergabe des Amtes | Prüfung am Bildschirm | groß |
| **8. Berichte** | Kassenbericht, Einnahmen und Ausgaben nach steuerlichem Bereich, Stichtag, Prüfbericht, Journal, Prüfer-Paket, Übersicht als Startseite | Unterlagen für Vorstand und Versammlung | groß |
| **9. Unterorganisationen** | drei Möglichkeiten, eigene Barkassen, Übergabe und Bestätigung | Jugendkasse führt sich selbst | groß |
| **10. Offene Posten** | Forderungen und Verbindlichkeiten, Auslagenerstattung mit Beleg und Freigabe, wiederkehrende Buchungen als Entwurf | Vorschüsse und Miete gehen nicht unter | mittel |
| **11. Spenden** | Spenden kennzeichnen, Zuwendungsbestätigung mit Nummer und Kopie | Bestätigungen aus den Buchungen | mittel |
| **12. Umsatzsteuer und DATEV** | Steuersätze je Teil, Auswertung, DATEV-Export, Excel für das Steuerbüro, abschließende Sicherheitsprüfung über alles | Übergabe an das Steuerbüro | groß |

**Warum diese Reihenfolge:** Die Etappen 1 und 2 nützen sofort, auch ohne Kassenbuch. 3 und 4 legen das Fundament, das später nicht mehr geändert werden kann, ohne alte Buchungen anzutasten. 5 kommt vor dem Import, weil der Import sonst Zahlungen ein zweites Mal anlegen würde. Die Extras kommen zuletzt, ihre Felder sind aber schon ab Etappe 4 im Datenmodell bedacht. Die Reihenfolge der Extras lässt sich ohne Schaden tauschen.

**Veranstaltungskasse:** Eine Barkasse je Veranstaltung geht ab Etappe 3. Die Verbindung zur Veranstaltungsplanung ist nicht Teil dieses Plans. Dort gibt es heute weder Budget noch Kasse. Das Feld für die Veranstaltung am Konto kommt erst mit dieser Verbindung.

**Versionen:** Es zählt weiter nur die dritte Stelle hoch. Jede Etappe besteht aus einer oder mehreren Versionen. Über 0.5 oder 1.0 entscheidet die Projektleitung.

## 12. Vorschriften, die den Entwurf beeinflussen

Recherchiert am 29.12.2026, keine Rechtsberatung.

- **Aufbewahrung:** Buchungsbelege 8 Jahre, Bücher und Abschlüsse 10 Jahre, gezählt ab Jahresende ([IHK](https://www.ihk.de/ostbrandenburg/zielgruppeneinstieg-gruender/steuern-und-finanzen/aufbewahrungsfristen-fuer-geschaeftsunterlagen-1957934)). Welche Fristen für den eigenen Verein gelten, ist zu klären. Belege und Buchungen bekommen deshalb je eine eigene einstellbare Frist.
- **Kasse bei Veranstaltungen:** Ein elektronisches Kassensystem braucht eine zertifizierte technische Sicherheitseinrichtung, eine offene Ladenkasse nicht ([Gesetz](https://ao.bundesfinanzministerium.de/ao/2026/Abgabenordnung/Vierter-Teil/Zweiter-Abschnitt/Erster-Unterabschnitt/Paragraf-146a/inhalt.html), [Fragen und Antworten des Ministeriums](https://www.bundesfinanzministerium.de/Content/DE/FAQ/FAQ-steuergerechtigkeit-belegpflicht.html)). **Das Kassenbuch wird deshalb keine Verkaufskasse.** Am Handy erfasst man Ausgaben mit Beleg und die Tageseinnahme nach dem Zählen, nicht jeden verkauften Kaffee. Wo die Grenze genau liegt, ist vor Etappe 4 mit der Steuerberatung zu klären.
- **Zuwendungsbestätigung:** Sie muss dem amtlichen Muster entsprechen ([Schreiben des Ministeriums von 2013](https://www.finanzamt.bayern.de/Informationen/Formulare/Weitere_Themen_A_bis_Z/Spenden/BMF-Schreiben_7-11-13.pdf)). Maschinell ohne Unterschrift geht nur unter Bedingungen und mit Anzeige beim Finanzamt. Vorgesehen ist zuerst der Ausdruck zum Unterschreiben. Vor Etappe 11 ist zu prüfen, ob es neuere Muster gibt.
- **Kontoauszug:** Banken stellen von camt.053.001.02 auf 001.08 um, die Termine unterscheiden sich je Bank ([Beispiel 1](https://www.commerzbank.com/ms/documents/de-DE/iso-20022-umstellung-kontoinformationen.pdf), [Beispiel 2](https://firmenkunden.dzbank.de/content/dam/firmenkunden/leistungen/zahlungsverkehr/iso20022/FAQ_ISO20022-Migration_04_082026_de.pdf)). Der Import liest beide.
- **DATEV:** Das Format ist öffentlich beschrieben und kennt ein eigenes Kennzeichen für die Festschreibung ([DATEV](https://developer.datev.de/datev/platform/en/dtvf/formate/header)). Eine Testdatei sollte ein Steuerbüro einlesen, bevor der Export als fertig gilt.
- **Umsatzsteuer:** Die Grenzen für Kleinunternehmer liegen seit 2025 bei 25.000 € im Vorjahr und 100.000 € im laufenden Jahr ([IHK München](https://www.ihk-muenchen.de/ratgeber/steuern/umsatzsteuer/kleinunternehmerregelung/)). Steuersätze und Grenzen stehen als Einstellung im Plugin und nicht fest im Code.

## 13. Sicherheit

Gilt für jede Etappe und wird jeweils getestet:

| Gefahr | Schutz |
| --- | --- |
| Untergeschobene Aktionen (CSRF) | Jede Änderung nur per POST mit gültigem Token. Ein Test geht alle ändernden Aktionen durch und erwartet ohne Token eine Ablehnung |
| SQL-Injection | nur vorbereitete Abfragen, Tabellen- und Spaltennamen nie aus Eingaben. Ein Test sucht nach zusammengesetzten Abfragen |
| Fremde Datensätze | Jede Abfrage prüft Organisation und Recht am Konto auf dem Server. Adressen enthalten UUIDs. Tests versuchen fremde Konten, Belege und Organisationen |
| Eingeschleuster Code (XSS) | Ausgabe maskiert, auch bei Texten aus Bankdateien. Tests mit Schadtext in jedem Feld |
| Gefährliche Dateien | Prüfung von Inhalt und Größe, zufälliger Name, Ablage in `adm_my_files/finance` mit Zugriffssperre, Auslieferung nur über das Plugin mit `nosniff`. SVG und HTML sind nicht erlaubt |
| Präparierte Importe | XML ohne externe Verweise und ohne DOCTYPE, Grenzen für Größe, Zeilen und entpackte ZIP-Dateien |
| Formeln in CSV | vorhandener Schutz in `Export\Table` |
| Zwei Personen gleichzeitig | Sperre und Transaktion beim Buchen, Schutz vor doppeltem Absenden |

Der Webserver nginx beachtet `.htaccess` nicht. Der Betreiber muss `adm_my_files` dort selbst sperren, das steht in der Prüfanleitung. Die Dateien haben zufällige Namen und keine Endung, die der Webserver ausführt.

Am Ende folgt eine Sicherheitsprüfung über alle Bereiche. Sie ersetzt keine unabhängige Prüfung.

## 14. Datenschutz

- Buchungen enthalten Namen und IBANs fremder Personen. Leserechte zeigen deshalb nur, was nötig ist.
- Gelernte Zuordnungen speichern keine Klarnamen als Schlüssel und haben eine Löschfrist.
- Das Protokoll nennt Feld, Zeitpunkt und Person. Alte Namen, IBANs und Verwendungszwecke Dritter stehen nur bei Buchungen, die vor der Festschreibung geändert wurden, und sind geschützt (Abschnitt 7).
- Standortdaten in Handyfotos werden vor dem ersten Speichern entfernt. Danach bleibt die Datei unverändert.
- Für die Auskunft an eine Person liefert Finanzen ihre Buchungen. Für das geplante Datenschutz-Plugin gibt es eine Schnittstelle mit Fristen.
- Wird eine Person in Admidio gelöscht, bleibt ihr Name in festgeschriebenen Buchungen bis zum Ende der Frist.

## 15. Menü

Seit 0.4.65-dev.1 gilt die Gliederung aus dem [Übernahmeplan Mitgliedsbeitrag](UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md), Abschnitt 11.

Gezeigt wird nur, was eingeschaltet und erlaubt ist. Wer nur eine Barkasse betreut, landet direkt in dieser Kasse.

## 16. Umstieg

- **Bisheriges Kassenbuch:** Es gibt keine echten Installationen. (F) Eine Übernahme von Testdaten wird nicht gebaut.
- **Vereine mit Mitgliedsbeitrag:** Sie haben kein Kassenbuch, aus dem etwas zu übernehmen wäre. Übernommene Bezahlt-Daten werden Zahlungen ohne Buchung. Das Kassenbuch beginnt mit einem Startdatum und dem Anfangsbestand laut Kontoauszug.
- **Große Vereine:** Listen und Einzüge werden mit 1.000 erfundenen Mitgliedern und 5.000 Buchungen im Jahr geprüft.
- Das bisherige Kassenbuch bleibt als Nachschlagewerk stehen. Was später damit geschieht, entscheidet die Projektleitung.

## 17. Tests

Je Etappe:

1. Tests der Rechenregeln ohne Datenbank.
2. Tests mit Datenbank auf PostgreSQL und MariaDB.
3. Sicherheitstests aus Abschnitt 13.
4. Update von der vorigen Version und frische Installation ergeben dieselben Tabellen.
5. Browser: Handybreite, hell und dunkel, mit Tastatur bedienbar.
6. Drei Varianten: nur Finanzen, nur Mitgliedsantrag, beide zusammen. (F)
7. Jeder Bereich einmal aus und wieder an, die Daten sind danach noch da.

Besonders wichtig sind diese Fälle:

- Festgeschriebenes lässt sich auf keinem Weg ändern, und die Prüfsummenkette erkennt eine direkt in der Datenbank geänderte Buchung.
- Zwei gleichzeitige Buchungen bekommen zwei verschiedene, lückenlose Nummern.
- Ein Einzug mit Anteil für einen Dachverband, einer Rücklastschrift und der Sammelgutschrift wird genau einmal gezählt.
- Derselbe Kontoauszug zweimal eingelesen ändert beim zweiten Mal nichts.
- Eine Umbuchung verändert Einnahmen und Ausgaben nicht.
- Summe aller Konten = Anfangsbestand + Einnahmen − Ausgaben ± durchlaufende Posten.
- Haushaltsjahr Juli bis Juni, Zahlung am 30. Juni und 1. Juli.

Alle Testdaten sind erfunden. Probedateien echter Banken kommen nur dazu, wenn sie vorher anonymisiert sind.

## 18. Risiken

| Risiko | Folge | Gegenmaßnahme |
| --- | --- | --- |
| Umfang wächst, das Plugin wird unübersichtlich | kleine Vereine fühlen sich überfordert | Module zuerst, alles aus außer dem Kern |
| Fehler im Datenmodell fällt spät auf | festgeschriebene Daten lassen sich nicht umbauen | Etappe 4 erst nach Probe mit einem erfundenen Vereinsjahr abschließen |
| Doppelt gezähltes Geld | falscher Kassenbericht | Etappe 5 vor dem Import, Kontrollsumme in jedem Bericht |
| Bankdateien weichen ab | Import scheitert | Abweichungen melden statt raten, Handerfassung bleibt möglich |
| Steuerliche Annahmen sind falsch | Nacharbeit beim Verein | Fragen aus Abschnitt 19 früh klären, Einstellungen statt fester Regeln |
| Admidio 6.1 ist noch Beta | Schnittstellen ändern sich | nach jeder neuen Version erneut testen |
| Spätere Übertragung zu Mitgliedsbeitrag wird größer | mehr Abstimmung mit dem Maintainer | Kassenbuch bleibt ein klar getrennter Bereich mit eigenem Namensraum |

## 19. Offene Entscheidungen

Was noch offen ist, steht gesammelt in [Entscheidungen und offene Fragen](OFFENE-FRAGEN.md).

**Vor Etappe 1 nötig**

| Nr. | Frage | Vorschlag |
| --- | --- | --- |
| K-E1 | Passt die Reihenfolge der zwölf Etappen? | **Entschieden 29.12.2026:** ja, Extras später tauschbar |

**Vor Etappe 4 nötig**

| Nr. | Frage | Vorschlag |
| --- | --- | --- |
| K-E2 | Soll die Revisionssicherheit schaltbar sein? | **Entschieden 29.12.2026:** Einstellbar ist der Zeitpunkt: sofort oder beim Monatsabschluss. Ganz abschalten lässt sie sich nicht |
| K-E3 | Dürfen „Festschreibung aufheben“, „Zurücksetzen“ und „Sicherung einspielen“ entfallen? | **Entschieden 29.12.2026:** ja, sie widersprechen der Revisionssicherheit |
| K-E4 | Teilzahlung mit Anteil für einen Dachverband: Welcher Teil gilt zuerst als bezahlt? | **Entschieden 29.12.2026:** der Anteil des Dachverbands, weil der Verein ihn weitergeben muss |

**Vor Etappe 9 nötig**

| Nr. | Frage | Vorschlag |
| --- | --- | --- |
| K-E5 | Sieht die Hauptorganisation Summen oder Einzelbuchungen? | **Entschieden 29.12.2026:** einstellbar, Vorgabe Summen |
| K-E6 | Wie oft wird übergeben? | **Entschieden 29.12.2026:** frei wählbar |
| K-E7 | Gilt „getrennt, gemeinsam, keine Nutzung“ für ganz Finanzen oder nur für das Kassenbuch? | **Entschieden 29.12.2026:** für ganz Finanzen, bestehende bleiben getrennt |

**Für die Steuerberatung**

- Welche Aufbewahrungsfristen gelten für den Verein?
- Ist der Beitrag für den Dachverband beim Verein ein durchlaufender Posten? Reicht die Festschreibung beim Monatsabschluss?
- Reicht bei Veranstaltungen die gezählte Tageseinnahme, und ab wann wäre eine Sicherheitseinrichtung nötig?
- Ist der Verein umsatzsteuerpflichtig, und welcher Kontenrahmen gilt für den DATEV-Export?

## 20. Grenzen dieses Plans

- Alles ist aus Code und Dokumenten gelesen. Kein Teil des bisherigen Kassenbuchs wurde für den Plan ausgeführt.
- Der Browserteil des bisherigen Kassenbuchs wurde nur in Auszügen gelesen. Seine Einzelheiten folgen jeweils zu Beginn der Etappe.
- Größen sind Schätzungen.
- Teilfreigaben sind keine Freigabe für den Produktivbetrieb. Gebaut wird eine Etappe erst nach Freigabe durch die Projektleitung.
