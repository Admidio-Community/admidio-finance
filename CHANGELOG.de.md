# Änderungen

[English](CHANGELOG.md) · **Deutsch**

## 0.4.80-dev.1 (01.01.2027)

- Umstieg von Mitgliedsbeitrag: Ab Version 7.0.0 lässt Mitgliedsbeitrag alle Daten stehen, solange Finanzen installiert ist. Der Assistent empfiehlt dann das Entfernen und warnt nicht mehr vor der Seite „Deinstallation“. Bei älteren Versionen bleiben alle Warnungen, und der Assistent rät zum Update. Geprüft wird der Programmcode, nicht die Versionsnummer
- Die Warnung beim Entfernen von Mitgliedsbeitrag sagt jetzt, dass die Daten bleiben, aber bis zum Schritt „Umschalten“ niemand einziehen kann
- Vergleich: neuer Hinweis bei Familien mit einem Austritt im Jahr, weil Mitgliedsbeitrag erst ab 7.0.0 mit dem Austritt des Zahlers rechnet

## 0.4.79-dev.1 (01.01.2027)

- Vergleich mit Mitgliedsbeitrag: Die Seite sagt jetzt, dass Mitgliedsbeitrag je Person einen Beitrag ohne Jahr speichert und das gewählte Jahr das Jahr seiner letzten Berechnung sein muss. Ist das gewählte Jahr nicht das laufende, erscheint eine Warnung. Die Hinweise zu Eintritt und Austritt nennen auch ein anderes Jahr als möglichen Grund. Der Vergleich bleibt für jedes Jahr möglich

## 0.4.78-dev.1 (31.12.2026)

- Umstieg von Mitgliedsbeitrag: Der Assistent warnt jetzt auch bei Version 7 vor der Seite „Deinstallation“ von Mitgliedsbeitrag, in den Schritten „Umschalten“ und „Umstieg abschließen“. Diese Seite löscht Bankdaten und Mandate, die Finanzen braucht

## 0.4.77-dev.1 (31.12.2026)

- Verbände: Der Hilfetext zu „Bei Eintritt oder Austritt im Jahr“ sagt jetzt, dass sich die Auswahl nach der Beitragsordnung des Dachverbands richtet. Voreingestellt bleibt der volle Jahresbeitrag

## 0.4.76-dev.1 (31.12.2026)

- Kassenabrechnungen mit Umsatzsteuer: Das Formular zeigt neben jeder Kategorie den Steuersatz und vor dem Bestätigen die enthaltene Steuer je Satz
- Nutzt die Hauptorganisation die Umsatzsteuer, erinnert die Seite der Unterorganisation daran, Beträge mit verschiedenen Sätzen in getrennten Kategorien zu buchen. Ohne Umsatzsteuer ändert sich nichts

## 0.4.75-dev.1 (31.12.2026)

- Unterorganisationen: Die Hauptorganisation kann für jede Unterorganisation mit gemeinsamen Finanzen oder eigenen Barkassen eine Kostenstelle wählen. Sie ist bei neuen Buchungen von dort und bei ihren Kassenabrechnungen schon ausgewählt und lässt sich weiter ändern
- Ohne Auswahl bleibt alles wie bisher. Wird die Kostenstelle gelöscht oder ausgeblendet, gilt das als keine Auswahl

## 0.4.74-dev.1 (31.12.2026)

- Kassenbuch: Administratoren können einen abgeschlossenen Monat wieder öffnen, um eine vergessene Buchung am richtigen Tag nachzutragen. Ein Grund ist Pflicht und wird festgehalten. Alle abgeschlossenen Monate danach werden mit geöffnet
- Feste Buchungen bleiben fest, es kommen nur neue dazu. Spätestens mit dem erneuten Abschluss des Monats sind auch sie fest. Eine falsche Buchung wird weiterhin storniert
- Ein Monat bleibt abgeschlossen, wenn sein Haushaltsjahr abgeschlossen, für die Kassenprüfung freigegeben oder geprüft ist oder wenn er zu einer Kassenabrechnung gehört, die bestätigt oder noch nicht entschieden ist
- Ein Kontoauszug aus einem Monat, der schon einmal abgeschlossen war, lässt sich auch nach dem Öffnen nicht löschen

## 0.4.73-dev.1 (31.12.2026)

- Neue Einstellung „Mitgliedsnummer bei angenommener Registrierung automatisch vergeben“, standardmäßig aus. Ist sie an, bekommt die nächste Nummer, wer beim Annehmen schon eine Rolle mit Mitgliedsnummer hat. Rollen, die erst danach im Dialog gewählt werden, lösen keine Nummer aus
- Über den Einstellungen und auf der Seite „Mitgliedsnummern“ zeigt Finanzen, welche Rollen neue Registrierungen bekommen und ob es dafür eine Nummer gibt
- Die Startseite zeigt unter „Zu erledigen“ jetzt, wie viele Mitglieder keine Mitgliedsnummer haben, auch ohne Kassenbuch

## 0.4.72-dev.1 (31.12.2026)

- Mitgliedsantrag: Wer in eine Rolle ohne Tarif aufgenommen wird, bekommt jetzt auch eine Mitgliedsnummer, auch wenn nur ein Verband gewählt wurde. Bisher gab es die Nummer nur mit Tarif
- Sind in den Einstellungen „Rollen mit Mitgliedsnummer“ gewählt, bekommen weiterhin nur Mitglieder dieser Rollen eine Nummer. Vorhandene Nummern bleiben unverändert

## 0.4.71-dev.1 (31.12.2026)

