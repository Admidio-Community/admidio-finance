# Prüfanleitung für 0.4.23-dev.1 bis 0.4.63-dev.1

[English](TESTING-MANUAL.md) · **Deutsch** · [Automatisierte Tests / Automated tests](TESTING.md)

Stand 29.12.2026. Jeder Abschnitt prüft eine Neuerung und lässt sich einzeln abhaken. Nichts davon ist für den Produktivbetrieb freigegeben.

## Vorbereitung

1. Nur in einer Testinstallation prüfen, mit einer Sicherung und ohne echte Bankdaten.
2. Damit keine E-Mail an echte Personen geht, den E-Mail-Versand der Testinstallation ausschalten oder umleiten.
3. `finance-0.4.63-dev.1.zip` installieren. Es enthält alle Schritte. Wer Schritt für Schritt vorgehen will, spielt die Pakete der Reihe nach ein. Zurück auf eine ältere Version geht es nur mit der Sicherung.
4. Für die Abschnitte 1, 2, 8 und 9 zusätzlich das Testpaket des Mitgliedsantrags installieren. Seine Versionsnummer ist unverändert. Ist dort schon Version 4.0.0-beta.3 installiert, die Dateien ersetzen.
5. Unter Finanzen → Zahnrad → Familien und Beitritt müssen die Beziehung „Beitragszahler“ und ein Profilfeld für das Beitrittsdatum gewählt sein.

## 1. Aufnehmen mit Beitragszahler (0.4.23)

- [ ] Im Mitgliedsantrag einen Testantrag stellen und dann als Genehmiger öffnen. Es gibt die Auswahl „Beitragszahler“.
- [ ] Einen Zahler wählen und aufnehmen. Unter Beiträge → Neue Mitglieder steht die Person mit Zahler und Beitrittsdatum, im Profil auch die Mitgliedsnummer.
- [ ] In den Einstellungen von Finanzen „Eintritt bei Aufnahme über den Mitgliedsantrag“ umstellen und noch jemanden aufnehmen. Das Beitrittsdatum ist jetzt das Datum des Vorstandsbeschlusses, sofern der Mitgliedsantrag danach fragt.

Gibt es Daten von Mitgliedsbeitrag, vergibt Finanzen beim Aufnehmen erst nach dem Umschalten eine Nummer, wenn Mitgliedsbeitrag deaktiviert ist. Das ist Absicht.

## 2. „Beitrag zahlt (Name)“ und Nummer in der E-Mail (0.4.24)

- [ ] Das Antragsformular zeigt das freiwillige Feld „Beitrag zahlt (Name)“. Einen Namen eintragen und absenden.
- [ ] Der Name steht beim Antrag als Hinweis. Ausgewählt ist deshalb noch niemand, das entscheidet immer der Genehmiger.
- [ ] In den Text der Aufnahme-Mail `#member_number#` einfügen und aufnehmen. In der E-Mail steht die Mitgliedsnummer.

## 3. Beitrittsdatum nachtragen (0.4.25)

- [ ] Finanzen → Zahnrad → Familien und Beitritt öffnen und dort „Beitrittsdatum nachtragen“ wählen.
- [ ] Die Liste zeigt alle ohne Beitrittsdatum, mit dem Beginn ihrer Mitgliedschaft als Vorschlag. Einige Daten mit dem Profil vergleichen.
- [ ] Nur zwei Personen angehakt lassen und eintragen. Beide verschwinden aus der Liste, alle anderen bleiben.
- [ ] Danach die Beitragsvorschau ansehen. Personen mit einer später begonnenen Rolle sind in der Liste gekennzeichnet und nicht angehakt, weil sich bei ihnen der Beitrag ändern kann.

## 4. Rollen prüfen (0.4.26)

- [ ] In den Einstellungen von Finanzen bei „Rollen mit Beitragspflicht“ und „Rollen, die sich ausschließen“ passende Rollen wählen.
- [ ] Finanzen → Auswertung → Rollen prüfen öffnen. Die Seite nennt Personen ohne Rolle mit Tarif und Personen in mehreren Rollen, von denen nur eine erlaubt ist. Sie ändert nichts.
- [ ] Beide Einstellungen leeren. „Rollen prüfen“ verschwindet aus dem Menü (seit 0.4.32).

## 5. Tarife beim Umstieg anlegen (0.4.27)

Dafür muss Mitgliedsbeitrag in der Testinstallation eingerichtet sein.

- [ ] Finanzen → Zahnrad → Umstieg von Mitgliedsbeitrag öffnen, die ersten zwei Schritte abschließen, die Vorschläge für Tarife öffnen, einen Vorschlag auswählen und „Ausgewählte Tarife anlegen“ drücken.
- [ ] Der Tarif steht in der Tarifliste. Betrag, Zeitraum und Altersgrenzen mit Mitgliedsbeitrag vergleichen.
- [ ] Die Vorschläge für Tarife noch einmal öffnen. Dieser Tarif gilt als vorhanden und wird nicht doppelt angelegt.
- [ ] In der Plugin-Verwaltung das Entfernen von Mitgliedsbeitrag anstoßen, die Warnung lesen und **abbrechen**.

