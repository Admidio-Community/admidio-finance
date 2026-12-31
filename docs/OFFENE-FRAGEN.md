# Entscheidungen und offene Fragen

Stand 29.12.2026, Version 0.4.65-dev.1.

Keine Freigabe für den Produktivbetrieb.

## Offene Punkte

Diese Liste ist die Grundlage für die Weiterentwicklung. Alles Erledigte steht weiter unten unter „Entschieden“. Die Nummern bleiben gleich, auch wenn ein Punkt erledigt ist. Vorschläge sind Vorschläge und keine Entscheidung.

### Am besten zuerst

1. Prüfanleitung durchgehen (T-01), weil Fehler am Anfang am wenigsten Arbeit machen.
2. DATEV-Datei, Zuwendungsbestätigung und Lastschriftdatei prüfen lassen (X-01 bis X-03), weil andere dafür Zeit brauchen.
3. Regeln für Beiträge entscheiden (E-01 bis E-08), bevor echte Beiträge berechnet werden.
4. Probelauf in einer Testkopie (T-02).

### Zu entscheiden

**Beiträge**

| Nr. | Frage | So ist es heute | Vorschlag |
| --- | --- | --- | --- |
| E-01 | Soll in einer Tarifgruppe automatisch ein Tarif gewinnen, wenn zwei gelten? | Beide werden berechnet und als vorläufig gemeldet. | So lassen. Zwei Tarife sind meist ein Fehler bei den Rollen. |
| E-02 | Ab wann gilt der Familientarif, wenn die zweite Person erst im Juli dazukommt? | Ab Januar. | Einstellung am Tarif: ab Januar oder ab dem Monat. |
| E-04 | Braucht ein einzelner Tarif einen Höchstbetrag? | Es gibt nur den Höchstbetrag je Zahler. | Erst bauen, wenn ein Verein es braucht. |
| E-05 | Welches Datum zählt für eine Abteilung, in die jemand später eintritt? | Das Beitrittsdatum des Vereins. | Am Tarif wählbar: Beitritt zum Verein oder Beginn der Rolle. |
| E-06 | Was gilt, wenn jemand eine Rolle verlässt und im selben Jahr zurückkommt? | Die Lücke wird mitberechnet, die Vorschau weist darauf hin. | So lassen. |
| E-07 | Zählen Rollenleiter wie Mitglieder der Rolle? | Ja. | Einstellung am Tarif, falls Leiter nichts zahlen sollen. |
| E-08 | Wird der Verbandsbeitrag auch beim Austritt gekürzt? | Ja, wenn er beim Verband auf „anteilig“ steht. | Beim eigenen Dachverband nachfragen, dann bestätigen. |
| E-12 | Soll sich eine Überzahlung mit dem nächsten Jahr verrechnen lassen? | Sie wird nur angezeigt. | Bauen, aber nur nach Bestätigung je Person. |

**Verbände und Mitgliedsantrag**

| Nr. | Frage | So ist es heute | Vorschlag |
| --- | --- | --- | --- |
| E-09 | Wirken Höchstbetrag, Abrunden und Ermäßigungen auf den Verbandsbeitrag? | Nein. | So lassen, der Verein muss den vollen Betrag weitergeben. |
| E-10 | Welche Nummern sind im Antrag Pflicht? | Die Mitgliedsnummer des Zahlers ist freiwillig, die Verbandsnummer des Hauptmitglieds Pflicht. | So lassen. |
| E-11 | Was passiert in der Meldeliste mit Personen ohne Einwilligung? | Sie stehen mit einer Warnung in der Liste. | So lassen. |
| E-13 | Wann wird die Änderung am Mitgliedsantrag als Pull Request eingereicht? | Sie liegt in einem eigenen Branch und ist noch nicht eingereicht. | Nach T-01. |

**Kassenbuch und Fristen**

| Nr. | Frage | So ist es heute | Vorschlag |
| --- | --- | --- | --- |
| E-15 | Sollen Kassenbuch und Veranstaltungsplanung verbunden werden? | Nein. Eine eigene Barkasse je Veranstaltung geht. | Erst nach dem Probelauf. |
| E-16 | Wann wird aus 0.4 eine 0.5 oder 1.0? | Nur die dritte Stelle zählt hoch. | Nach einem fehlerfreien Probelauf. |

### Zu bauen