- Beiträge: Wer im Jahr zwischen Rollen mit Jahrestarifen derselben Tarifgruppe wechselt, zahlt jetzt nur einen davon. Bisher wurden beide voll berechnet. Die Vorschau nennt den Tarif, der nicht berechnet wird
- Neue Einstellung „Jahrestarif nach einem Rollenwechsel“: Jahresanfang (die erste Rolle des Jahres, Voreinstellung) oder Jahresende (die letzte Rolle des Jahres)
- Rollen, die jemand gleichzeitig hat, werden weiterhin alle berechnet und gemeldet. Andere Tarifgruppen sowie monatliche, vierteljährliche und halbjährliche Tarife werden wie bisher berechnet
- Gespeicherte Beiträge ändern sich nicht von selbst. Der nächste Beitragslauf eines Jahres zeigt die Unterschiede zuerst an

## 0.4.70-dev.1 (31.12.2026)

- Umstieg von Mitgliedsbeitrag: Jede Seite hinter den Schritten zeigt jetzt ihren Schritt und führt zurück und weiter zur nächsten Seite. „Weiter“ wird hervorgehoben, sobald auf der Seite nichts mehr offen ist. Abgeschlossen wird ein Schritt weiterhin nur auf der Übersicht
- Das Breadcrumb dieser Seiten beginnt immer mit Finanzen und dem Umstieg, egal welche Seiten vorher geöffnet waren

## 0.4.69-dev.1 (31.12.2026)

- Prüfer-Paket: Belege heißen jetzt nach Haushaltsjahr, Buchungsnummer und laufender Nummer, zum Beispiel `2026-0042-1.pdf`. Bisher waren die ursprünglichen Namen auch ohne Passwort lesbar
- Die ursprünglichen Namen stehen in einer neuen Spalte der verschlüsselten Buchungsliste. `SHA256.txt` und `MISSING.txt` verwenden die neuen Namen

## 0.4.68-dev.1 (31.12.2026)

- Belege: Der Server entfernt jetzt den Aufnahmeort und andere Metadaten aus Bildern (JPEG, PNG und WebP), bevor er sie speichert, auch wenn der Browser das nicht konnte. Fotos werden aufrecht gespeichert
- Ein Bild, dessen Metadaten sich nicht entfernen lassen, wird abgelehnt. Die Meldung nennt die möglichen Formate
- Schon gespeicherte Belege und PDF-Dateien werden nicht verändert

## 0.4.67-dev.1 (30.12.2026)

- Umstieg von Mitgliedsbeitrag als Assistent: sechs Schritte von der Vorbereitung bis zum Aufräumen, der Stand wird je Organisation gespeichert
- Einstellungen und Format der Mitgliedsnummern werden mit einem Klick übernommen, unklare Werte nur gemeldet
- Mehrere Familienrollen werden auf Wunsch zu einer gemeinsamen Rolle mit Tarif, der bisherige Beginn der Mitgliedschaft bleibt
- Der Einzug ist gesperrt, solange Mitgliedsbeitrag zuständig ist. Er wird mit dem Schritt „Umschalten“ frei
- Zum Schluss löscht der Assistent nach Bestätigung, was Mitgliedsbeitrag hinterlassen hat. Bankdaten, Mandate, Mitgliedsnummern und Beitrittsdatum bleiben

## 0.4.66-dev.1 (30.12.2026)

- Finanzen lässt sich jetzt auch in Admidio 6.0 aktivieren, geprüft mit 6.0.0 Beta 3. Bisher war 6.1 nötig

## 0.4.65-dev.1 (29.12.2026)

- Menü neu gegliedert: „Beiträge“, „Kassenbuch“ und „Auswertung“ mit höchstens sieben Einträgen, die Lastschrift steht jetzt unter „Beiträge“
- Neue Seite „Einstellungen“ hinter dem Zahnrad auf der Startseite mit allem, was man selten ändert. Jeder sieht dort nur, was er öffnen darf
- In den Einstellungen von Admidio führt ein Verweis zu dieser Seite

## 0.4.64-dev.1 (29.12.2026)

- Umsatzsteuer: Steuersatz je Kategorie, Auswertung nach Monat, Quartal oder Jahr und Vergleich mit den Grenzen für Kleinunternehmer
- DATEV-Export: Buchungen als Buchungsstapel für das Steuerbüro
- Die Buchungsliste in Excel und CSV zeigt Steuersatz und enthaltene Steuer, wenn die Umsatzsteuer eingeschaltet ist

## 0.4.63-dev.1 (29.12.2026)

- Spenden: Kategorien kennzeichnen und Zuwendungsbestätigungen nach amtlichem Muster drucken, einzeln oder als Sammelbestätigung

## 0.4.62-dev.1 (29.12.2026)

- Auslagen: Mitglieder gewählter Rollen reichen sie mit Beleg ein, eine andere Person gibt sie frei oder lehnt sie ab

## 0.4.61-dev.1 (29.12.2026)

- Offene Posten: festhalten, was der Verein noch bekommt oder bezahlen muss, und mit Buchungen verbinden
- Wiederkehrende Buchungen: Entwürfe für Miete und Ähnliches mit einem Klick anlegen

## 0.4.60-dev.1 (29.12.2026)

- Unterorganisationen mit eigenen Barkassen: abrechnen, bestätigen und in der Hauptorganisation als Summen buchen

## 0.4.59-dev.1 (29.12.2026)

- Unterorganisationen: Die Hauptorganisation legt fest, ob sie Finanzen getrennt, gemeinsam oder gar nicht nutzen

## 0.4.58-dev.1 (29.12.2026)