Mehrere Familienrollen werden auf einer eigenen Seite mit Vorschau zu einer gemeinsamen Rolle. Vorher müssen die Zahler bestätigt sein.

## 6. Mandatsreferenz und Verwendungszweck (0.4.28)

Nur mit eingeschalteter Lastschrift und erfundenen Kontodaten.

- [ ] In den Einstellungen „Nummer in der Mandatsreferenz“ auf „Mitgliedsnummer“ stellen und „Namen im Verwendungszweck“ einschalten.
- [ ] Unter Beiträge → Kontodaten und Mandate fehlende Referenzen vergeben. Neue enthalten die Mitgliedsnummer, vorhandene bleiben unverändert. Wer keine Mitgliedsnummer hat, bekommt wie bisher die interne Nummer.
- [ ] Einen Einzug vorbereiten. Im Verwendungszweck stehen die Namen, bei Familien alle, für die gezahlt wird. Zu lange Texte werden gekürzt.
- [ ] Den Einzug wieder verwerfen. Die Datei nicht bei einer Bank einreichen.

## 7. Verband einrichten (0.4.29)

- [ ] Finanzen → Zahnrad → Verbände öffnen und einen Verband anlegen, zum Beispiel mit den Stufen „Mitglied“ (40,00 €) und „Familie“ (20,00 €, „Hauptmitglied erforderlich“).
- [ ] Eine Person mit der Stufe „Familie“ eintragen. Ohne Nummer erscheint der Hinweis mit dem Namen des Verbands.
- [ ] In der Beitragsvorschau steht der Verbandsbeitrag als eigene Zeile bei der Person.
- [ ] Beim Verband „Anteilig nach Monaten“ wählen (seit 0.4.33). Wer im Oktober eingetreten ist, zahlt in der Vorschau 3 von 12 Monaten.
- [ ] Den Einzug beim Verband ausschalten. Die Beträge verschwinden, dafür fehlt jetzt das Datum der Einwilligung.

Wird der Verbandsbeitrag bisher über einen eigenen Tarif berechnet, diesen danach löschen. Sonst wird er doppelt berechnet.

## 8. Mitgliedschaft im Antrag wählen (0.4.30)

- [ ] Bei einem Tarif „Im Mitgliedsantrag anbieten“ auf „selbst zahlen“ stellen, beim Familientarif auf „für beide“. Er steht dann mit zwei Zeilen im Antrag, für die erste und für weitere Personen der Familie. Tarife für Kinder und Jugendliche ebenfalls auf „für beide“ stellen, sie stehen mit „ohne Familie im Verein“ und „Familie ist im Verein“ im Antrag. Bei den Stufen des Verbands „Im Mitgliedsantrag anbieten“ einschalten.
- [ ] Das Antragsformular zeigt beide Tarife mit Betrag und den Verband mit Schalter. Den Tarif für Ehrenmitglieder zeigt es nicht.
- [ ] Familienmitglied und Verbandsstufe „Familie“ wählen. Zahler und Hauptmitglied werden abgefragt. Ohne Verbandsnummer des Hauptmitglieds lässt sich der Antrag nicht absenden.

- [ ] Einen Tarif mit Altersgrenze anbieten, zum Beispiel Jugend bis 17. Ist der Geburtstag im Antrag ein Pflichtfeld, lehnt der Antrag ein unpassendes Alter ab. Sonst erscheint nur ein Hinweis.

Zahlen alle über dieselbe Rolle, entscheiden weiterhin Alter und Familie über den Beitrag. Die Auswahl „Familienmitglied“ sorgt dann dafür, dass ein Zahler eingetragen wird.

## 9. Aufnahme prüfen (0.4.30)

- [ ] Den Antrag unter Anträge mit „Aufnahme prüfen“ öffnen. Die Angaben stehen neben den Auswahlfeldern, dazu ein Hinweis, ob der Zahler gefunden wurde.
- [ ] Ohne Zahler aufnehmen. Es erscheint eine Meldung, und die Person bleibt Antragsteller.
- [ ] Einen Zahler wählen, die Stufe ändern und aufnehmen. In Finanzen stehen die bestätigten Angaben, nicht die aus dem Antrag.
- [ ] Alle Angebote wieder ausschalten. Antrag und Antragsliste sehen aus wie vorher.

## 10. Meldeliste (0.4.39)