| Nr. | Was fehlt | Bemerkung |
| --- | --- | --- |
| B-01 | Verschlüsseltes Übergabe-Paket für den Wechsel im Kassenamt | Aus Etappe 7. Das Protokoll zum Ausdrucken gibt es, die Verschlüsselung aus dem Prüfer-Paket lässt sich mitbenutzen. |
| B-02 | Löschfristen für Buchungen und Belege | Im Plan vorgesehen, aber nicht gebaut. Heute löscht Finanzen keine alten Buchungen. Braucht X-04. |
| B-03 | Eigene Kostenstelle für eine Unterorganisation bei „Gemeinsam“ | Gebaut mit 0.4.75: Die Hauptorganisation wählt eine Kostenstelle, die dann vorgeschlagen wird. |
| B-04 | Steuersatz aus der Kassenabrechnung einer Unterorganisation | Die Summen übernehmen den Satz, den die Kategorie der Hauptorganisation hat. Seit 0.4.76 zeigt das Formular Satz und enthaltene Steuer vor dem Bestätigen. |
| B-05 | „Profildaten kopieren“ aus Mitgliedsbeitrag | Nur wenn ein Verein es nutzt (R-01). |
| B-06 | Was aus E-01 bis E-12 folgt | Erst nach der Entscheidung. |

### Zu testen

| Nr. | Was | Wer |
| --- | --- | --- |
| T-01 | [Prüfanleitung](PRUEFUNG.md), noch offen sind die Abschnitte 10 bis 35 | Projektleitung |
| T-02 | Probelauf in einer Testkopie mit den Tarifen eines echten Vereins, danach mit einem ganzen Vereinsjahr | Projektleitung |
| T-03 | Eigenes Theme, hell und dunkel | Projektleitung |
| T-04 | Beleg mit der Handykamera aufnehmen | Projektleitung |
| T-05 | Kassenbericht, Prüfbericht und Zuwendungsbestätigung auf einem Drucker | Projektleitung |
| T-06 | Prüfer-Paket mit 7-Zip öffnen | Projektleitung |
| T-07 | Betrieb auf dem eigenen Server. Bei nginx muss `adm_my_files` von Hand gesperrt werden. | Projektleitung |
| T-08 | Listen und Einzüge mit 1.000 erfundenen Mitgliedern und 5.000 Buchungen | Entwicklung |
| T-09 | Mitgliedsantrag im Browser auf MariaDB, mit Bestätigung per E-Mail, als Papierantrag und im Kioskmodus | Entwicklung |
| T-10 | Seiten zu Verbänden und zur Auswahl im Antrag in der dunklen Ansicht | Entwicklung |
| T-11 | Alles noch einmal, sobald Admidio 6.1 fertig ist. Geprüft wurde mit der Beta 1. | Entwicklung |

### Von außen zu klären