- Neue Startseite mit Beiträgen des Jahres, Kontoständen und offenen Aufgaben. Die Tarife haben einen eigenen Menüpunkt

## 0.4.57-dev.1 (29.12.2026)

- Berichte: Briefkopf und Vereinslogo in der Druckansicht. Das Logo kommt aus den Design-Einstellungen von Admidio

## 0.4.56-dev.1 (29.12.2026)

- Kassenbuch: Prüfer-Paket als verschlüsselte ZIP-Datei mit Buchungsliste, Belegen und Prüfsummen

## 0.4.55-dev.1 (29.12.2026)

- Kassenprüfung: Bericht für die Mitgliederversammlung mit Umfang, Beständen, Rückfragen und Ergebnis, zum Drucken oder als PDF speichern

## 0.4.54-dev.1 (29.12.2026)

- Kassenbuch: Kassenbericht mit Konten, steuerlichen Bereichen, Kostenstellen, Kategorien, durchlaufenden Beträgen und Vorjahr, auch bis zu einem Stichtag. Zum Drucken oder als PDF speichern
- Das Protokoll für die Übergabe des Amtes wird ohne Menü gedruckt

## 0.4.53-dev.1 (29.12.2026)

- Kassenbuch: Vertretung der Kassenführung. Eine eigene Rolle sieht alles und kann mit einem Grund für begrenzte Zeit buchen, jede Buchung ist mit „i. V.“ gekennzeichnet
- Kassenbuch: Protokoll für die Übergabe des Amtes mit Beständen, offenen Punkten und Checkliste zum Ausdrucken

## 0.4.52-dev.1 (29.12.2026)

- Kassenbuch: Jahresabschluss mit oder ohne Kassenprüfung. Er hält die Bestände aller Konten fest, warnt bei offenen Durchlaufposten und meldet spätere Abweichungen
- Kassenprüfung: E-Mails bei Freigabe, Rückfrage und Antwort, wenn die Einstellung an ist

## 0.4.51-dev.1 (29.12.2026)

- Kassenbuch: Kassenprüfung am Bildschirm. Ein abgeschlossenes Haushaltsjahr wird freigegeben, eine eigene Rolle prüft Buchungen und Belege, setzt Haken, stellt Rückfragen und schließt die Prüfung ab, vollständig oder als Stichprobe

## 0.4.50-dev.1 (29.12.2026)

- Kassenbuch: Eigene Regeln schlagen beim Buchen aus dem Kontoauszug Kategorie und Kostenstelle vor
- Kassenbuch: Namen, IBANs und Verwendungszwecke aus erledigten Umsätzen lassen sich nach einer einstellbaren Frist entfernen. Die Buchungen bleiben

## 0.4.49-dev.1 (29.12.2026)

- Kassenbuch: Eine Gutschrift aus dem Kontoauszug lässt sich direkt einem offenen Beitrag zuordnen. Die Zahlung ist damit eingetragen und gebucht. Vorschläge kommen aus der IBAN, der Mandatsreferenz und dem Namen
- Kassenbuch: Die Sammelgutschrift eines Einzugs lässt sich mit einem Tipp allen Zahlungen zuordnen, wenn der Betrag stimmt
- Kassenbuch: Eine Rücklastschrift macht den Beitrag wieder offen. Die Gebühr der Bank wird als eigener Teil gebucht

## 0.4.48-dev.1 (29.12.2026)

- Kassenbuch: Kontoauszüge einlesen, als CAMT.053 (XML oder ZIP) oder CSV. Schon bekannte Umsätze werden übersprungen, auch wenn sich Dateien überschneiden
- Kassenbuch: Jeden Umsatz neu buchen, einer vorhandenen Buchung zuordnen oder als „nicht buchen“ kennzeichnen. Eindeutige Treffer ordnet das Plugin selbst zu. Beim Buchen schlägt es die Kategorien der letzten Buchung für dieselbe Gegenseite vor
- Kassenbuch: Vergleich mit dem Kontostand der Bank, mit fehlenden Kontoauszügen und Buchungen, die auf keinem Kontoauszug stehen
- Wird eine Buchung storniert, ist ihr Umsatz wieder offen
- Zwei neue Tabellen in der Datenbank

## 0.4.47-dev.1 (29.12.2026)

- Kassenbuch: Belegnummern nach eigenem Muster. Das Muster kann das Kürzel der Kostenstelle, das Jahr und eine laufende Nummer enthalten, zum Beispiel `{KS}-{NNN}` für 100-001. Ohne Muster bleibt alles wie bisher
- Kassenbuch: Kostenstellen haben ein freiwilliges Kürzel
- Kassenbuch: Belegnummern stehen in der Buchung, in der Liste und im Export und sind Teil der Prüfsumme. Buchungen ohne Belegnummer behalten ihre bisherige Prüfsumme
- Eine neue Tabelle und zwei neue Spalten in der Datenbank

## 0.4.46-dev.1 (29.12.2026)