- [ ] Auf der Seite des Verbands „Meldeliste“ öffnen und die offenen Meldungen als Excel herunterladen. Neue Personen stehen als „Eintritt“ darin, ohne Verbandsnummer mit leerem Feld.
- [ ] „Als gemeldet markieren“ drücken. Die offenen Meldungen sind leer, die Gesamtliste zeigt alle mit Datum der Meldung.
- [ ] Bei einer Person die Stufe oder eine gemeldete Angabe im Profil ändern, zum Beispiel die Adresse. Sie erscheint als „Änderung“, und die geänderte Angabe ist genannt.
- [ ] Bei einer Person ein Ende im Verband eintragen. Sie erscheint als „Austritt“ mit dem letzten Tag.

## 11. Module (0.4.40)

- [ ] Nach dem Update Finanzen → Zahnrad → Module öffnen. Alles, was du schon benutzt hast, ist eingeschaltet.
- [ ] „Zahlungen“ ausschalten. „Lastschrift“ und „Zahlungsaufforderungen“ gehen mit aus. Speichern.
- [ ] Im Menü fehlen die Seiten, und unter „Beiträge“ stehen keine offenen Beträge mehr.
- [ ] „Verbände“ ausschalten. Die Beitragsvorschau enthält keine Verbandsbeiträge, das Antragsformular keinen Verband.
- [ ] Alles wieder einschalten. Zahlungen, Einzüge und Verbände sind unverändert da.

## 12. Haushaltsjahr (0.4.41)

- [ ] Unter „Beiträge“ die Beschreibung von „Zahlungen im Haushaltsjahr“ lesen. Ab Werk steht dort der 01.01. bis 31.12.
- [ ] In den Einstellungen von Finanzen „Haushaltsjahr beginnt im Monat“ auf 7 stellen. Der Zeitraum geht jetzt vom 01.07. bis 30.06., und die Liste enthält nur Zahlungen aus dieser Zeit.
- [ ] Wieder auf den eigenen Monat zurückstellen, beim Kalenderjahr auf 1.

## 13. Konten für das Kassenbuch (0.4.42)

- [ ] Unter Finanzen → Zahnrad → Module „Kassenbuch“ einschalten. Hinter dem Zahnrad erscheint „Konten und Kassen“.
- [ ] Ein Bankkonto mit Anfangsbestand anlegen und „Beiträge gehen auf dieses Konto“ wählen.
- [ ] Eine Barkasse anlegen. Das Feld für die IBAN verschwindet, dafür gibt es den Höchstbestand. Ein Anfangsbestand unter 0 wird abgelehnt.
- [ ] Eine Rücklage mit Zweck anlegen.
- [ ] Bei der Barkasse eine Rolle auswählen, die buchen darf. Sie steht danach beim Konto.
- [ ] Ein Konto ausblenden und ein Testkonto löschen.

## 14. Buchungen im Kassenbuch (0.4.43)

- [ ] Unter Finanzen → Zahnrad → Kategorien und Kostenstellen je eine Kategorie „Einnahme“ und „Ausgabe“ anlegen, dazu eine der Art „Durchlaufend“.
- [ ] Eine Einnahme mit „Gleich buchen“ speichern. Sie bekommt Nr. 1, und der Bestand am Ende steigt.
- [ ] Eine Buchung ohne „Gleich buchen“ speichern. Sie steht als Entwurf oben und zählt nicht mit. Mit „Buchen“ bekommt sie die nächste Nummer.
- [ ] Einen Betrag aufteilen, zum Beispiel 100,00 € in 60,00 € Einnahme und den Rest durchlaufend. Die Übersicht zeigt beides getrennt.
- [ ] Aus der Barkasse mehr ausgeben, als darin ist. Das wird abgelehnt.
- [ ] Eine feste Buchung stornieren und den Entwurf übernehmen. Die alte Buchung bleibt stehen, eine Gegenbuchung ist dazugekommen.
- [ ] In den Einstellungen „Beim Monatsabschluss“ wählen, buchen und die Buchung ändern. Der Verlauf zeigt den alten und den neuen Wert.
- [ ] Unter Abschluss und Prüfung einen vergangenen Monat abschließen. In ihm lässt sich nichts mehr buchen.
- [ ] Ab 0.4.74: Als Administrator den Monat dort mit einem Grund wieder öffnen, eine Buchung nachtragen und den Monat erneut abschließen. Die alten Buchungen lassen sich dabei nicht ändern, und die Prüfung der Buchungen meldet keinen Fehler. Ohne Administratorrechte fehlt der Knopf. Ist das Jahr abgeschlossen oder für die Kassenprüfung freigegeben oder gehört der Monat zu einer eingereichten oder bestätigten Kassenabrechnung, nennt die Seite den Grund, warum er geschlossen bleibt.
- [ ] Mit einer Person anmelden, die nur Rechte an der Barkasse hat. Sie sieht nur diese Buchungen und sonst nichts von Finanzen.

## 15. Belege im Kassenbuch (0.4.44)

