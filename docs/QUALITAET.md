# Qualität und Freigabe

[English](QUALITY.md) · **Deutsch**

## Prüfung und Geltungsbereich

Finanzen befindet sich weiterhin in Entwicklung. Prüfungen sind Nachweise zum geprüften Stand, keine Produktivfreigabe, regulatorische Bestätigung oder Sicherheitsgarantie. Nur erfundene Daten verwenden.

| Freigabekriterium | Erwarteter Nachweis |
| --- | --- |
| Dokumentation | Version und beide Changelog-Historien stimmen; Sprachlinks, Lizenz, Badge-Kontraste und Banner-Alternativtexte geprüft |
| PHP-Syntax | PHP 8.2 und 8.6 erfolgreich |
| Statische Analyse | Sprachabgleich und PHPStan ausgewertet; keine offenen blockierenden Fehler |
| Sicherheit | Geheimnissuche und Scanner-Ausführung erfolgreich; beratende Semgrep-Befunde sichten, ein grüner Lauf allein bedeutet keine Befundfreiheit |
| Plugin-Unit-Tests | Alle Unit-Tests ausgeführt; keine unerwarteten Überspringungen, Fehler oder riskanten Tests |
| MariaDB-Integration | Isolierter MariaDB-10.11-Lauf erfolgreich |
| PostgreSQL-Integration | Isolierter PostgreSQL-15-Lauf erfolgreich |
| Manuelle Abnahme | Installation, Update, Datenbankisolation, Rechte, Sicherung/Rücksicherung und Barrierefreiheit auf beiden unterstützten Datenbanken soweit anwendbar dokumentiert |
| Release | Freigegebene Version und Tag, stimmiges Manifest und Changelogs, geprüftes ZIP und Prüfsumme, keine privaten Daten |

## Governance

Separaten Branch und Pull Request verwenden. Diff, CI-Ergebnisse und bekannte Einschränkungen vor dem Merge prüfen. Änderungen an Release-Tags, Sicherheitsfreigaben, Mitgliedsrechten und kostenpflichtigen Funktionen benötigen die Freigabe der Projektleitung. Entwicklungsversionen nicht als Produktivreleases veröffentlichen. Release-Unveränderbarkeit beibehalten; unveränderbare Versionstags nicht verschieben. Falls erzwungener Branch-Schutz im aktuellen privaten Tarif nicht verfügbar ist, gilt die Review-Vorgabe organisatorisch, nicht technisch. Dies nicht anders darstellen.

Repository- und Actions-Berechtigungen auf das Notwendige beschränken. Nur der Release-Job erhält Schreibrechte für Inhalte. Repository privat halten, bis die Projektleitung anders entscheidet. Sicherheitsbefunde vertraulich gemäß [SECURITY.md](../SECURITY.md) behandeln; keine Veröffentlichung realer Mitglieds- oder Bankdaten.

## Testumgebung

Unit- und Integrationstests verwenden die beiden festen Admidio-Stände gemäß [Entwicklung](ENTWICKLUNG.md). Integrationsjobs laufen auf getrennten temporären Runnern, jeweils mit einer neuen Datenbank `admidio_test` und lokalem Mailpit; keine Zugangsdaten zu Produktion oder externem SMTP verwenden. Dienstpasswörter sind kurzlebige laufbezogene Werte. Die Testskripte löschen und erstellen Testtabellen bewusst neu. Core-Abhängigkeiten werden aus der Lock-Datei installiert. Datenbank-Image-Serien und Mailpit folgen dem vorgelagerten Testaufbau; bei Fehleranalyse tatsächliche Image-Versionen dokumentieren.

Der reguläre lokale Code-Check installiert die Core-Entwicklungsabhängigkeiten und lädt die ausschließlich für die Analyse nachgebildeten Laufzeitkonstanten. Er prüft zusätzlich die XML-Sprachdateien mit einem per Hash fixierten, abgesicherten XML-Parser, der DTDs ablehnt, auf leere Werte, Duplikate und Schlüsselgleichheit. Der zentrale Workflow v1.3.0 bleibt als manuelle Diagnose verfügbar, da er diese Core-Abhängigkeiten noch nicht installiert. Nur die acht verifizierten Laufzeitvariablen sind in modules/index.php von Warnungen zu undefinierten Variablen ausgenommen, da das erforderliche Core-system/common.php sie initialisiert. Keine weitere Fehlerkategorie oder Datei ist ausgenommen. Semgrep bleibt bis zur Befundsichtung beratend. Die Unit-Tests prüfen zusätzlich Manifest und Sprachplatzhalter.

Der HTTP-Kurztest der JSON-Antwort-Header prüft den tatsächlichen Header-Helfer lokal per HTTP mit Erfolgs- und Fehler-Testantworten für Beiträge und Zahlungen sowie einer unveränderten HTML-Testantwort. Er führt nicht den authentifizierten Finance-Controller aus und bestätigt keine Header eines produktiven Webservers oder Proxys.

## Nachweise und ausstehende Prüfungen

[Actions](https://github.com/Admidio-Community/admidio-finance/actions) und [Pull Requests](https://github.com/Admidio-Community/admidio-finance/pulls) bilden den aktuellen Nachweis. Geprüften Commit, tatsächliche Ergebnisse und offene Befunde im PR festhalten. Die bloße Workflow-Einrichtung ist kein Testergebnis und keine Produktivfreigabe.

Manuelle mobile/iOS-Darstellung, Screenreader, Tastaturbedienung, Zoom, echte Bankverarbeitung, externer Buchhaltungsimport und rechtliche Eignung bleiben eigene Abnahmeaktivitäten.