- Kassenbuch: Zahlungen für Beiträge kommen gleich beim Erfassen als Buchung ins Kassenbuch, wenn Zahlungen und Kassenbuch eingeschaltet sind
- Kassenbuch: Neue Seite „Beiträge verbuchen“ mit allen Zahlungen, die dort noch fehlen. Eine Lastschrift lässt sich als eine Summe buchen, so wie die Bank sie gutschreibt
- Kassenbuch: Der Anteil eines Dachverbands wird als eigener Teil gebucht. Bei einer Teilzahlung gilt er zuerst als bezahlt, bei einer Rückbuchung wird er zuletzt zurückgegeben
- Kassenbuch: Die Buchungsliste zeigt je durchlaufender Kategorie, was eingegangen, abgegangen und noch übrig ist
- Eine verbuchte Zahlung lässt sich erst löschen, wenn ihre Buchung storniert ist
- Sicherheit: Gespeicherte Texte wie Namen von Konten und Kategorien, Zweck einer Buchung, Kontoinhaber oder Nummern bei Verbänden werden in allen Formularen maskiert. Vorher konnte jemand mit Zugriff auf diese Felder über ein Anführungszeichen eigenen Programmcode in ein Formular einschleusen
- Fünf neue Spalten in der Datenbank

## 0.4.45-dev.1 (29.12.2026)

- Kassenbuch: Umbuchungen zwischen zwei Konten. Beide Seiten werden zusammen gebucht und zusammen storniert und zählen nicht als Einnahme oder Ausgabe
- Kassenbuch: Kassensturz mit Zählhilfe für Scheine und Münzen. Eine Differenz wird gleich gebucht
- Kassenbuch: Feld „Kein Beleg nötig, weil“. Buchungen ohne Beleg und ohne Grund sind in der Liste gekennzeichnet
- Kassenbuch: Buchungsliste als Excel und CSV herunterladen
- Zwei neue Spalten in der Datenbank

## 0.4.44-dev.1 (29.12.2026)

- Kassenbuch: Belege als PDF oder Bild an eine Buchung hängen, mit dem Handy auch direkt als Foto. Große Bilder verkleinert der Browser vor dem Hochladen
- Kassenbuch: Belege einer festen Buchung lassen sich nicht entfernen. Nachreichen ist möglich und wird gekennzeichnet. Die Prüfung meldet fehlende und veränderte Dateien
- Eine neue Tabelle in der Datenbank. Die Dateien liegen unter `adm_my_files/finance/receipts`

## 0.4.43-dev.1 (29.12.2026)

- Kassenbuch: Einnahmen und Ausgaben buchen, als Entwurf oder sofort. Jede Buchung bekommt eine lückenlose Nummer je Haushaltsjahr, auch wenn zwei Personen gleichzeitig buchen. Beträge lassen sich auf mehrere Kategorien aufteilen
- Kassenbuch: Feste Buchungen lassen sich nur noch stornieren. In den Einstellungen wählt der Verein, ob das sofort beim Buchen oder erst beim Monatsabschluss gilt. Bis dahin wird jede Änderung mit altem und neuem Wert festgehalten
- Kassenbuch: Kategorien und Kostenstellen anlegen, Monate abschließen, Buchungsnummern und Prüfsummen eines Jahres prüfen
- Kassenbuch: Eine Barkasse kann an keinem Tag weniger als null enthalten. Konten mit Buchungen lassen sich nicht mehr löschen
- Wer nur Rechte an einem Konto hat, sieht in Finanzen nur dessen Buchungen
- Vier neue Tabellen in der Datenbank

## 0.4.42-dev.1 (29.12.2026)

- Neues Modul „Kassenbuch“, ab Werk aus: Bankkonten, Barkassen, Rücklagen und sonstige Konten mit Anfangsbestand, Zweck und Höchstbestand anlegen
- Je Konto lässt sich festlegen, welche Rollen buchen und welche nur ansehen dürfen. Die Rechte gelten, sobald es Buchungen gibt
- Zwei neue Tabellen in der Datenbank
- Fehler behoben: Bei den Verbänden ersetzte eine Fehlermeldung das ganze Formular. Jetzt steht sie wie überall im Formular, und die Eingaben bleiben erhalten

## 0.4.41-dev.1 (29.12.2026)

- Haushaltsjahr: In den Einstellungen lässt sich der erste Monat wählen, ab Werk Januar. Die Liste „Zahlungen im Haushaltsjahr“ richtet sich danach und nennt den genauen Zeitraum. Das Beitragsjahr bleibt das Kalenderjahr, und der Stichtag für das Alter ist davon unabhängig
- Keine Änderung an der Datenbank

## 0.4.40-dev.1 (29.12.2026)

- Neue Seite „Module“ unter „Einrichtung“: Administratoren schalten Zahlungen, Lastschrift, Zahlungsaufforderungen und Verbände einzeln ein und aus. Ausgeschaltete Bereiche verschwinden aus Menü, Seiten und Listen und lassen sich auch nicht direkt aufrufen, ihre Daten bleiben erhalten
- Neue Installationen beginnen mit Tarifen, Beiträgen und Mitgliedsnummern, alles andere ist aus. Bei einem Update bleibt eingeschaltet, was schon benutzt wird
- „Lastschrift nutzen“ und „Zahlungsaufforderungen nutzen“ sind aus den Einstellungen auf die Seite „Module“ umgezogen
- Ohne Verbände berechnet Finanzen keine Verbandsbeiträge, und der Mitgliedsantrag bietet keine an
- Keine neue Tabelle, nur zwei neue Einstellungen

## 0.4.39-dev.1 (29.12.2026)

- Verbände: Die Meldeliste nennt je Person, ob es ein Eintritt, eine Änderung oder ein Austritt ist. Bei Änderungen steht dabei, welche Angaben sich geändert haben, bei Austritten der letzte Tag
- Verbände: Austritte lassen sich schon vor dem letzten Tag melden. Wer nicht mehr im Verein ist, aber keinen letzten Tag im Verband hat, wird in der Liste genannt
- Zwei neue Spalten in der Datenbank

## 0.4.38-dev.1 (29.12.2026)