- [ ] Beim Erfassen einer Buchung ein PDF auswählen und gleich buchen. Der Beleg steht bei der Buchung und lässt sich öffnen, aber nicht mehr entfernen.
- [ ] Mit dem Handy eine Buchung öffnen und einen Beleg fotografieren. Bei einer festen Buchung steht „Nachgereicht“ dabei.
- [ ] Bei einem Entwurf einen Beleg hinzufügen und wieder entfernen.
- [ ] Eine Textdatei in `.jpg` umbenennen und hochladen. Das wird abgelehnt.
- [ ] Ab 0.4.68: JavaScript im Browser ausschalten und ein hochkant aufgenommenes Handyfoto mit Standort hochladen. Den Beleg öffnen, speichern und seine Eigenschaften ansehen: Das Foto steht aufrecht und enthält keinen Standort.
- [ ] Prüfen, dass der Webserver den Ordner nicht ausliefert: Eine Textdatei `test.txt` ohne echte Daten in den Ordner `adm_my_files/finance/receipts/` legen. Die Adresse der Installation mit `/adm_my_files/finance/receipts/test.txt` am Ende muss abgelehnt werden. Danach die Datei wieder löschen. Die Adresse des Ordners allein reicht nicht, weil nginx sie normalerweise auch ohne Sperre ablehnt. Apache sperrt den Ordner über die Datei `.htaccess`. **Bei nginx muss der Betreiber `adm_my_files` selbst sperren**, zum Beispiel mit `location ^~ /adm_my_files/ { deny all; }`.
- [ ] Zur Datensicherung gehören ab jetzt die Datenbank **und** der Ordner `adm_my_files/finance`.

## 16. Umbuchungen, Kassensturz und Buchungsliste (0.4.45)

- [ ] Geld vom Bankkonto in die Barkasse umbuchen. Beide Kontostände stimmen, Einnahmen und Ausgaben bleiben unverändert.
- [ ] Ein späteres Ankunftsdatum angeben. Dazwischen fehlt das Geld auf beiden Konten, weil es unterwegs ist.
- [ ] Eine Seite der Umbuchung stornieren. Die andere wird mit storniert.
- [ ] Kassensturz mit passendem Betrag speichern. Er steht danach unter „Bisherige Kassenstürze“.
- [ ] Kassensturz mit abweichendem Betrag und einer Kategorie speichern. Die Differenz ist gebucht.
- [ ] Bei einer Buchung „Kein Beleg nötig, weil“ ausfüllen. Der Hinweis „ohne Beleg“ in der Liste erscheint dann nicht.
- [ ] Die Buchungsliste als Excel und CSV herunterladen und öffnen.

## 17. Beiträge im Kassenbuch (0.4.46)

- [ ] Unter „Kassenbuch“, „Beiträge verbuchen“ die Kategorien wählen, eine für Beiträge und je eine für den Anteil jedes Dachverbands.
- [ ] Bei einem Beitrag eine Teilzahlung erfassen und das Konto wählen. Die Buchung steht im Kassenbuch, und zuerst ist der Anteil des Dachverbands bezahlt.
- [ ] Bei der Zahlung auf „Im Kassenbuch ansehen“ tippen. Dort die Buchung stornieren. Die Zahlung steht danach wieder unter „Beiträge verbuchen“ und lässt sich beim Beitrag löschen.
- [ ] Einen Einzug abschließen. Seine Zahlungen stehen gemeinsam unter „Beiträge verbuchen“ und lassen sich als eine Summe buchen.
- [ ] Eine Rückbuchung erfassen. Der Kontostand sinkt um den Betrag. Die Gebühr der Bank kommt als eigene Ausgabe ins Kassenbuch.
- [ ] In der Buchungsliste unter „Durchlaufende Beträge“ prüfen, was für den Dachverband noch übrig ist.
- [ ] Das Modul „Kassenbuch“ ausschalten. Zahlungen lassen sich wie bisher erfassen.

## 18. Belegnummern nach eigenem Muster (0.4.47)

- [ ] Unter „Kategorien und Kostenstellen“ jeder Kostenstelle ein Kürzel geben, dann bei „Belegnummern“ das Muster `{KS}-{NNN}` speichern. Die Seite zeigt ein Beispiel.
- [ ] Zwei Buchungen mit derselben und eine mit einer anderen Kostenstelle anlegen. Jede Kostenstelle zählt für sich.
- [ ] Eine Umbuchung anlegen. Beide Seiten haben dieselbe Nummer mit T.
- [ ] Das Muster ändern. Im laufenden Haushaltsjahr gilt weiter das alte, die Seite weist darauf hin.
- [ ] Wer keine Belegnummern braucht, lässt das Muster leer. Buchungen haben dann nur ihre lückenlose Nummer.

## 19. Kontoauszüge (0.4.48)