| Nr. | Was | Bei wem |
| --- | --- | --- |
| X-01 | DATEV-Datei probeweise einlesen. Bisher hat das niemand gemacht. | Steuerbüro |
| X-02 | Zuwendungsbestätigung ansehen lassen | Finanzamt oder Steuerberatung |
| X-03 | Lastschriftdatei mit einer Testdatei prüfen. Gegen das offizielle Schema der Deutschen Kreditwirtschaft (GBIC_5) ist sie seit dem 31.12.2026 ohne Abweichung geprüft, siehe [Tests](TESTING.md#sepa-schema). | Bank |
| X-04 | Welche Aufbewahrungsfristen gelten für Beiträge, Buchungen und Belege? Vorgabe für Beiträge sind 10 Jahre. | Steuerberatung |
| X-05 | Ist der Verein umsatzsteuerpflichtig oder Kleinunternehmer, und welcher Kontenrahmen gilt? | Steuerberatung |
| X-06 | Ist der Beitrag für den Dachverband ein durchlaufender Posten? | Steuerberatung |
| X-07 | Reicht es, Buchungen erst beim Monatsabschluss festzuschreiben? | Steuerberatung |
| X-08 | Reicht bei Veranstaltungen die gezählte Tageseinnahme, und ab wann ist eine technische Sicherheitseinrichtung nötig? | Steuerberatung |
| X-09 | Die echten Beträge für den Probelauf (T-02) | Vorstand |
| X-10 | Wie andere Vereine und Verbände ihre Beiträge staffeln | andere Vereine |

### Mit dem Maintainer von Mitgliedsbeitrag zu klären

| Nr. | Was |
| --- | --- |
| R-01 | Wird „Profildaten kopieren“ noch genutzt? |
| R-02 | Welcher Name soll in der Zeile „Übernommen aus Mitgliedsbeitrag von …“ stehen? |
| R-03 | Wie Familienrollen in der Praxis aussehen, nur als Zahlen und ohne Namen: Anzahl, davon mit genau einem Leiter, ohne Leiter und ohne IBAN |
| R-04 | Finanzen muss in Mitgliedsbeitrag auf die Liste `DEPENDENT_PLUGINS`. Bis dahin darf man Mitgliedsbeitrag nur deaktivieren und nicht entfernen, sonst löscht es IBANs und Mandate. |
| R-05 | Wie heißen Plugin, Tabellen und Einstellungen, wenn Finanzen zu Mitgliedsbeitrag wird? Vorläufig bleibt der Name „Mitgliedsbeitrag“. |
| R-06 | Zeitplan für Durchsicht und Übertragung |

### Bewusste Grenzen

Das ist so gewollt oder vorerst so vereinbart. Es steht hier, damit es bei der Weiterentwicklung nicht als Fehler gilt.

- keine Bilanz, keine doppelte Buchführung und keine Abschreibungen
- Umsatzsteuer nur nach dem Tag der Zahlung, keine Voranmeldung an das Finanzamt
- keine Verkaufskasse und keine direkte Verbindung zur Bank
- Zuwendungsbestätigungen nur für Geldspenden und mit Unterschrift von Hand
- DATEV-Datei ohne Anfangsbestände und Belege
- keine E-Mails bei offenen Posten und Auslagen
- keine Tarife im Mitgliedsantrag einer Unterorganisation bei „Gemeinsam“
- keine völlig getrennten Vereine in einer gemeinsamen Installation
- keine Übernahme von Daten aus dem alten Kassenbuch
- höchstens drei Menüs, alles selten Gebrauchte hinter dem Zahnrad (entschieden 29.12.2026)
- keine Vorauswahl nach Vereinsgröße auf der Seite „Module“ (entschieden 29.12.2026)

## Entschieden

Alle Punkte dieser Tabelle wurden am 28.12.2026 entschieden. Das ist keine Freigabe für den Produktivbetrieb.

| Nr. | Frage | Entscheidung | Umsetzung |
| --- | --- | --- | --- |
| 1 | Familie verknüpfen | Eigener Beziehungstyp „Beitragszahler“. Eine Familiennummer im Profil wird vorerst nicht gebaut. | Seite „Familien und Beitritt“: Typ anlegen oder einen vorhandenen mit Richtung wählen. |
| 2 | Zahler tritt aus, andere bleiben | Melden, der Verein bestimmt den neuen Zahler. | Hinweis in der Vorschau. Im Austrittsjahr wird noch gerechnet, danach nicht mehr. |
| 3 | Beitrittsdatum | Der Verein wählt das Profilfeld, sonst zählt der Beginn der Rolle. Empfohlen ist immer ein eigenes Profilfeld, weil der Beginn nach einem Rollenwechsel abweichen kann. | Seite „Familien und Beitritt“. |
| 4 | Austritt im Jahr | Anteilig. | Gilt für monatliche, vierteljährliche und halbjährliche Tarife, auch wenn nur die Rolle endet. |
| 5 | Höchstbetrag | Ab Werk aus, einschaltbar nach Satzung. | Einstellung für die Summe je Zahler. |
| 6 | Stichtag für das Alter | Je Verein 31.12., 01.01. oder der tatsächliche Geburtstag. | Einstellung. Beim Geburtstag gilt der neue Tarif ab dem Folgemonat, bei Geburtstag am Monatsersten sofort. |
| 7 | Beitragserhöhung | Nur zum Jahreswechsel. | „Gültig ab/bis“ in ganzen Jahren. |
| 8 | Mehrere Prozentsätze | Nacheinander. | 80 % und 50 % ergeben 40 %. |
| 9 | Betrag × Profilfeld bei Eintritt im Jahr | Nicht kürzen. | Der Verbrauch zählt voll. |
| 10 | Familientarif und Mitgliedstarif | Am Familientarif ankreuzen, welche Tarife er ersetzt. | Feld „Ersetzt Tarife“. |
| 11 | Einmalige Beiträge | Nur im Eintrittsjahr. | Ist kein Eintritt bekannt, wird nichts berechnet. |
| 12 | Einzelne und der Familientarif | Einstellung am Familientarif, ab Werk aus. | „Gilt erst ab 2 Personen“. |
| 13 | Mehrere Tarife für eine Person | Tarifgruppen. Innerhalb einer Gruppe soll je Person nur ein Tarif gelten, zwischen Gruppen wird addiert. | Feld „Tarifgruppe“, Standard „Verein“. Überlappungen und Lücken werden gemeldet, nicht gesperrt. |

### Wechsel zwischen Jahrestarifen (30.12.2026)

- E-03: Wechselt jemand im Jahr zwischen Rollen mit Jahrestarifen derselben Tarifgruppe, wird nur der Tarif berechnet, der am Stichtag gilt. Seit 0.4.71-dev.1 gebaut.
- Der Stichtag ist eine eigene Einstellung und hängt nicht am Stichtag für das Alter: Jahresanfang (die erste Rolle des Jahres, auch bei Eintritt im Jahr, Voreinstellung) oder Jahresende (die Rolle am 31. Dezember, bei Austritt die letzte).
- Rollen, die jemand gleichzeitig hat, sind kein Wechsel. Dafür gilt weiter E-01: Alle werden berechnet und gemeldet.

### Jahresabschluss und Aufbewahrung (28.12.2026)

- Abgeschlossene Jahre werden gesperrt. Nur Administratoren öffnen sie wieder, mit Begründung.
- Die Aufbewahrungsfrist steht in den Einstellungen und nicht fest im Programm. Gelöscht wird nur nach Bestätigung.
- Wird eine Person in Admidio gelöscht, bleibt beim Beitrag nur ihr Name, bis die Frist abgelaufen ist und der Beitrag gelöscht wird.

### Wer Kontodaten sieht (28.12.2026)

- Eine eigene Einstellung legt die Rollen fest, die Kontodaten verwalten. Alle anderen mit Zugriff auf Finanzen sehen die IBAN gekürzt.
- Auch die SEPA-Datei erstellen nur diese Rollen und Personen, die alle Profile bearbeiten dürfen. Darin stehen alle IBANs vollständig.

### Seit 0.4.27-dev.1 als Einstellung oder Knopf gebaut

Ab Werk bleibt alles wie vorher.

- Die Mandatsreferenz kann die Mitgliedsnummer enthalten.
- Im Verwendungszweck können die Namen der Mitglieder stehen.
- Die Vorschläge für den Umstieg von Mitgliedsbeitrag legen auf Knopfdruck Tarife an.

## Richtung

Festgelegt am 28.12.2026: Bausteine aus Mitgliedsbeitrag werden schrittweise in Finanzen übernommen, mit einem Kern und einzeln abschaltbaren Bereichen. Reihenfolge und Entscheidungen dazu stehen im [Übernahmeplan](UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md). Das Kassenbuch gehört seit dem 29.12.2026 dazu, siehe [Plan für das Kassenbuch](UEBERNAHMEPLAN-KASSENBUCH.md). Dort ist auch das Zusammenspiel mit dem Mitgliedsantrag beschrieben.

## Prüfung: Beziehungen in Admidio 6.1 (Frage 1)

Geprüft am 28.12.2026, nur am Quellcode, nicht im Betrieb. Admidio 6.1.0 Beta 1, Commit `07a4259`.

| Was die Familienlogik braucht | Ergebnis | Fundstelle |
| --- | --- | --- |
| Typ der Beziehung | Vorhanden. Eigene Typen sind möglich. | `install/db_scripts/db.sql:1205`, `modules/userrelations/relationtypes_function.php:46-90` |
| Richtung (Eltern/Kind) | Vorhanden. Jeder Typ kennt seinen Gegentyp, gespeichert werden zwei Zeilen, eine je Richtung. | `src/Users/Entity/UserRelationType.php:69-80`, `modules/userrelations/userrelations_function.php:92-108` |
| Mitgelieferte Typen | Elternteil/Kind mit Richtung. Ehepartner, Lebenspartner und Geschwister ohne Richtung. | `src/InstallationUpdate/Service/Installation.php:762-792` |
| Wer zahlt | Fehlt. Ein Kind kann zwei Elternteile haben, und bei Ehepartnern gibt es keine Richtung. | wie oben, eindeutig ist nur Typ + Person 1 + Person 2 (`db.sql:1247`) |
| Gültig von/bis | Fehlt. Es gibt nur Anlage- und Änderungszeit. | `install/db_scripts/db.sql:1230-1242` |
| Organisation | Fehlt. Beziehungen und Typen gelten für alle Organisationen der Installation. | `install/db_scripts/db.sql:1205-1242` |
| Pflege | Nur mit dem Recht, alle Kontakte zu bearbeiten. Das Modul ist abschaltbar, ab Werk ist es an. | `userrelations_function.php:36-43`, `src/Preferences/Service/PreferenceDefinitions.php:287` |
| Import | Der Kontakte-Import kennt keine Beziehungen. Es gibt nur den Kommandozeilenbefehl `relation:add`. | `modules/contacts/import*.php`, `src/Infrastructure/Cli/CoreTasks.php:991` |

**Folge:** ein eigener Beziehungstyp mit Richtung (Entscheidung 1). Das Recht, das Profil des anderen zu bearbeiten, bleibt dabei aus. Hat jemand zwei Beitragszahler, meldet das Plugin die Familie, statt zu raten.

## Verbände und Auswahl im Mitgliedsantrag

Begonnen am 29.12.2026, Korrekturen sind möglich. Was davon noch zu bestätigen ist, steht oben unter E-08 bis E-11.

- Der Verbandsbeitrag kann anteilig sein. Seit 0.4.33 ist das je Verband einstellbar.
- Austritte aus dem Verband und Änderungen sind auch zu melden. Seit 0.4.39 nennt die Meldeliste je Person die Art der Meldung.