- Mitgliedsantrag: Tarife für beide mit gleichem Betrag, zum Beispiel für Kinder und Jugendliche, stehen mit zwei Zeilen im Antrag: „ohne Familie im Verein“ und „Familie ist im Verein“. Nur bei der zweiten wird der Zahler abgefragt, dort ist er Pflicht
- Keine Änderung an der Datenbank

## 0.4.37-dev.1 (29.12.2026)

- Mitgliedsantrag: Tarife für beide mit gleichem Betrag, zum Beispiel für Kinder und Jugendliche, stehen nur noch einmal im Antrag. Ein Zahler aus dem Verein kann dort freiwillig genannt werden
- Mitgliedsantrag: Bei einer Staffel heißen die beiden Zeilen jetzt „erste Person der Familie“ und „weitere Person der Familie“
- Keine Änderung an der Datenbank

## 0.4.36-dev.1 (29.12.2026)

- Tarife: Ein Familientarif lässt sich im Mitgliedsantrag für beide anbieten, für den Zahler und für weitere Familienmitglieder, jeweils mit dem passenden Betrag der Staffel
- Keine Änderung an der Datenbank

## 0.4.35-dev.1 (29.12.2026)

- Mitgliedsantrag: Das Alter wird dort am selben Stichtag geprüft, mit dem auch der Beitrag berechnet wird
- Keine Änderung an der Datenbank

## 0.4.34-dev.1 (29.12.2026)

- Mitgliedsantrag: Endet der eigene Text eines Verbands ohne Punkt, wird er ergänzt, damit er nicht mit dem nächsten Satz verschmilzt
- Keine Änderung an der Datenbank

## 0.4.33-dev.1 (29.12.2026)

- Verbände: Je Verband einstellbar, ob bei Eintritt oder Austritt im Jahr der volle Beitrag gilt oder nur ein Anteil nach Monaten. Ohne Änderung bleibt es beim vollen Beitrag
- Neue Spalte in der Datenbank

## 0.4.32-dev.1 (29.12.2026)

- „Rollen prüfen“ steht nur noch im Menü, wenn in den Einstellungen Rollen dafür gewählt sind
- Keine Änderung an der Datenbank

## 0.4.31-dev.1 (29.12.2026)

- Meldelisten je Verband als Excel und CSV: noch nicht gemeldete Neuzugänge, Neuzugänge seit einem Datum und Gesamtliste für den Jahresabgleich
- Gemeldete Personen lassen sich markieren. Ändert sich die Stufe oder das Hauptmitglied, gilt die Person wieder als nicht gemeldet
- Keine Änderung an der Datenbank

## 0.4.30-dev.1 (29.12.2026)

- Tarife und Stufen der Verbände können im Mitgliedsantrag zur Auswahl stehen, mit Beträgen aus Finanzen
- Aufnahme: Finanzen trägt erst nach der Bestätigung durch den Vorstand Tarif, Zahler und Verbandsstufe ein
- Hinweis für den Vorstand, ob der im Antrag genannte Zahler im Verein bekannt ist

## 0.4.29-dev.1 (29.12.2026)

- Neu: Verbände, in denen Mitglieder zusätzlich Mitglied sind oder an die der Verein sie meldet, mit beliebig vielen Stufen
- Verbandsnummer, Hauptmitglied, Nachweis und Einwilligung je Person, Übernahme aller Mitglieder einer Rolle
- Der Verein kann den Verbandsbeitrag mit einziehen. Höchstbetrag, Abrunden und Ermäßigungen ändern ihn nicht
- Auswertung: Beträge für Verbände stehen getrennt von den Einnahmen des Vereins
- Drei neue Tabellen in der Datenbank

## 0.4.28-dev.1 (28.12.2026)

- Lastschrift: neue Mandatsreferenzen können die Mitgliedsnummer statt der internen Nummer enthalten (neue Einstellung, ab Werk wie bisher)
- Lastschrift: Namen der Personen im Verwendungszweck (neue Einstellung, ab Werk aus)
- Referenzen aus gespeicherten Einzügen werden nicht neu vergeben, auch wenn sie in keinem Profil mehr stehen
- Keine Änderung an der Datenbank

## 0.4.27-dev.1 (28.12.2026)

- Umstieg von Mitgliedsbeitrag: vorgeschlagene Tarife lassen sich auswählen und gesammelt anlegen, vorhandene werden erkannt
- Warnung in der Plugin-Verwaltung, bevor Mitgliedsbeitrag entfernt wird
- Keine Änderung an der Datenbank

## 0.4.26-dev.1 (28.12.2026)

- Neue Seite „Rollen prüfen“: meldet Mitglieder ohne Rolle mit Tarif und Personen in mehreren Rollen, die sich ausschließen
- Zwei neue Einstellungen dazu, beide ohne Auswahl ausgeschaltet
- Keine Änderung an der Datenbank

## 0.4.25-dev.1 (28.12.2026)

- Neue Seite „Beitrittsdatum nachtragen“: schlägt für alle Mitglieder ohne Beitrittsdatum den Beginn der Mitgliedschaft vor und trägt ihn nach Bestätigung ein
- Keine Änderung an der Datenbank

## 0.4.24-dev.1 (28.12.2026)

- Mitgliedsantrag: Die Aufnahme-Mail kann die Mitgliedsnummer enthalten, Platzhalter `#member_number#`
- Zusammen mit der passenden Fassung des Mitgliedsantrags lässt sich im Antrag freiwillig ein Beitragszahler nennen
- Keine Änderung an der Datenbank von Finanzen

## 0.4.23-dev.1 (28.12.2026)