- [ ] Beim Bankkonto unter „Konten und Kassen“ die IBAN eintragen. Das Plugin erkennt daran, zu welchem Konto eine Datei gehört.
- [ ] Im Onlinebanking die Umsätze als CAMT.053 oder CSV herunterladen, in Finanzen „Kontoauszüge“ öffnen und die Datei einlesen. Die Anzahl der neuen Umsätze stimmt.
- [ ] Dieselbe Datei noch einmal einlesen. Es kommt nichts dazu.
- [ ] Einen offenen Umsatz mit „Neu buchen“ übernehmen. Datum, Betrag, Name und Zweck sind schon ausgefüllt. Beim nächsten Umsatz derselben Gegenseite sind auch Kategorie und Kostenstelle vorgeschlagen.
- [ ] Eine Ausgabe zuerst von Hand buchen und danach den Kontoauszug einlesen. Gibt es nur eine passende Buchung, ist sie gleich zugeordnet. Sonst stehen die möglichen Buchungen zur Auswahl.
- [ ] Sind alle Umsätze erledigt, stimmen Bank und Kassenbuch überein. Was auf keinem Kontoauszug steht, zeigt die Seite an.
- [ ] Eine zugeordnete Buchung stornieren. Der Umsatz ist wieder offen.

## 20. Beiträge aus dem Kontoauszug (0.4.49)

Vorher müssen unter „Beiträge verbuchen“ die Kategorien gewählt sein.

- [ ] Eine Überweisung für einen Beitrag einlesen. Unter dem Umsatz steht der passende Beitrag, wenn IBAN, Mandatsreferenz oder Name bekannt sind. Antippen und speichern. Der Beitrag ist bezahlt, und die Buchung steht im Kassenbuch.
- [ ] Ohne Vorschlag „Beitrag zuordnen“ wählen und den Beitrag aussuchen.
- [ ] Jemand zahlt mehr als offen ist: den Betrag des Beitrags stehen lassen und für den Rest eine Kategorie wählen, zum Beispiel Spenden.
- [ ] Einen Einzug abschließen und danach den Kontoauszug mit der Sammelgutschrift einlesen. Alle Zahlungen des Einzugs stehen als ein Vorschlag da. Zieht die Bank vorher eine Gebühr ab, stimmt der Betrag nicht und es gibt keinen Vorschlag.
- [ ] Eine Rücklastschrift einlesen und „Rückbuchung eines Beitrags“ wählen. Der Beitrag ist wieder offen, die Gebühr der Bank steht in ihrer eigenen Kategorie.
- [ ] Zahlt jemand mehrere Beiträge mit einer Überweisung: die Zahlungen am selben Tag beim Beitrag erfassen, ohne ein Konto zu wählen. Danach stehen sie hier als ein Vorschlag.

## 21. Regeln und Frist für Namen (0.4.50)

- [ ] Unter „Kontoauszüge“ auf „Regeln für Vorschläge“ tippen und eine Regel anlegen, zum Beispiel „Stadtwerke“ für die Kategorie „Strom“. Bei einem passenden Umsatz „Neu buchen“ wählen: Die Kategorie ist schon ausgewählt.
- [ ] In den Einstellungen „Namen aus Kontoauszügen behalten (Monate)“ auf 1 stellen und neu anmelden. Unter „Kontoauszüge“ erscheint unten „Alte Namen und IBANs“, wenn es erledigte Umsätze gibt, die älter sind.
- [ ] Namen entfernen. Im Kontoauszug steht dort „Ohne Namen“, die Buchungen im Kassenbuch sind unverändert. Dieselbe Datei noch einmal einlesen: Es kommt kein Umsatz doppelt.
- [ ] Danach die Frist wieder richtig einstellen. Vorgabe sind 24 Monate.

## 22. Kassenprüfung (0.4.51)

Zum Ausprobieren braucht es ein Haushaltsjahr, das vorbei ist, mit ein paar Buchungen, zum Beispiel 2025. Dafür muss der Anfangsbestand der Konten vor diesen Buchungen liegen.

- [ ] Unter „Module“ die Kassenprüfung einschalten. In den Einstellungen bei „Kassenprüfung (Rollen)“ eine Rolle wählen und eine Testperson aufnehmen, die sonst keine Rechte in Finanzen hat.
- [ ] Unter „Abschluss und Prüfung“ alle Monate des Jahres abschließen. Vorher lässt sich das Jahr nicht freigeben.
- [ ] Als Testperson anmelden: Es ist noch keine Buchung zu sehen. Dann als Kassenführung unter „Kassenprüfung“ das Jahr freigeben. Jetzt sieht die Testperson die Buchungen und Belege dieses Jahres, aber keine anderen Seiten von Finanzen.
- [ ] Als Testperson eine Buchung öffnen und „Geprüft, weiter zur nächsten“ wählen. Bei einer anderen eine Rückfrage stellen.
- [ ] Als Kassenführung die Rückfrage beantworten. Als Testperson auf „Rückfrage ist erledigt“ tippen.
- [ ] Zu einer geprüften Buchung einen Beleg nachreichen. Sie steht wieder unter „Noch nicht geprüft“ mit dem Hinweis, dass sie geändert wurde.
- [ ] Die Prüfung abschließen. Sind nicht alle Buchungen geprüft, muss die Stichprobe bestätigt werden. Mit einer offenen Rückfrage geht es nicht.

