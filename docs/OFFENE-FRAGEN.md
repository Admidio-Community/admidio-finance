# Entscheidungen und offene Fragen

Stand 31.12.2026, Version 0.4.76-dev.1.

Keine Freigabe für den Produktivbetrieb.

## Offene Punkte

Diese Liste ist die Grundlage für die Weiterentwicklung. Alles Erledigte steht weiter unten unter „Entschieden“. Die Nummern bleiben gleich, auch wenn ein Punkt erledigt ist. Vorschläge sind Vorschläge und keine Entscheidung.

Gibt es zu einem Punkt ein Issue, steht es dabei. „Kein Issue“ heißt: Der Punkt ist offen, aber noch nicht eingeplant.

### Am besten zuerst

1. Prüfanleitung für das Kassenbuch durchgehen (T-01, [#24](https://github.com/Admidio-Community/admidio-finance/issues/24)), weil Fehler am Anfang am wenigsten Arbeit machen.
2. DATEV-Datei, Zuwendungsbestätigung und Lastschriftdatei prüfen lassen (X-01 bis X-03, [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) und [#32](https://github.com/Admidio-Community/admidio-finance/issues/32)), weil andere dafür Zeit brauchen.
3. Probelauf in einer Testkopie (T-02, [#27](https://github.com/Admidio-Community/admidio-finance/issues/27)), bevor echte Beiträge berechnet werden.

### Zu entscheiden

**Beiträge**

Diese Punkte sind für 1.1.0 oder später vorgesehen ([#14](https://github.com/Admidio-Community/admidio-finance/issues/14)). Eigene Issues gibt es dafür noch nicht.

| Nr. | Frage | So ist es heute | Vorschlag |
| --- | --- | --- | --- |
| E-02 | Ab wann gilt der Familientarif, wenn die zweite Person erst im Juli dazukommt? | Ab Januar. | Einstellung am Tarif: ab Januar oder ab dem Monat. |
| E-04 | Braucht ein einzelner Tarif einen Höchstbetrag? | Es gibt nur den Höchstbetrag je Zahler. | Erst bauen, wenn ein Verein es braucht. |
| E-05 | Welches Datum zählt für eine Abteilung, in die jemand später eintritt? | Das Beitrittsdatum des Vereins. | Am Tarif wählbar: Beitritt zum Verein oder Beginn der Rolle. |
| E-07 | Zählen Rollenleiter wie Mitglieder der Rolle? | Ja. | Einstellung am Tarif, falls Leiter nichts zahlen sollen. |
| E-12 | Soll sich eine Überzahlung mit dem nächsten Jahr verrechnen lassen? | Sie wird nur angezeigt. | Bauen, aber nur nach Bestätigung je Person. |

**Mitgliedsantrag**

| Nr. | Frage | So ist es heute | Vorschlag |
| --- | --- | --- | --- |
| E-13 | Wann wird die Änderung am Mitgliedsantrag als Pull Request eingereicht? | Sie liegt in einem eigenen Branch und ist noch nicht eingereicht. | Vor 1.0.0 von Finanzen, siehe [#30](https://github.com/Admidio-Community/admidio-finance/issues/30). |

**Kassenbuch und Fristen**

| Nr. | Frage | So ist es heute | Vorschlag |
| --- | --- | --- | --- |
| E-15 | Sollen Kassenbuch und Veranstaltungsplanung verbunden werden? | Nein. Eine eigene Barkasse je Veranstaltung geht. | Erst nach dem Probelauf. Kein Issue. |
| E-16 | Wann wird aus 0.4 eine 0.5 oder 1.0? | Nur die dritte Stelle zählt hoch. Entschieden ist, dass 1.0.0 auf das vollständige und getestete Kassenbuch wartet ([#13](https://github.com/Admidio-Community/admidio-finance/issues/13)). | Zuerst 1.0.0-beta.1 ([#15](https://github.com/Admidio-Community/admidio-finance/issues/15)), dann 1.0.0-rc.1 ([#33](https://github.com/Admidio-Community/admidio-finance/issues/33)) und 1.0.0 ([#34](https://github.com/Admidio-Community/admidio-finance/issues/34)). Es fehlt die Freigabe der Projektleitung. |

### Zu bauen

| Nr. | Was fehlt | Bemerkung |
| --- | --- | --- |
| B-02 | Löschfristen für Buchungen und Belege | Im Plan vorgesehen, aber nicht gebaut. Heute löscht Finanzen keine alten Buchungen. Braucht X-04 ([#31](https://github.com/Admidio-Community/admidio-finance/issues/31)). |
| B-05 | „Profildaten kopieren“ aus Mitgliedsbeitrag | Nur wenn ein Verein es nutzt (R-01). Kein Issue. |
| B-06 | Was aus E-01 bis E-12 folgt | Aus E-03 folgte der Tarif am Stichtag ([#17](https://github.com/Admidio-Community/admidio-finance/issues/17), gebaut), aus E-08 ein Satz im Hilfetext ([#10](https://github.com/Admidio-Community/admidio-finance/issues/10)). Der Rest folgt erst nach der Entscheidung über E-02, E-04, E-05, E-07 und E-12. |
| B-07 | Schnittstelle für das geplante Datenschutz-Plugin | Im [Plan für das Kassenbuch](UEBERNAHMEPLAN-KASSENBUCH.md#14-datenschutz) vorgesehen, mit Fristen. Nicht gebaut. Kein Issue. |

### Zu testen

| Nr. | Was | Wer | Issue |
| --- | --- | --- | --- |
| T-01 | [Prüfanleitung](PRUEFUNG.md), noch offen sind die Abschnitte 10 bis 35 | Projektleitung | [#24](https://github.com/Admidio-Community/admidio-finance/issues/24) |
| T-02 | Probelauf in einer Testkopie mit den Tarifen eines echten Vereins, danach mit einem ganzen Vereinsjahr | Projektleitung | [#27](https://github.com/Admidio-Community/admidio-finance/issues/27) |
| T-03 | Eigenes Theme, hell und dunkel | Projektleitung | [#25](https://github.com/Admidio-Community/admidio-finance/issues/25) |
| T-04 | Beleg mit der Handykamera aufnehmen, auch ein Foto mit Aufnahmeort | Projektleitung | [#25](https://github.com/Admidio-Community/admidio-finance/issues/25) |
| T-05 | Kassenbericht, Prüfbericht und Zuwendungsbestätigung auf einem Drucker | Projektleitung | [#25](https://github.com/Admidio-Community/admidio-finance/issues/25) |
| T-06 | Prüfer-Paket mit 7-Zip öffnen, die Dateinamen sind neutral. In der Entwicklung ist das mit erfundenen Daten schon geprüft. | Projektleitung | [#25](https://github.com/Admidio-Community/admidio-finance/issues/25) |
| T-07 | Betrieb auf dem eigenen Server. Bei nginx muss `adm_my_files` von Hand gesperrt werden. | Projektleitung | [#25](https://github.com/Admidio-Community/admidio-finance/issues/25) |
| T-08 | Listen und Einzüge mit 1.000 erfundenen Mitgliedern und 5.000 Buchungen | Entwicklung | [#26](https://github.com/Admidio-Community/admidio-finance/issues/26) |
| T-09 | Mitgliedsantrag im Browser auf MariaDB, mit Bestätigung per E-Mail, als Papierantrag und im Kioskmodus | Entwicklung | [#23](https://github.com/Admidio-Community/admidio-finance/issues/23) |
| T-10 | Seiten zu Verbänden und zur Auswahl im Antrag in der dunklen Ansicht | Entwicklung | [#23](https://github.com/Admidio-Community/admidio-finance/issues/23) |
| T-11 | Alles noch einmal, sobald Admidio 6.1 fertig ist. Geprüft wurde mit der Beta 1. | Entwicklung | – |

Dazu kommen Aufgaben ohne eigene Nummer: Testplan für den Umstieg an den Assistenten anpassen und durchführen ([#23](https://github.com/Admidio-Community/admidio-finance/issues/23)), Sicherheitsprüfung über alle Bereiche ([#28](https://github.com/Admidio-Community/admidio-finance/issues/28)) und eine Warnung, wenn `adm_my_files` aus dem Netz erreichbar ist ([#16](https://github.com/Admidio-Community/admidio-finance/issues/16)).

### Von außen zu klären

| Nr. | Was | Bei wem | Issue |
| --- | --- | --- | --- |
| X-01 | DATEV-Datei probeweise einlesen. Bisher hat das niemand gemacht. | Steuerbüro | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-02 | Zuwendungsbestätigung ansehen lassen | Finanzamt oder Steuerberatung | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-03 | Lastschriftdatei mit einer Testdatei prüfen. Gegen das offizielle Schema der Deutschen Kreditwirtschaft (GBIC_5) ist sie seit dem 31.12.2026 ohne Abweichung geprüft, siehe [Tests](TESTING.md#sepa-schema). | Bank | [#32](https://github.com/Admidio-Community/admidio-finance/issues/32) |
| X-04 | Welche Aufbewahrungsfristen gelten für Beiträge, Buchungen und Belege? Vorgabe für Beiträge sind 10 Jahre. | Steuerberatung | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-05 | Ist der Verein umsatzsteuerpflichtig oder Kleinunternehmer, und welcher Kontenrahmen gilt? | Steuerberatung | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-06 | Ist der Beitrag für den Dachverband ein durchlaufender Posten? | Steuerberatung | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-07 | Reicht es, Buchungen erst beim Monatsabschluss festzuschreiben? | Steuerberatung | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-08 | Reicht bei Veranstaltungen die gezählte Tageseinnahme, und ab wann ist eine technische Sicherheitseinrichtung nötig? | Steuerberatung | [#31](https://github.com/Admidio-Community/admidio-finance/issues/31) |
| X-09 | Die echten Beträge für den Probelauf (T-02) | Vorstand | [#27](https://github.com/Admidio-Community/admidio-finance/issues/27) |
| X-10 | Wie andere Vereine und Verbände ihre Beiträge staffeln | andere Vereine | – |

### Mit dem Maintainer von Mitgliedsbeitrag zu klären

| Nr. | Was |
| --- | --- |
| R-01 | Wird „Profildaten kopieren“ noch genutzt? |
| R-02 | Welcher Name soll in der Zeile „Übernommen aus Mitgliedsbeitrag von …“ stehen? |
| R-03 | Wie Familienrollen in der Praxis aussehen, nur als Zahlen und ohne Namen: Anzahl, davon mit genau einem Leiter, ohne Leiter und ohne IBAN |
| R-04 | Mitgliedsbeitrag soll beim Entfernen alle Daten behalten, solange Finanzen installiert ist. Die Änderung ist seit dem 30.12.2026 [eingereicht](https://github.com/rmbinder/Mitgliedsbeitrag/pull/217) und am 31.12.2026 noch offen. Bis sie veröffentlicht ist, darf man Version 7 nur deaktivieren und nicht entfernen, sonst löscht sie IBANs und Mandate. Danach wird der Assistent angepasst ([#29](https://github.com/Admidio-Community/admidio-finance/issues/29)). |
| R-05 | Wie heißen Plugin, Tabellen und Einstellungen, wenn Finanzen zu Mitgliedsbeitrag wird? Vorläufig bleibt der Name „Mitgliedsbeitrag“. Für Finanzen selbst sind Name und ID seit dem 30.12.2026 entschieden ([#12](https://github.com/Admidio-Community/admidio-finance/issues/12)). |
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
- kein Import von Buchungen aus anderen Kassenbüchern
- höchstens drei Menüs, alles selten Gebrauchte hinter dem Zahnrad (entschieden 29.12.2026)
- keine Vorauswahl nach Vereinsgröße auf der Seite „Module“ (entschieden 29.12.2026)

## Entschieden

Das ist keine Freigabe für den Produktivbetrieb.

### Grundregeln (28.12.2026)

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

### Beitragsregeln, Verbände und Übergabe (30. und 31.12.2026)

Entschieden in [#14](https://github.com/Admidio-Community/admidio-finance/issues/14), B-01 in [#9](https://github.com/Admidio-Community/admidio-finance/issues/9).

| Nr. | Frage | Entscheidung |
| --- | --- | --- |
| E-01 | Zwei Tarife gelten in einer Tarifgruppe | Bleibt so: Beide werden berechnet und als vorläufig gemeldet. |
| E-03 | Wechsel zwischen Rollen mit Jahrestarifen | Nur der Tarif am Stichtag zählt, siehe oben. |
| E-06 | Jemand verlässt eine Rolle und kommt im selben Jahr zurück | Bleibt so: Die Lücke wird mitberechnet, die Vorschau weist darauf hin. |
| E-08 | Verbandsbeitrag beim Austritt | Jeder Verein stellt je Verband ein, ob der Beitrag anteilig ist. Die Einstellung gilt für Eintritt und Austritt zusammen. Voreingestellt ist der volle Jahresbeitrag. |
| E-09 | Höchstbetrag, Abrunden und Ermäßigungen beim Verbandsbeitrag | Bleibt so: Sie wirken nicht, der Verein muss den vollen Betrag weitergeben. |
| E-10 | Pflichtnummern im Antrag | Bleibt so: Die Mitgliedsnummer des Zahlers ist freiwillig, die Verbandsnummer des Hauptmitglieds Pflicht. |
| E-11 | Personen ohne Einwilligung in der Meldeliste | Bleibt so: Sie stehen mit einer Warnung in der Liste. Die Einwilligung kann bei bestehenden Mitgliedern, Registrierungen oder Importen fehlen. |
| B-01 | Verschlüsseltes Übergabe-Paket für den Wechsel im Kassenamt | Entfällt. Der Wechsel ist ein Rollenwechsel in Admidio, alle Daten bleiben in Finanzen. Als Nachweis bleibt das Protokoll zum Ausdrucken. |

### Name und Umfang von 1.0.0 (30.12.2026)

- Der Name „Finanzen“/„Finance“ und die Plugin-ID `finance` bleiben ([#12](https://github.com/Admidio-Community/admidio-finance/issues/12)).
- 1.0.0 wartet, bis das Kassenbuch vollständig und getestet ist ([#13](https://github.com/Admidio-Community/admidio-finance/issues/13)).

### Umstieg von Mitgliedsbeitrag (30.12.2026)

Umgesetzt mit [PR 5](https://github.com/Admidio-Community/admidio-finance/pull/5), Einzelheiten in der [Anleitung zum Umstieg](UMSTIEG-MITGLIEDSBEITRAG.md).

- Den Umstieg gibt es in der ganzen Reihe 1.x.
- Der Einzug in Finanzen ist gesperrt, bis umgeschaltet und Mitgliedsbeitrag deaktiviert ist.
- Der Assistent empfiehlt, Version 7 nur zu deaktivieren, bis das Entfernen sicher ist (R-04).

### Seit 0.4.65-dev.1 gebaut

„Automatisch getestet“ heißt: Unit- und Integrationstests auf MariaDB und PostgreSQL mit Admidio 6.0.0 Beta 3 und einem Entwicklungsstand von 6.1. Das ersetzt keinen Test im Verein.

| Was | Gebaut | Getestet | Noch offen |
| --- | --- | --- | --- |
| Metadaten aus Belegfotos entfernen ([#18](https://github.com/Admidio-Community/admidio-finance/issues/18)) | 0.4.68-dev.1 | Automatisch | Foto vom Handy (T-04) |
| Neutrale Dateinamen im Prüfer-Paket ([#19](https://github.com/Admidio-Community/admidio-finance/issues/19)) | 0.4.69-dev.1 | Automatisch, dazu ein Paket mit 7-Zip | T-06 |
| Tarif am Stichtag nach einem Rollenwechsel, E-03 ([#17](https://github.com/Admidio-Community/admidio-finance/issues/17)) | 0.4.71-dev.1 | Automatisch und mit einer erfundenen Person | Echte Tarife (T-02) |
| Mitgliedsnummer bei Aufnahme ohne Tarif ([#6](https://github.com/Admidio-Community/admidio-finance/issues/6)) | 0.4.72-dev.1 | Automatisch | Aufnahme im Browser (T-09) |
| Mitgliedsnummer bei angenommener Registrierung ([#7](https://github.com/Admidio-Community/admidio-finance/issues/7)) | 0.4.73-dev.1 | Automatisch und mit Registrierungen in Testinstallationen | E-Mail bei der Annahme, Ansicht auf dem Handy |
| Abgeschlossenen Monat wieder öffnen ([#22](https://github.com/Admidio-Community/admidio-finance/issues/22)) | 0.4.74-dev.1 | Automatisch und im Browser mit erfundenen Daten | T-01 |
| B-03: Kostenstelle je Unterorganisation ([#20](https://github.com/Admidio-Community/admidio-finance/issues/20)) | 0.4.75-dev.1 | Automatisch und im Browser mit erfundenen Daten | T-01 |
| B-04: Steuersatz in der Kassenabrechnung einer Unterorganisation, es gilt der Satz der Kategorie der Hauptorganisation ([#21](https://github.com/Admidio-Community/admidio-finance/issues/21)) | 0.4.76-dev.1 | Automatisch und im Browser mit erfundenen Daten | T-01 |
| Lastschriftdatei gegen das offizielle Schema ([#11](https://github.com/Admidio-Community/admidio-finance/issues/11)) | Nur Tests, keine Änderung am Plugin | Ohne Abweichung | Prüfung durch eine Bank (X-03) |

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

Begonnen am 29.12.2026. E-08 bis E-11 sind entschieden, siehe [oben](#beitragsregeln-verbände-und-übergabe-30-und-31122026).

- Der Verbandsbeitrag kann anteilig sein. Seit 0.4.33 ist das je Verband einstellbar.
- Austritte aus dem Verband und Änderungen sind auch zu melden. Seit 0.4.39 nennt die Meldeliste je Person die Art der Meldung.