- Verbindung mit dem Mitgliedsantrag (DeclarationOfMembership): Beim Aufnehmen trägt Finanzen Beitragszahler, Mitgliedsnummer und Beitrittsdatum ein. Dafür braucht es auch dort eine Fassung mit dieser Verbindung
- Neue Einstellung: Als Eintritt gilt der Tag der Aufnahme oder das Datum des Vorstandsbeschlusses
- Beide Plugins funktionieren weiterhin auch allein
- Keine Änderung an der Datenbank

## 0.4.22-dev.1 (28.12.2026)

- Konto und Mandat: Die Frage „Was ist passiert?“ erscheint nur noch, wenn es schon ein Mandat gibt und damit etwas auszuwählen ist
- Keine Änderung an der Datenbank

## 0.4.21-dev.1 (28.12.2026)

- „Neue Mitglieder“ prüft und ergänzt jetzt auch E-Mail, Adresse und die Zahl im Profilfeld, wenn ein Tarif damit rechnet
- Nutzt der Verein Lastschrift, zeigt die Seite fehlende oder unvollständige Kontodaten und führt direkt zu Konto und Mandat
- E-Mail, Adresse und Konto werden nur bei Personen geprüft, die selbst zahlen
- Keine Änderung an der Datenbank

## 0.4.20-dev.1 (28.12.2026)

- „Neue Mitglieder“: Auch ein fehlendes Geburtsdatum lässt sich dort eintragen. Das Formular zeigt jetzt alles, was als fehlend gemeldet ist
- Bei vollständigen Personen heißt der Knopf „Beitragszahler festlegen“ statt „Ergänzen“
- Keine Änderung an der Datenbank

## 0.4.19-dev.1 (28.12.2026)

- „Familien und Beitritt“ legt das Profilfeld „Beitrittsdatum“ auf Wunsch selbst an
- Mandatsdatum, Fälligkeitsdatum und Zahlungsdatum stehen dort nicht mehr zur Auswahl, außer eines davon ist schon gewählt
- Keine Änderung an der Datenbank

## 0.4.18-dev.1 (28.12.2026)

- Neue Seite „Neue Mitglieder“ im Menü „Beiträge“: wer vor Kurzem in eine Rolle mit Tarif gekommen ist und was noch fehlt
- Beitragszahler, Beitrittsdatum und Mitgliedsnummer lassen sich dort in einem Schritt ergänzen, ohne dass Vorhandenes überschrieben wird
- Vergeben zwei Personen gleichzeitig Mitgliedsnummern, wartet die zweite, bis die erste fertig ist
- Keine Änderung an der Datenbank

## 0.4.17-dev.1 (28.12.2026)

- Neue Seite „Beitragsanalyse“ im Menü „Beiträge“: wie viel jeder Tarif einbringt, wie viel davon bezahlt und wie viel offen ist, auch als Excel und CSV
- Nutzt der Verein Lastschriften, stehen Zahler mit und ohne IBAN getrennt
- Die Seite zeigt nur Summen und keine Namen
- Keine Änderung an der Datenbank

## 0.4.16-dev.1 (28.12.2026)

- Neue Seite „Bezahlte Beiträge übernehmen“ unter „Umstieg von Mitgliedsbeitrag“: Zahlungen aus Mitgliedsbeitrag werden nach Bestätigung bei den gespeicherten Beiträgen erfasst
- Weicht der Betrag ab oder war die Zahlung in einem anderen Jahr, ist sie nicht vorausgewählt. Beiträge, zu denen es schon Zahlungen gibt, werden nicht noch einmal erfasst
- Jede Übernahme lässt sich zurücknehmen, solange das Jahr offen ist und es keine Rückbuchung dazu gibt
- Datenbank: eine neue Spalte bei den Zahlungen, die zusammengehörende Übernahmen kennzeichnet

## 0.4.15-dev.1 (28.12.2026)

- Zahlungsaufforderungen per E-Mail für Zahler, die ihren Beitrag überweisen: Auswahl der Personen, Tag „Bitte zahlen bis“, anpassbarer Text, Versand erst nach Bestätigung
- Wer schon aufgefordert wurde oder per Lastschrift zahlt, ist nicht vorausgewählt, lässt sich aber auswählen
- Liste für Serienbriefe an Zahler ohne gültige E-Mail-Adresse
- Neue Einstellung „Zahlungsaufforderungen nutzen“, ab Werk aus
- Die Einstellungen zu Name, IBAN und BIC des Vereins gelten jetzt für Lastschrift und Zahlungsaufforderungen und heißen deshalb nicht mehr „Lastschrift: …“
- Datenbank: zwei neue Spalten bei den Beiträgen (letzte Aufforderung, letzter Fehler)

## 0.4.14-dev.1 (28.12.2026)

- Das Menü der Startseite ist in die Gruppen „Beiträge“, „Lastschrift“ und „Einrichtung“ gegliedert
- Keine Änderung an der Datenbank

## 0.4.13-dev.1 (28.12.2026)

- Neue Seite „Mitgliedsnummern“: zeigt, wer noch keine Nummer hat, und vergibt die fehlenden nach Bestätigung
- Das Profilfeld legt ein Administrator an, falls es fehlt. Es ist dasselbe wie in Mitgliedsbeitrag und bleibt beim Entfernen von Finanzen erhalten
- Neue Einstellungen „Rollen mit Mitgliedsnummer“ und „Format der Mitgliedsnummer“
- Doppelte Nummern werden gemeldet, aber nicht geändert
- Keine Änderung an der Datenbank

## 0.4.12-dev.1 (28.12.2026)