## 23. Jahresabschluss und E-Mails zur Kassenprüfung (0.4.52)

- [ ] Unter „Abschluss und Prüfung“ zu dem Jahr aus Abschnitt 22 gehen. Unten steht der Jahresabschluss mit den Beständen aller Konten. Ist ein Durchlaufposten nicht ausgeglichen, erscheint eine Warnung.
- [ ] Das Jahr abschließen. Ohne abgeschlossene Kassenprüfung muss man das ausdrücklich bestätigen, und es wird vermerkt.
- [ ] Im nächsten Jahr entsprechen die Bestände am Anfang den Endbeständen. Die Kassenprüfung des abgeschlossenen Jahres lässt sich nicht mehr öffnen.
- [ ] In den Einstellungen „E-Mails zur Kassenprüfung“ einschalten, nur mit umgeleitetem E-Mail-Versand. Bei Freigabe und Antwort bekommt die Kassenprüfung eine E-Mail, bei einer Rückfrage die Rolle, die Beiträge verwaltet. Wer selbst auf den Knopf tippt, bekommt keine.

## 24. Vertretung und Übergabe des Amtes (0.4.53)

- [ ] In den Einstellungen bei „Vertretung der Kassenführung (Rollen)“ eine Rolle wählen und eine Testperson aufnehmen, die sonst keine Rechte in Finanzen hat. Sie sieht das Kassenbuch, kann aber nichts buchen.
- [ ] Als Testperson mit einem Grund die Vertretung beginnen und etwas buchen. In der Buchung steht hinter dem Namen „(i. V.)“. In der Kassenprüfung gibt es dafür den Filter „In Vertretung gebucht“.
- [ ] Als Kassenführung im Kassenbuch die Vertretung beenden. Die Testperson kann danach nichts mehr buchen.
- [ ] Unter „Abschluss und Prüfung“ ganz unten „Übergabe des Amtes“ öffnen und drucken. Bestände und offene Punkte vergleichen.

## 25. Kassenbericht und Bericht der Kassenprüfung (0.4.54 und 0.4.55)

- [ ] Unter Auswertung → Kassenbericht öffnen. Anfangsbestand, Endbestand und Ergebnis mit den eigenen Zahlen vergleichen.
- [ ] Unter „Stand bis“ den Tag vor der Mitgliederversammlung wählen und anzeigen.
- [ ] „Drucken“ öffnet eine Ansicht ohne Menü. Dort als PDF speichern und ansehen.
- [ ] In einer freigegebenen Kassenprüfung „Bericht der Kassenprüfung“ öffnen. Rückfragen, Antworten und Ergebnis stehen darin.
- [ ] In den Einstellungen einen „Briefkopf der Berichte“ eintragen (0.4.57). Er steht mit dem Logo aus den Design-Einstellungen oben auf dem Ausdruck.

## 26. Prüfer-Paket (0.4.56)

- [ ] Unter „Abschluss und Prüfung“ ein Passwort eingeben und das Paket herunterladen.
- [ ] Die Datei mit einem Programm wie 7-Zip öffnen. Ohne Passwort lässt sich nichts lesen. Buchungsliste und Belege sind enthalten.
- [ ] Ab 0.4.69: Vor der Eingabe des Passworts sind nur neutrale Namen wie `2026-0042-1.pdf` zu sehen. Die Spalte „Dateien im Paket“ der Buchungsliste nennt zu jeder Buchung die Dateien und ihre ursprünglichen Namen.

## 27. Neue Startseite (0.4.58)

- [ ] Finanzen öffnen. Beiträge des Jahres, Kontostände und offene Aufgaben mit den eigenen Zahlen vergleichen.
- [ ] Unter Finanzen → Zahnrad → Tarife einen Tarif ändern und speichern, danach erscheint wieder die Tarifliste.

## 28. Unterorganisationen (0.4.59)

Nur nötig, wenn es Unterorganisationen gibt.

- [ ] In der Hauptorganisation unter Finanzen → Zahnrad → Unterorganisationen die Möglichkeit „Gemeinsam“ wählen und in der Unterorganisation das Plugin einschalten.
- [ ] In der Unterorganisation anmelden und Finanzen öffnen. Oben steht der Name der Hauptorganisation, und zu sehen sind deren Zahlen.
- [ ] Bei einem Konto eine Rolle der Unterorganisation unter „Buchen“ auswählen. Jemand mit dieser Rolle sieht in der Unterorganisation nur dieses Konto.
- [ ] Ab 0.4.75: Bei „Gemeinsam“ eine Kostenstelle vorschlagen. Sie ist bei einer neuen Buchung aus der Unterorganisation schon ausgewählt und lässt sich ändern. In der Hauptorganisation ist weiterhin nichts ausgewählt.
- [ ] „Keine Nutzung“ wählen. Der Menüpunkt verschwindet in der Unterorganisation, und die Seite lässt sich nicht öffnen.

