# Anleitung zu Finanzen

Ausführliche Anleitung zum Plugin `finance` für Admidio 6.0 und 6.1. Überblick, Voraussetzungen und Installation stehen in der [README](../README.de.md), Schritte zum Testen in der [Prüfanleitung](PRUEFUNG.md).

**Inhalt**

- [Was diese Version kann](#was-diese-version-kann)
- [Was sie noch nicht kann](#was-sie-noch-nicht-kann)
- [So wird gerechnet](#so-wird-gerechnet)
- [Module](#module)
- [Kontodaten und Mandate](#kontodaten-und-mandate)
- [Lastschrift einziehen](#lastschrift-einziehen)
- [Zahlungsaufforderungen](#zahlungsaufforderungen)
- [Neue Mitglieder](#neue-mitglieder)
- [Mitgliedsnummern](#mitgliedsnummern)
- [Verbände](#verbände)
- [Mitgliedschaft im Mitgliedsantrag wählen](#mitgliedschaft-im-mitgliedsantrag-wählen)
- [Rollen prüfen](#rollen-prüfen)
- [Listen herunterladen](#listen-herunterladen)

## Was diese Version kann

- Menüeintrag „Finanzen“ für Administratoren und für Rollen, die in den Einstellungen gewählt werden
- Tarifliste je Organisation: anlegen, ändern, löschen
- Beitragsarten: fester Betrag (auch 0 und negativ), Prozent, Betrag × Profilfeld, Staffel nach dem Platz in der Familie
- Bedingungen: Rolle, Alter, Familie erst ab 2 Personen, Zusammensetzung der Familie, gültige Jahre
- Familientarife können andere Tarife ersetzen
- Tarifgruppen, zum Beispiel Verein und Verband: innerhalb einer Gruppe soll je Person nur ein Tarif gelten, zwischen Gruppen wird addiert
- Prüfung der Tarifliste auf überlappende Altersgrenzen und Lücken
- Familien über einen Beziehungstyp von Admidio, Beitrittsdatum aus einem Profilfeld
- Beitragsvorschau je Jahr mit Hinweisen zu unklaren Fällen
- Beitragslauf: Beiträge eines Jahres prüfen und speichern, beliebig oft wiederholbar, einzelne Beiträge mit Begründung von Hand ändern
- Zahlungen, Teilzahlungen und Rückbuchungen erfassen, einzeln oder gesammelt
- Jahre abschließen und so gegen Änderungen sperren
- Kontodaten und Mandate prüfen, bearbeiten und Mandatsreferenzen vergeben (Modul „Lastschrift“)
- Lastschrift einziehen: Fälligkeit wählen, SEPA-Datei für die Bank erstellen, Einzug abschließen
- Verbände: zusätzliche Mitgliedschaft in einem Verband mit eigenen Stufen, Verbandsnummer und Hauptmitglied, mit oder ohne Einzug des Verbandsbeitrags
- Beitragsanalyse: Summen nach Tarif, Anteil der bezahlten Beiträge, Aufteilung nach Lastschrift und Überweisung, ohne Namen
- Beiträge, Zahlungen und Einzüge als Excel oder CSV herunterladen
- Neue Mitglieder: sehen, was noch fehlt, und Geburtsdatum, Beitragszahler, Beitrittsdatum und Mitgliedsnummer in einem Schritt ergänzen
- Mitgliedsnummern vergeben
- Beitrittsdatum für alle vorhandenen Mitglieder gesammelt nachtragen
- Zahlungen, Lastschrift, Zahlungsaufforderungen und Verbände einzeln als Module ein- und ausschalten
- Aufbewahrungsfrist je Verein einstellen (Einstellungen, Erweiterungen, Finanzen). Gelöscht wird nur nach Bestätigung. Die Frist gilt nur für Beiträge und Zahlungen in Finanzen, nicht für Profile in Admidio
- Assistent für den Umstieg von Mitgliedsbeitrag: Einstellungen übernehmen, Vorschläge für Tarife, Familienrollen in Beitragszahler umwandeln, Beiträge alt gegen neu vergleichen, bezahlte Beiträge übernehmen, alte Daten aufräumen, siehe [docs/UMSTIEG-MITGLIEDSBEITRAG.md](UMSTIEG-MITGLIEDSBEITRAG.md)
- Regeln für alle Tarife: Stichtag oder Geburtstag, Jahrestarif nach einem Rollenwechsel, Mindestbetrag, Höchstbetrag, Abrunden
- Rechenkern mit automatisierten Tests
- Deutsch (Du und Sie) und Englisch

## Was sie noch nicht kann

Zahlungen werden von Hand oder beim Abschluss eines Einzugs erfasst. E-Mails an die Zahler verschickt das Plugin nur, wenn jemand es beim Einzug bestätigt. E-Mails zur Kassenprüfung gehen an die zuständigen Rollen, wenn die Einstellung dafür an ist. Eine Verbindung zur Bank hat es nicht, die SEPA-Datei reicht der Verein selbst ein. An den Mitgliedern ändert es nur die Beziehungen zum Beitragszahler, wenn ein Administrator sie unter „Familien übernehmen“ bestätigt, die Mitgliedsnummer, wenn jemand sie unter „Mitgliedsnummern“ vergibt, die Profilfelder für Konto und Mandat, wenn jemand sie unter „Kontodaten und Mandate“ bearbeitet oder einen Einzug abschließt, und fehlende Angaben, wenn jemand sie unter „Neue Mitglieder“ oder „Beitrittsdatum nachtragen“ einträgt oder jemanden über den Mitgliedsantrag aufnimmt. Wie sich die letzten Versionen prüfen lassen, steht in [docs/PRUEFUNG.md](PRUEFUNG.md). Rechnungen im steuerlichen Sinn schreibt es nicht. Wie Bausteine aus dem Plugin Mitgliedsbeitrag dazukommen sollen, beschreibt der [Übernahmeplan](UEBERNAHMEPLAN-MITGLIEDSBEITRAG.md). Alle offenen Punkte und die Entscheidungen stehen in [docs/OFFENE-FRAGEN.md](OFFENE-FRAGEN.md).

## So wird gerechnet

1. Für jeden Monat des Jahres wird festgestellt, welche Tarife gelten: nach Rolle, Alter, Größe und Zusammensetzung der Familie. Tarife, die ein Familientarif ersetzt, fallen für diese Personen weg.
2. Feste Beträge und Staffeln werden bei Eintritt oder Austritt im Jahr nach dem Beitragszeitraum gekürzt. Jährliche Beiträge und Beträge × Profilfeld werden nicht gekürzt. Einmalige Beiträge fallen nur im Eintrittsjahr an.
3. Danach wirken die Prozentsätze nacheinander.
4. Zum Schluss kommen einmal je Zahler: Höchstbetrag, Abrunden, Mindestbetrag.

### Beitrittsdatum

Empfohlen ist immer ein eigenes Profilfeld. Unter Finanzen → Zahnrad → Familien und Beitritt legst du es mit „Neu anlegen: Beitrittsdatum“ an oder wählst ein vorhandenes Feld mit dem Datentyp „Datum“ aus. Das Feld bleibt erhalten, wenn das Plugin entfernt wird.

Ohne Auswahl, oder wenn das Feld bei einem Mitglied leer ist, zählt der Beginn der Rollenzugehörigkeit. Wechselt jemand die Rolle, beginnt die neue Zugehörigkeit später als der echte Eintritt in den Verein. Dann kann das Plugin den Beitrag im Wechseljahr kürzen und einmalige Beiträge wie eine Aufnahmegebühr noch einmal berechnen. Mit einem eigenen Profilfeld passiert das nicht.

Für alle vorhandenen Mitglieder trägst du das Datum unter „Familien und Beitritt“ → „Beitrittsdatum nachtragen“ gesammelt ein. Vorgeschlagen ist, seit wann jemand ohne Lücke in einer Rolle mit Tarif ist. Eingetragen wird nur, was angehakt ist, höchstens 200 auf einmal. Vorhandene Daten bleiben unverändert. Wer später in eine weitere Rolle mit Tarif gekommen ist, ist markiert und nicht angehakt, weil auch dieser Tarif dann ab dem Beitritt zählt.

### Weitere Regeln

Beginn ist das Beitrittsdatum, ohne diese Angabe der Beginn der Rolle. Ende ist das Ende der Rolle. Bei einem Familienbeitrag zählen die Daten des Beitragszahlers, bei der Staffel die Daten jeder Person. In der Staffel steht der Beitragszahler zuerst, danach die übrigen nach Alter, Ältere zuerst. Wechselt jemand im Jahr zwischen Rollen mit Jahrestarifen derselben Gruppe, wird nur einer davon berechnet: je nach Einstellung der der ersten Rolle des Jahres (Voreinstellung) oder der der letzten. Die Vorschau nennt den anderen. Gelten für eine Person gleichzeitig mehrere Tarife einer Gruppe, werden alle berechnet, gemeldet und die Summe als vorläufig gekennzeichnet. Dasselbe gilt, wenn ein nötiges Geburtsdatum fehlt. Prozentsätze, einmalige Beiträge, Beträge × Profilfeld und negative Beträge gehören zu keiner Gruppe. Unklare Familien werden nicht geschätzt, sondern gemeldet und nicht berechnet.

### Module

Immer dabei sind Tarife, Beiträge, Beitragsanalyse, neue Mitglieder und Mitgliedsnummern. Alles andere schaltet ein Administrator unter Finanzen → Zahnrad → Module ein:

| Modul | Wofür | Braucht |
| --- | --- | --- |
| Zahlungen | Zahlungen zu den Beiträgen erfassen, offene Beträge sehen | – |
| Lastschrift | Kontodaten, Mandate und SEPA-Datei | Zahlungen |
| Zahlungsaufforderungen | E-Mails an Zahler, die überweisen | Zahlungen |
| Verbände | Dachverbände mit Stufen, Nummern und Meldeliste | – |
| Kassenbuch | gebaut, aber noch nicht vollständig getestet: Konten, Kategorien, Kostenstellen, Buchungen, Belege, Belegnummern nach eigenem Muster, Umbuchungen, Kassensturz, Storno, Monatsabschluss, Kassenprüfung mit Haken und Rückfragen, Jahresabschluss, Vertretung, Protokoll für die Übergabe des Amtes, Kassenbericht mit Vorjahr und Stichtag, Bericht der Kassenprüfung, verschlüsseltes Prüfer-Paket, Buchungsliste, Zahlungen für Beiträge und Kontoauszüge (CAMT.053 und CSV) mit Abgleich und Zuordnung zu Beiträgen, Umsatzsteuer und DATEV-Export | – |

- Eine neue Installation beginnt ohne Module. Bei einem Update auf 0.4.40 bleibt eingeschaltet, was schon benutzt wird.
- Für Unterorganisationen legt die Hauptorganisation unter Finanzen → Zahnrad → Unterorganisationen fest, ob sie Finanzen getrennt, gemeinsam, nur für eigene Barkassen oder gar nicht nutzen. Vorgabe ist „Getrennt“. Bei „Gemeinsam“ sehen Mitgliedsanträge der Unterorganisation keine Tarife aus Finanzen. Völlig getrennte Vereine in einer Installation sind nicht vorgesehen, weil sich Haupt- und Unterorganisationen in Admidio Kontakte teilen können.
- Auf derselben Seite lässt sich für „Gemeinsam“ und „Nur eigene Barkassen“ eine Kostenstelle vorschlagen. Sie ist bei neuen Buchungen aus der Unterorganisation und beim Bestätigen ihrer Kassenabrechnungen schon ausgewählt und lässt sich ändern.
- Eine Unterorganisation mit eigenen Barkassen schließt ihre Monate ab und schickt eine Kassenabrechnung an die Hauptorganisation. Diese bestätigt sie und bucht dabei die Summen je Kategorie, oder gibt sie mit Begründung zurück. Einzelbuchungen und Belege sieht die Hauptorganisation nur, wenn das eingeschaltet ist. In der Hauptorganisation steht eine Barkasse mit demselben Anfangsbestand für alle Barkassen der Unterorganisation. Geld zwischen beiden buchen beide Seiten, bei der Hauptorganisation als Umbuchung.
- Bevor ein Bild als Beleg gespeichert wird, werden der Aufnahmeort und andere Metadaten entfernt. Ein Bild, bei dem das nicht geht, wird abgelehnt. PDF-Dateien werden unverändert gespeichert, ihre Metadaten wie der Name des Verfassers bleiben also erhalten. Auch Belege, die vor 0.4.68 gespeichert wurden, bleiben unverändert und können den Aufnahmeort noch enthalten.
- Im Prüfer-Paket heißen die Belege nach Haushaltsjahr, Buchungsnummer und laufender Nummer, zum Beispiel `2026-0042-1.pdf`, weil die Dateinamen einer verschlüsselten ZIP-Datei auch ohne Passwort lesbar sind. Die ursprünglichen Namen stehen in der verschlüsselten Buchungsliste. Pakete, die vor 0.4.69 erstellt wurden, enthalten noch die ursprünglichen Namen.
- Einen abgeschlossenen Monat können Administratoren unter „Abschluss und Prüfung“ mit einem Grund wieder öffnen, um eine vergessene Buchung nachzutragen. Alle späteren Monate werden mit geöffnet. Feste Buchungen bleiben fest, für Fehler gibt es weiterhin nur das Storno. Das geht nicht, wenn das Haushaltsjahr abgeschlossen, für die Kassenprüfung freigegeben oder geprüft ist oder der Monat zu einer eingereichten oder bestätigten Kassenabrechnung gehört. Eine Freigabe zur Prüfung oder eine Abrechnung muss dafür zuerst zurückgenommen oder zurückgegeben werden.
- „Offene Posten“ ist ein eigenes Modul. Dort steht, was der Verein noch bekommt oder bezahlen muss. Was davon offen ist, ergibt sich aus den zugeordneten Buchungen. Wiederkehrende Buchungen wie die Miete werden nur als Entwurf angelegt, und auch das erst nach einem Klick.
- Auslagen reichen Mitglieder der Rollen ein, die unter „Auslagen einreichen (Rollen)“ gewählt sind. Sie sehen nur ihre eigenen. Freigeben muss sie eine andere Person mit Zugriff auf Finanzen, erst dann lässt sich die Erstattung buchen. Eine E-Mail wird dabei nicht verschickt.
- Spenden stehen unter Kassenbuch → Spenden, sobald ihre Kategorie gekennzeichnet ist. Die Zuwendungsbestätigung folgt dem Muster des Bundesministeriums der Finanzen vom 7. November 2013 und wird nach dem Ausdruck von Hand unterschrieben. Beiträge und Sachspenden bestätigt das Plugin nicht. Was auf einer Bestätigung stand, bleibt gespeichert, auch wenn sie später ungültig gemacht wird.
- Beim Bestätigen einer Kassenabrechnung zeigt das Formular mit eingeschalteter Umsatzsteuer den Satz jeder Kategorie und die enthaltene Steuer je Satz. Die Unterorganisation bucht Beträge mit verschiedenen Sätzen in getrennten Kategorien, weil nur Summen je Kategorie ankommen.
- Für die Umsatzsteuer bekommt eine Kategorie einen Steuersatz. Jede Buchung merkt sich ihren Satz, spätere Änderungen wirken nur auf neue Buchungen. Die Seite zeigt Steuer und Vorsteuer je Monat, Quartal oder Jahr nach dem Tag der Zahlung und vergleicht den Umsatz mit den einstellbaren Grenzen für Kleinunternehmer. Ob der Verein steuerpflichtig ist, beurteilt das Plugin nicht, und eine Voranmeldung verschickt es nicht.
- Der DATEV-Export schreibt feste Buchungen als Buchungsstapel (Format 700, Buchungsstapel 13). Die Kontonummern nennt das Steuerbüro. Anfangsbestände und Belege sind nicht enthalten. In DATEV eingelesen wurde noch keine Datei.
- Ausgeschaltete Module verschwinden aus Menü, Seiten und Listen, und ihre Seiten lassen sich auch nicht direkt aufrufen. Die Daten bleiben erhalten und sind nach dem Einschalten wieder da.
- Ohne das Modul „Verbände“ berechnet Finanzen keine Verbandsbeiträge. Schon gespeicherte Beiträge ändern sich erst mit dem nächsten Beitragslauf.
- Finanzen und das Plugin Mitgliedsantrag laufen auch jeweils allein.

### Kontodaten und Mandate

Die Seite erscheint mit dem Modul „Lastschrift“. Die Angaben stehen in den Profilfeldern, die auch Mitgliedsbeitrag benutzt, und bleiben beim Entfernen von Finanzen erhalten.

- Sehen können die Seite alle, die Finanzen benutzen dürfen, mit gekürzter IBAN. Die ganze IBAN sehen und die Angaben ändern kann nur, wer in Admidio alle Profile bearbeiten darf oder eine der „Rollen, die Kontodaten verwalten“ hat. Diese Rollen brauchen zusätzlich Zugriff auf Finanzen und erlauben keine Änderung anderer Profildaten.
- Die IBAN wird auf Aufbau, Länge und Prüfziffern geprüft. Ob es das Konto gibt, weiß nur die Bank.
- Wechselt das Konto bei weiter gültigem Mandat, merkt sich Finanzen die bisherige IBAN oder den Bankwechsel für den nächsten Einzug. Ob die Bank gewechselt hat, erkennt es bei deutschen Konten an der Bankleitzahl, bei allen anderen nimmt es einen Wechsel an.
- Neue Mandatsreferenzen bestehen aus einem festen Anfang und der internen Nummer der Person, auf Wunsch stattdessen aus der Mitgliedsnummer (Einstellung „Nummer in der Mandatsreferenz“).
- Eine Mandatsreferenz wird nie doppelt vergeben. Sie ersetzt kein unterschriebenes Mandat.

### Lastschrift einziehen

Zuerst werden in den Einstellungen Gläubiger-ID und IBAN des Vereins eingetragen. Die Seite dürfen nur Personen öffnen, die Kontodaten verwalten, weil die Datei alle IBANs vollständig enthält. Gibt es noch Daten von Mitgliedsbeitrag, ist der Einzug bis zum Schritt „Umschalten“ im [Umstieg](UMSTIEG-MITGLIEDSBEITRAG.md) gesperrt.

1. **Vorbereiten:** Jahr und Fälligkeit wählen. Fällt der Tag auf ein Wochenende oder einen Bankfeiertag, gilt der nächste Banktag. Eingezogen wird, was beim gespeicherten Beitrag noch offen ist. Mit der Einstellung „Namen im Verwendungszweck“ stehen dort auch die Personen, für die der Beitrag gilt.
2. **Zahler informieren:** Finanzen schickt jedem Zahler eine E-Mail mit Betrag, Tag, Mandatsreferenz und Gläubiger-ID, mit den E-Mail-Einstellungen von Admidio. Normalerweise muss das mindestens 14 Tage vorher geschehen. Der Text lässt sich ändern. Die Platzhalter heißen wie in Mitgliedsbeitrag, `#iban#` wird aber immer gekürzt. Personen ohne gültige E-Mail-Adresse zeigt eine Liste. „Informiert“ heißt, dass der Mailserver die E-Mail angenommen hat, nicht, dass sie gelesen wurde.
3. **Datei einreichen:** Die Datei hat das Format pain.008.001.08 (SEPA-Basislastschrift). Alle Lastschriften sind als wiederkehrend (RCUR) gekennzeichnet, auch die erste. Ein mehrmaliger Download ergibt dieselbe Datei.
4. **Abschließen:** ab dem Tag der Fälligkeit, wenn das Geld da ist. Dann trägt Finanzen die Zahlungen ein. Rücklastschriften werden danach einzeln erfasst.

Die 36 Monate eines Mandats zählen ab dem letzten in Finanzen abgeschlossenen Einzug. Einzüge aus anderen Programmen kennt Finanzen nicht und warnt dann nur. **Vor dem ersten echten Einzug sollte die Bank eine Testdatei prüfen.**

### Zahlungsaufforderungen

Für Zahler, die ihren Beitrag überweisen. Die Seite erscheint unter „Beiträge“, wenn das Modul „Zahlungsaufforderungen“ eingeschaltet ist. Dazu muss die IBAN des Vereins eingetragen sein.

- Zur Auswahl stehen alle gespeicherten Beiträge eines Jahres, die noch offen sind. Beiträge in einem laufenden Einzug fehlen.
- Vorausgewählt ist, wer noch nicht aufgefordert wurde. Nicht vorausgewählt ist, wer schon eine E-Mail bekommen hat, wer eine IBAN hinterlegt hat (nur wenn „Lastschrift nutzen“ an ist) und bei wem der letzte Versand nicht geklappt hat. Nach einer Rücklastschrift lässt sich so auch ein Zahler mit Lastschrift auffordern.
- Verschickt wird erst nach einem Klick, höchstens 300 Personen auf einmal. Die E-Mail nennt immer den Betrag, der in diesem Moment offen ist.
- Den Text kann jeder Verein anpassen. Betrag, Zahltag und IBAN des Vereins müssen darin stehen.
- Wer keine gültige E-Mail-Adresse hat, steht in einer Liste für Serienbriefe.

Es sind keine Mahnungen: Mahnstufen, Gebühren und Fristen kennt Finanzen nicht.

### Neue Mitglieder

Die Seite „Neue Mitglieder“ zeigt alle, die in den letzten 3 oder 12 Monaten in eine Rolle mit Tarif gekommen sind, und was bei ihnen noch fehlt. Das Plugin Mitgliedsantrag ist dafür nicht nötig.

- Ergänzen lassen sich Geburtsdatum, Beitragszahler, Beitrittsdatum, Mitgliedsnummer, E-Mail, Adresse und die Zahl für Tarife mit „Betrag × Profilfeld“ in einem Schritt. Das darf nur, wer alle Profile bearbeiten darf.
- Vorhandene Angaben werden nie überschrieben.
- Als Beitrittsdatum ist der Beginn der Rolle vorgeschlagen. Wer nur den Tarif wechselt, gilt nicht als neu.
- Ein fehlender Zahler wird nur bei Minderjährigen gemeldet. Zur Auswahl stehen aktuelle Mitglieder, die selbst keinen Zahler haben und nicht minderjährig sind.
- E-Mail, Adresse, Konto und Mandat werden nur bei Personen geprüft, die selbst zahlen. Die E-Mail-Adresse zählt nur, wenn der Verein Lastschrift oder Zahlungsaufforderungen nutzt.
- Nutzt der Verein Lastschrift, führt ein Knopf zu Konto und Mandat. Wer kein Konto hinterlegt hat, zahlt vielleicht per Überweisung. Das ist nur ein Hinweis und kein Mangel. Ein angefangenes, unvollständiges Mandat wird gemeldet.
- Ist nichts mehr offen, kannst du bei Personen ohne Zahler trotzdem einen festlegen.
- Was der Verein nicht nutzt, etwa Familien oder ein Profilfeld für den Beitritt, wird nicht geprüft.

**Mit dem Plugin Mitgliedsantrag (DeclarationOfMembership):** Beim Aufnehmen lässt sich dort der Beitragszahler auswählen. Finanzen trägt dann Zahler, Mitgliedsnummer und Beitrittsdatum selbst ein.

- Das braucht eine Fassung des Mitgliedsantrags mit dieser Verbindung. Für Zahler und Beitrittsdatum muss die Mitgliedsrolle einen Tarif haben, und unter „Familien und Beitritt“ muss die Beziehung für Beitragszahler gewählt sein. Die Mitgliedsnummer gibt es auch ohne Tarif.
- In den Einstellungen von Finanzen legst du fest, ob der Tag der Aufnahme oder das Datum des Vorstandsbeschlusses als Eintritt gilt.
- Klappt das Eintragen nicht, bleibt die Person trotzdem aufgenommen. Es erscheint ein Hinweis, und „Neue Mitglieder“ zeigt, was fehlt.
- Gibt es Daten von Mitgliedsbeitrag, vergibt Finanzen beim Aufnehmen erst dann eine Nummer, wenn im [Umstieg](UMSTIEG-MITGLIEDSBEITRAG.md) der Schritt „Umschalten“ abgeschlossen und Mitgliedsbeitrag deaktiviert ist.
- Im Text der Aufnahme-Mail steht der Platzhalter `#member_number#` für die Mitgliedsnummer.
- Wer den Antrag ausfüllt, kann freiwillig einen Zahler nennen. Das ist nur ein Hinweis für den, der aufnimmt.

### Mitgliedsnummern

Die Seite „Mitgliedsnummern“ zeigt, wer noch keine hat und welche als Nächstes dran ist. Vergeben wird erst nach Bestätigung und nur von Personen, die alle Profile bearbeiten dürfen.

- Eine Nummer bekommen die aktuellen Mitglieder der „Rollen mit Mitgliedsnummer“. Ohne Auswahl sind es die Rollen aus der Tarifliste. Wer über den Mitgliedsantrag aufgenommen wird, bekommt dann auch in einer Rolle ohne Tarif eine Nummer.
- Das Format ist einstellbar: `#` ergibt 1, 2, 3, `M-####` ergibt M-0001. Ändert sich der Text davor oder dahinter, beginnt die Zählung neu.
- Vorhandene Nummern bleiben unverändert. Lücken werden nicht aufgefüllt, und die zuletzt vergebene Nummer wird auch dann nicht wieder benutzt, wenn die Person gelöscht wurde. In Mitgliedsbeitrag ließen sich Lücken auffüllen.
- Die Nummern stehen im selben Profilfeld wie bei Mitgliedsbeitrag. Neue Nummern sollte nur eines der beiden Plugins vergeben.
- Auf Wunsch kommt die Nummer automatisch, wenn eine Registrierung in Admidio angenommen wird. Die Einstellung „Mitgliedsnummer bei angenommener Registrierung automatisch vergeben“ ist zunächst aus. Die Person muss beim Annehmen schon eine Rolle mit Mitgliedsnummer haben. Rollen, die erst danach im Dialog gewählt werden, lösen keine Nummer aus. Schaltet Admidio Registrierungen ohne Prüfung frei, verbrauchen auch Spam-Anmeldungen Nummern.
- Über den Einstellungen steht, welche Rollen neue Registrierungen bekommen und ob es dafür eine Nummer gibt.
- Fehlt aktuellen Mitgliedern eine Nummer, steht das auch auf der Startseite unter „Zu erledigen“. Das gilt auch, wenn die automatische Vergabe aus ist.

### Verbände

Manche Vereine melden ihre Mitglieder zusätzlich an einen Verband. Mit dem Modul „Verbände“ legst du ihn unter Finanzen → Zahnrad → Verbände an, danach steht die Seite im Menü „Beiträge“. Ohne Verband ändert sich nichts.

- **Stufen** wie Mitglied, Familie, Jugend oder Student legst du selbst an, jeweils mit Betrag, Altersgrenze, „Nachweis nötig“ oder „Hauptmitglied erforderlich“. Jede Person hat je Verband genau eine Stufe.
- **Mit Einzug:** Der Betrag der Stufe kommt zum Beitrag dazu. Je Verband stellst du ein, ob bei Eintritt oder Austritt im Jahr der volle Beitrag gilt oder nur der Anteil nach Monaten. Ermäßigungen, Höchstbetrag und Abrunden des Vereins ändern ihn nicht. Die Beitragsanalyse zeigt ihn getrennt von den Einnahmen des Vereins.
- **Nur melden:** Es gibt keine Beträge. Dafür wird festgehalten, wann die Person der Meldung zugestimmt hat.
- **Verbandsnummer:** Sie darf leer bleiben, bis der Verband sie mitteilt. Die Liste zeigt, bei wem sie noch fehlt.
- **Bisher als eigene Rolle mit Tarif geführt?** „Personen aus einer Rolle übernehmen“ trägt alle Mitglieder der Rolle ein. Lösche danach den alten Tarif, sonst wird der Verbandsbeitrag doppelt berechnet.

- **Meldeliste:** Auf der Seite des Verbands lädst du die Liste als Excel oder CSV herunter: alles, was noch nicht gemeldet ist, Eintritte oder Austritte seit einem Datum oder alle für den Jahresabgleich, auf Wunsch nur eine Stufe. Sie enthält Name, Stufe, Verbandsnummer, Hauptmitglied und die Angaben, die du beim Verband ausgewählt hast. Fehlende Nummern bleiben leer. Bei offenen Meldungen steht dabei, ob es ein Eintritt, eine Änderung oder ein Austritt ist und was sich geändert hat. Austritte erscheinen, sobald bei der Person ein letzter Tag im Verband eingetragen ist. Nach dem Versand markierst du die Personen als gemeldet. Um spätere Änderungen zu erkennen, speichert Finanzen Prüfsummen der gemeldeten Angaben. Finanzen verschickt die Liste nicht selbst.

Einrichten kann den Verband, wer Finanzen benutzen darf. Personen eintragen und Meldelisten herunterladen darf nur, wer in Admidio alle Profile bearbeiten darf.

### Mitgliedschaft im Mitgliedsantrag wählen

Mit der passenden Version des Plugins Mitgliedsantrag (DeclarationOfMembership) stehen Tarife und Verbände direkt im Antrag, mit den Beträgen aus Finanzen. Solange nichts angeboten wird, bleibt der Antrag unverändert.

1. **Tarif anbieten:** Wähle im Tarif unter „Im Mitgliedsantrag anbieten“, ob er für Personen gedacht ist, die selbst zahlen, oder für Familienmitglieder mit Zahler. Ein Familientarif mit Staffel passt meist für beide, dann stehen im Antrag zwei Zeilen mit dem Betrag der ersten und der weiteren Personen. Ist der Betrag für beide gleich, zum Beispiel bei Kindern und Jugendlichen, heißen die Zeilen „ohne Familie im Verein“ und „Familie ist im Verein“. Nur bei der zweiten wird das Mitglied abgefragt, das den Beitrag zahlt. Eine Ehrenmitgliedschaft bietest du einfach nicht an.
2. **Verband anbieten:** Schalte bei jeder Stufe ein, ob sie im Antrag stehen soll. Bei „Hauptmitglied erforderlich“ sind Name, Vorname und Verbandsnummer Pflicht. Bei Verbänden ohne Einzug ist der Schalter zugleich die Einwilligung zur Meldung.
3. **Aufnahme prüfen:** Wer Anträge bearbeitet, sieht die Angaben und bestätigt oder ändert sie. Erst danach trägt Finanzen Tarif, Zahler und Verbandsstufe ein. Ein Hinweis sagt, ob der genannte Zahler gefunden wurde. Zugeordnet wird niemand automatisch.

Gehört ein angebotener Tarif zu einer anderen Rolle als der Mitgliedsrolle des Mitgliedsantrags, bekommt die Person diese Rolle zusätzlich. Rollen mit Verwaltungsrechten lassen sich nicht anbieten.

### Rollen prüfen

Unter Finanzen → Auswertung → Rollen prüfen stehen zwei Listen. Geprüft wird der heutige Stand, geändert wird nichts. Welche Rollen zählen, legen Administratoren in den Einstellungen fest. Ist dort keine Rolle gewählt, fehlt die Seite im Menü:

- **Rollen mit Beitragspflicht:** Wer in einer dieser Rollen ist, aber in keiner Rolle mit einem Tarif für dieses Jahr, wird gemeldet.
- **Rollen, die sich ausschließen:** Wer in mehr als einer dieser Rollen ist, wird gemeldet.

### Listen herunterladen

| Liste | Wo | Wer |
| --- | --- | --- |
| Beiträge eines Jahres mit Bezahlt und Offen | „Beiträge“ | alle mit Zugriff auf Finanzen |
| Zahlungen zum Beitragsjahr: alles für die Beiträge eines Jahres, egal wann gezahlt | „Beiträge“ | alle mit Zugriff auf Finanzen |
| Zahlungen im Haushaltsjahr: alles, was in diesem Zeitraum gezahlt wurde, auch für andere Beitragsjahre | „Beiträge“ | alle mit Zugriff auf Finanzen |
| Serienbrief zur Zahlungsaufforderung: Anschrift, Betrag und Konto des Vereins | „Zahlungsaufforderungen“ | alle mit Zugriff auf Finanzen |
| Kontrollliste mit allen Lastschriften und vollständiger IBAN | beim Einzug | nur wer Kontodaten verwalten darf |
| Serienbrief: Anschrift und Angaben für alle, die keine E-Mail bekommen konnten | beim Einzug | nur wer Kontodaten verwalten darf |

Die Mitgliedsnummer steht in allen Listen, sobald es das Profilfeld gibt. Beim Haushaltsjahr zählt das erfasste Datum der Zahlung. Mit welchem Monat es beginnt, steht in den Einstellungen. Beginnt es im Juli, enthält die Liste auf der Seite 2026 den Zeitraum vom 1. Juli 2026 bis 30. Juni 2027.

Ein negativer offener Betrag heißt, dass zu viel bezahlt wurde. Excel ist die bessere Wahl zum Weiterarbeiten: Beim Öffnen einer CSV-Datei streicht Excel führende Nullen, zum Beispiel bei der PLZ 01234.