- Zahlungen gibt es jetzt als zwei Listen: „Zahlungen zum Beitragsjahr“ und „Zahlungen im Haushaltsjahr“ (1. Januar bis 31. Dezember)
- Die Mitgliedsnummer des Zahlers steht in allen Listen, sobald es das Profilfeld gibt. Finanzen legt es noch nicht an und vergibt noch keine Nummern
- Keine Änderung an der Datenbank

## 0.4.11-dev.1 (28.12.2026)

- Listen als Excel und CSV herunterladen: Beiträge und Zahlungen eines Jahres, Kontrollliste zu einem Einzug und Liste für Serienbriefe an alle, die keine E-Mail bekommen konnten
- Die Listen zu einem Einzug bekommen nur Personen, die Kontodaten verwalten dürfen. Die vollständige IBAN steht nur in der Kontrollliste, nach dem Abschluss des Einzugs auch dort gekürzt
- Texte in den Listen können nie als Formel ausgeführt werden
- Keine Änderung an der Datenbank

## 0.4.10-dev.1 (28.12.2026)

- Neuer erster Schritt beim Einzug, „Zahler informieren“: schickt jedem Zahler nach Bestätigung eine E-Mail mit Betrag, Tag, Mandatsreferenz und Gläubiger-ID. Niemand bekommt sie zweimal, fehlgeschlagene lassen sich wiederholen
- Wer keine gültige E-Mail-Adresse hat, steht in einer eigenen Liste
- Betreff und Text kann jeder Verein ändern. Fehlt eine Pflichtangabe im Text, wird er nicht gespeichert. Die IBAN steht immer nur gekürzt in der E-Mail
- Hinweis, wenn weniger als 14 Tage bis zur Abbuchung bleiben oder ein Einzug verworfen wird, über den schon informiert wurde
- Zwei neue Spalten in der Tabelle der Lastschriften

## 0.4.9-dev.1 (28.12.2026)

- Neue Seite „Lastschrift einziehen“: Fälligkeit wählen, prüfen, wer eingezogen werden kann, und die SEPA-Datei für die Bank herunterladen (Format pain.008.001.08)
- Fehlt bei jemandem etwas, bleibt nur diese Person aus der Datei. Ist ein Mandat seit mehr als 36 Monaten nicht benutzt, wird sie ausgelassen. Ist der letzte Einzug nicht bekannt, warnt Finanzen nur
- Kontowechsel und geänderte Mandatsreferenzen stehen in der Datei und werden nach dem Abschluss aus dem Profil gelöscht
- Einzug abschließen: trägt alle Beiträge als bezahlt ein. Danach bleiben beim Einzug nur die letzten vier Stellen der IBAN gespeichert
- Während ein Einzug läuft, sind seine Beiträge gegen Änderungen und einen zweiten Einzug geschützt. Ein Einzug lässt sich verwerfen, solange er nicht abgeschlossen ist
- Seite und Datei sind nur für Personen, die Kontodaten verwalten dürfen
- Vier neue Einstellungen für Name, Gläubiger-ID, IBAN und BIC des Vereins, zwei neue Tabellen
- Die Vorabinformation an die Zahler verschickt Finanzen noch nicht. Die Datei wurde weder gegen das offizielle Schema noch bei einer Bank geprüft

## 0.4.8-dev.1 (28.12.2026)

- Neue Einstellung „Rollen, die Kontodaten verwalten“: Diese Rollen sehen die ganze IBAN und können Konto und Mandat ändern, aber keine anderen Profildaten. Ab Werk ist keine Rolle gewählt

## 0.4.7-dev.1 (28.12.2026)

- Neue Seite „Kontodaten und Mandate“: zeigt je Zahler, ob eine Lastschrift möglich ist und was fehlt. Geprüft werden IBAN, BIC, Mandatsreferenz und Datum des Mandats
- Konto und Mandat bearbeiten, getrennt nach „berichtigen“, „neues Konto, das Mandat gilt weiter“ und „neues Mandat“. Bei einem Kontowechsel merkt sich Finanzen die Angaben, die die Bank beim nächsten Einzug braucht
- Fehlende Mandatsreferenzen gesammelt vergeben, vorhandene bleiben unverändert
- Es werden dieselben Profilfelder wie in Mitgliedsbeitrag benutzt. Fehlen sie, legt ein Administrator sie auf Knopfdruck an
- Zwei neue Einstellungen: „Lastschrift nutzen“, ab Werk aus, und „Anfang der Mandatsreferenz“
- Keine neuen Tabellen. Eine Datei für die Bank erstellt Finanzen noch nicht

## 0.4.6-dev.1 (28.12.2026)

- Zahlungen je Beitrag erfassen: ganz, in Teilen und als Rückbuchung. „Beiträge“ zeigt, was offen, bezahlt oder zu viel bezahlt ist
- Sammelerfassung für alle, die ihren offenen Betrag vollständig bezahlt haben
- Beiträge mit Zahlungen ändert der Beitragslauf nicht mehr von selbst, er meldet sie. Löschen lassen sie sich nicht
- Jahr abschließen: Beiträge sind danach gegen Änderungen gesperrt, Zahlungen lassen sich weiter erfassen. Nur Administratoren öffnen ein Jahr wieder, mit Begründung
- Neue Einstellung „Beiträge aufbewahren (Jahre)“, Vorgabe 10. Abgelaufene Beiträge zeigt Finanzen an und löscht sie erst nach Bestätigung durch einen Administrator
- Zwei neue Tabellen, das Update legt sie an

## 0.4.5-dev.1 (28.12.2026)