## 29. Kassenabrechnung einer Unterorganisation (0.4.60)

Nur nötig, wenn eine Unterorganisation eigene Barkassen führen soll.

- [ ] In der Hauptorganisation „Nur eigene Barkassen“ wählen und dort eine Barkasse mit demselben Anfangsbestand wie bei der Unterorganisation anlegen.
- [ ] In der Unterorganisation eine Barkasse, Kategorien und zwei Buchungen in einem vergangenen Monat anlegen. Beiträge und Bankkonten gibt es dort nicht.
- [ ] Den Monat unter „Abschluss und Prüfung“ abschließen und unter „Kassenabrechnungen“ abrechnen.
- [ ] In der Hauptorganisation steht die Abrechnung unter „Zu erledigen“. Zu sehen sind nur Summen. Zurückgeben und in der Unterorganisation neu abrechnen.
- [ ] Ab 0.4.75: Für die Unterorganisation eine Kostenstelle vorschlagen. Sie ist beim Bestätigen der Abrechnung schon ausgewählt.
- [ ] Bestätigen. Die Barkasse der Hauptorganisation hat danach denselben Bestand wie die der Unterorganisation.
- [ ] „Einzelbuchungen und Belege zeigen“ einschalten. Die Hauptorganisation kann jetzt auch die Belege öffnen.

## 30. Offene Posten und wiederkehrende Buchungen (0.4.61)

- [ ] Unter Finanzen → Zahnrad → Module „Offene Posten“ einschalten. Im Menü „Kassenbuch“ erscheint der neue Punkt.
- [ ] Einen offenen Posten über 100 € mit einem vergangenen Termin anlegen. Er ist als überfällig markiert und steht auf der Startseite unter „Zu erledigen“.
- [ ] Eine Zahlung über 40 € als Entwurf anlegen und buchen. Offen sind danach noch 60 €.
- [ ] Die Buchung stornieren. Offen sind wieder 100 €.
- [ ] Eine vorhandene Buchung zuordnen und die Zuordnung wieder lösen.
- [ ] Den Posten ohne weitere Zahlung abschließen. Er steht danach unter „Erledigte zeigen“.
- [ ] Unter „Wiederkehrende Buchungen“ eine monatliche Miete mit einem Termin im letzten Monat anlegen und die fälligen Entwürfe anlegen. Ein zweiter Klick legt nichts doppelt an.

## 31. Auslagen (0.4.62)

- [ ] In den Einstellungen von Finanzen unter „Auslagen einreichen (Rollen)“ eine Rolle wählen, deren Mitglieder sonst keinen Zugriff haben.
- [ ] Als Mitglied dieser Rolle anmelden. Unter Finanzen erscheinen nur die eigenen Auslagen.
- [ ] Eine Auslage mit einem Foto als Beleg einreichen. Ohne Beleg und ohne Grund wird sie nicht angenommen.
- [ ] Mit Zugriff auf Finanzen steht sie auf der Startseite unter „Zu erledigen“. Die Buchung mit dem Beleg öffnen und versuchen, sie zu buchen: Das geht erst nach der Freigabe.
- [ ] Die Auslage freigeben, in der Buchung Konto und Kategorie ergänzen und buchen. Das Mitglied sieht danach „erstattet“.
- [ ] Eine zweite Auslage mit Grund ablehnen. Das Mitglied sieht den Grund.
- [ ] Eine eigene Auslage einreichen. Der Knopf zum Freigeben fehlt.

## 32. Spenden (0.4.63)

- [ ] Unter „Module“ die Spenden einschalten und in einer Kategorie für Einnahmen „Diese Kategorie enthält Spenden“ ankreuzen.
- [ ] Unter Kassenbuch → Spenden die Angaben zum Verein und zum Finanzamt aus dem eigenen Bescheid eintragen. Mit einem Bescheid, der älter als fünf Jahre ist, lässt sich keine Bestätigung ausstellen.
- [ ] Zwei Spenden derselben Person buchen, beide auswählen und eine Bestätigung ausstellen. Die Adresse eines Mitglieds steht schon im Formular.
- [ ] Die Bestätigung ausdrucken. Sie passt auf eine Seite, dazu kommt die Anlage mit den einzelnen Spenden.
- [ ] Eine der beiden Buchungen stornieren. Das lehnt das Plugin ab, solange die Bestätigung gilt.
- [ ] Die Bestätigung mit Grund ungültig machen und eine neue ausstellen. Die neue hat die nächste Nummer.
- [ ] Den Ausdruck mit dem amtlichen Muster vergleichen und vor dem ersten echten Einsatz beim Finanzamt oder in der Steuerberatung zeigen.

## 33. Umsatzsteuer und DATEV (0.4.64)

**Umsatzsteuer**

- [ ] Unter „Module“ die Umsatzsteuer einschalten und in einer Kategorie für Einnahmen den Steuersatz 19 eintragen.
- [ ] 119,00 € auf diese Kategorie buchen. Auswertung → Umsatzsteuer zeigt 19,00 € Steuer und 100,00 € netto.
- [ ] Den Satz der Kategorie auf 7 ändern. Die alte Buchung zählt weiter mit 19 Prozent.
- [ ] Die Buchung stornieren. Die Steuer steht wieder auf 0,00 €.
- [ ] Ab 0.4.76: Eine Kassenabrechnung mit zwei Kategorien bestätigen, denen in der Hauptorganisation verschiedene Steuersätze gehören. Das Formular zeigt die Sätze und vor dem Speichern die Steuer je Satz. Danach nennt Auswertung → Umsatzsteuer dieselben Beträge. In der Unterorganisation steht der Hinweis, Sätze in Kategorien zu trennen.
- [ ] In den Einstellungen die Grenzen für Kleinunternehmer ansehen und mit der Steuerberatung klären, ob sie für den Verein zählen.

**DATEV**

- [ ] Den DATEV-Export unter „Module“ einschalten. Die Seite nennt alle Konten und Kategorien, denen noch eine Nummer fehlt.
- [ ] Beraternummer, Mandantennummer und Kontonummern vom Steuerbüro eintragen. Zum Ausprobieren gehen auch erfundene Nummern.
- [ ] Die Datei für einen Monat herunterladen und im Steuerbüro probeweise einlesen lassen. Vorher gilt der Export nicht als geprüft.

## 34. Neues Menü (0.4.65)

- [ ] Auf der Startseite von Finanzen stehen höchstens drei Menüs: „Beiträge“, „Kassenbuch“ und „Auswertung“. Ausgeschaltete Module fehlen darin.
- [ ] Das Zahnrad öffnet „Einstellungen“ mit Modulen, Tarifen, Mitgliedsnummern und allem Weiteren, was man selten ändert.
- [ ] Der letzte Eintrag dort führt zu den Einstellungen von Admidio. Von dort führt der Knopf „Module, Tarife und weitere Einstellungen“ zurück.
- [ ] Mit einem Konto anmelden, das Finanzen verwalten darf, aber kein Administrator ist. Hinter dem Zahnrad fehlen Module, Familien und Beitritt und die Einstellungen von Admidio.

## 35. Aussehen

- [ ] Die neuen Seiten auf dem Handy im eigenen Theme ansehen, hell und dunkel.

## 36. Mitgliedsnummer bei Registrierungen (0.4.73)

- [ ] In Admidio unter Einstellungen → Finanzen steht über dem Formular, welche Rollen neue Registrierungen bekommen und ob es dafür eine Nummer gibt.
- [ ] Die automatische Vergabe ist zunächst aus. Eine Testregistrierung annehmen: Die Person hat keine Nummer, und die Startseite von Finanzen zeigt unter „Zu erledigen“ die Zahl der Mitglieder ohne Mitgliedsnummer.
- [ ] Die Vergabe einschalten und noch eine Testregistrierung annehmen. Die Nummer steht sofort im Profil.
- [ ] Eine Rolle mit Mitgliedsnummer erst im Dialog nach dem Annehmen vergeben. Es gibt keine Nummer, die Person steht aber unter „Mitgliedsnummern“.

## Was schon geprüft ist

- Automatische Tests auf PostgreSQL 15 und MariaDB 10.11 mit erfundenen Daten.
- Alle Seiten von Finanzen in Handybreite mit dem Standard-Theme von Admidio. Dieses Theme hat keinen Dunkelmodus. Die dunkle Ansicht wurde deshalb mit den dunklen Farben von Bootstrap nachgestellt.
- Zwei gleichzeitig laufende Vergaben mit je 12 Personen auf beiden Datenbanken: 24 verschiedene Nummern.

## Was nicht geprüft ist

- echte Mitgliederdaten, das eigene Theme und der Betrieb auf dem eigenen Server
- die Zuwendungsbestätigung durch ein Finanzamt oder eine Steuerberatung
- die SEPA-Datei bei einer Bank (gegen das offizielle Schema ist sie automatisch geprüft, siehe [Tests](TESTING.md#sepa-schema))
- der Mitgliedsantrag im Browser auf MariaDB und das Antragsformular mit Bestätigung per E-Mail
- die Auswahl der Mitgliedschaft bei einem abgeschickten Papierantrag und im Kioskmodus
- die Seiten zu Verbänden und zur Auswahl im Antrag in der dunklen Ansicht
- die Warnung vor dem Entfernen von Mitgliedsbeitrag auf der Seite selbst, nur ihr Programmteil