- Neuer Beitragslauf: zeigt vor dem Speichern, welche Beiträge neu, geändert, unklar, von Hand geändert oder nicht mehr berechnet sind
- Der Beitragslauf lässt sich beliebig oft wiederholen. Je Zahler und Jahr gibt es nur einen Beitrag, von Hand geänderte bleiben erhalten, gelöscht wird nichts
- Unklare Beiträge werden nicht gespeichert. Ist ein Tarif oder die Beziehung zum Zahler unvollständig, wird gar nichts gespeichert
- Neue Seite „Beiträge“ mit den gespeicherten Beiträgen je Jahr. Betrag und Beitragstext lassen sich mit einem Grund von Hand ändern und wieder zurücksetzen
- Der Beitragstext entsteht aus den Texten der Tarife und dem Jahr
- Eine neue Tabelle, das Update legt sie an. Beim Entfernen des Plugins werden die gespeicherten Beiträge gelöscht

## 0.4.4-dev.1 (28.12.2026)

- Neue Seite „Familien übernehmen“ für Vereine mit Mitgliedsbeitrag: schlägt je Familienrolle den Beitragszahler vor, verknüpft eindeutige Familien gesammelt und lässt jede Übernahme wieder zurücknehmen
- Unklare Familien werden nie geraten: mehrere Leiter, niemand mit IBAN, zwei Familienrollen oder schon ein anderer Zahler
- Neue Seite „Vergleich mit Mitgliedsbeitrag“: gespeicherter Beitrag neben der Vorschau, je Zahler gleich, erklärt oder offen
- Beide Seiten sind unter „Umstieg von Mitgliedsbeitrag“ zu finden und nur für Administratoren
- Zwei neue Tabellen, das Update legt sie an. Tarife und Beiträge ändern sich nicht

## 0.4.3-dev.1 (28.12.2026)

- „Familien und Beitritt“ erklärt, welche Profilfelder für das Beitrittsdatum zur Wahl stehen, und führt zu den Profilfeldern. Der leere Eintrag heißt jetzt „Beginn der Rolle“
- Hilfetext und Doku empfehlen ein eigenes Profilfeld für das Eintrittsdatum, weil der Beginn der Rolle nach einem Rollenwechsel abweichen kann

## 0.4.2-dev.1 (28.12.2026)

- Neues Feld „Tarifgruppe“, zum Beispiel Verein und Verband. Innerhalb einer Gruppe soll je Person nur ein Tarif gelten, zwischen Gruppen wird addiert. Bestehende Tarife gehören nach dem Update zur Gruppe „Verein“, die Beträge ändern sich nicht
- Die Tarifseite warnt, wenn sich Altersgrenzen in einer Gruppe überschneiden oder Lücken lassen
- Die Vorschau meldet, wenn für eine Person mehrere Tarife einer Gruppe gelten
- Fehlendes Geburtsdatum: eine Zeile je Person mit der betroffenen Gruppe, eigener Text bei unsicherem Platz in der Staffel. Der Platz wird nur gemeldet, wenn er den Betrag ändern kann
- Unklare Summen sind als „vorläufig“ gekennzeichnet

## 0.4.1-dev.1 (28.12.2026)

- Karten sind nur noch so hoch wie ihr Inhalt, auch in Themes, die dem Inhaltsbereich eine feste Höhe geben
- Gleichmäßiger Abstand zwischen den Tarifkarten und den Regeln für alle Tarife

## 0.4.0-dev.1 (28.12.2026)

- Neue Einstellung am Familientarif: „Gilt erst ab 2 Personen“. Einzelne zahlen dann ihre übrigen Tarife, zum Beispiel den Mitgliedsbeitrag, auch ohne Geburtsdatum
- Bei bestehenden Tarifen ist die Einstellung nach dem Update aus, es ändert sich also nichts

## 0.3.1-dev.1 (28.12.2026)

- Hinweise zu unklaren Zahlern nennen je Person die eingetragenen Zahler und die Lösung
- Eigener Hinweis, wenn sich zwei Personen gegenseitig als Zahler eintragen
- Bei zwei möglichen Zahlern wird keiner von beiden berechnet, bis klar ist, wer zahlt
- Hinweis, wenn der gewählte Beziehungstyp gelöscht wurde
- „Neu anlegen: Beitragszahler“ bleibt wählbar, wenn schon ein anderer Beziehungstyp ausgewählt ist

## 0.3.0-dev.1 (28.12.2026)

- Anleitung und Checkliste für den Umstieg von Mitgliedsbeitrag
- Seite mit Vorschlägen für Tarife und Einstellungen aus den Rollen von Mitgliedsbeitrag, nur lesend
- Die Karte eines Familientarifs zeigt immer, welche Tarife er ersetzt, auch wenn es keiner ist
- Hilfetexte sprechen vom Beitragszahler statt vom Hauptmitglied

## 0.2.0-dev.1 (28.12.2026)

- Beitragsvorschau für echte Mitglieder, ohne etwas zu speichern
- Familien über den Beziehungstyp „Beitragszahler“, Beitrittsdatum aus einem Profilfeld
- Tatsächlicher Geburtstag als Stichtag, Berechnung nach Monaten
- Austritt und Ende einer Rolle anteilig, einmalige Beiträge nur im Eintrittsjahr
- Familientarife können andere Tarife ersetzen
- Die Einstellung „Beginn des Beitrags“ entfällt

## 0.1.0-dev.1 (28.12.2026)

Erstes Gerüst: Menü, Einstellungen, Tarifliste, Rechenkern, Tests, Deutsch und Englisch.
