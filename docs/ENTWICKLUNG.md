# Entwicklung

[English](DEVELOPMENT.md) · **Deutsch**

## Arbeitsgrundsätze

- Quellcode und technische Bezeichner sind englisch. Projektdokumentation wird deutsch und englisch bereitgestellt; Oberflächentexte stehen in den drei Sprachdateien. Amtliche deutsche Vordrucke und Formate wie DATEV sind Ausnahmen.
- Nur erfundene Daten in Beispielen und Tests. Keine echten Mitgliederdaten, Bankdaten oder Passwörter.
- In einem separaten Arbeitsbranch entwickeln und Änderungen zur Prüfung vorlegen. Tags und Releases erst nach Freigabe durch die Projektleitung.

## Versionsnummern

In der Entwicklung steigt die dritte Stelle mit dem Zusatz `-dev.1` (zum Beispiel 0.4.65-dev.1 auf 0.4.66-dev.1) bei Änderungen am Plugin. Eine höhere zweite Stelle oder 1.0 erfordert eine Entscheidung der Projektleitung. Eine Plugin-Version nie verringern. Datenbankänderungen erhalten einen neuen Schritt mit höherer Nummer in der Update-Datei der aktuellen zweiten Stelle, derzeit `db_scripts/update_0_4.xml`. Reine Dokumentations- und CI-Änderungen verändern die installierbare Plugin-Version nicht.

Die Version in `plugin.json`, beiden READMEs und beiden Changelogs gleich halten. Der englische Changelog ist der Haupt-Release-Text; der deutsche enthält dieselben Versionsüberschriften. Eine zusätzliche Prüfung vergleicht diese.

## Automatische Prüfungen

| Workflow | Auslöser | Zweck |
| --- | --- | --- |
| `php-check.yml` | Jeder Push, manueller Lauf | PHP-Syntax 8.2 und 8.6 |
| `code-check.yml` | PR auf main, Push auf main, manuell | Sprachabgleich und PHPStan Stufe 2 mit installierten Core-Abhängigkeiten |
| `code-check-central.yml` | Manuelle Diagnose | Zentraler Sprachabgleich/PHPStan ohne installierte Core-Abhängigkeiten |
| `security-scan.yml` | PR auf main, Push auf main, wöchentlich, manuell | Gitleaks und Semgrep; Semgrep-Funde derzeit beratend |
| `plugin-tests.yml` | PR auf main, Push auf main, manuell | Metadaten, Unit-Tests und parallele MariaDB-/PostgreSQL-Integrationstests |
| `release.yml` | Versionstag | Changelog-Abgleich, Release-Metadaten, ZIP-Validierung und Veröffentlichung |

Alle vier wiederverwendbaren Aufrufe verwenden die versionsgebundene zentrale Workflow-Version `v1.3.0`. Core-Tests und statische Analyse laufen gegen zwei Stände von Admidio: 6.0.0 Beta 3 (`741cf9d1e1b8523f55a2cec2f725bff7ba67a556`) als niedrigste unterstützte Version und den Entwicklungsstand von 6.1 (`ac0a608ec649d50b4ab75b6f9df2426a50e6b62d`). Keine Core-Funktionen verwenden, die in 6.0 fehlen. Änderungen dieser Stände erneut prüfen. Den lokalen Code-Check regulär und die zentrale Diagnose zur Prüfung der Workflow-Kompatibilität verwenden. Siehe [Qualität und Freigabe](QUALITAET.md).

## Lokale Tests

Plugin unter `plugins/finance` im passenden Admidio-Quellcode ablegen, Composer-Entwicklungsabhängigkeiten installieren und die separate Admidio-Testumgebung verwenden. Siehe [Prüfanleitung](PRUEFUNG.md) und [englischen Testleitfaden](TESTING.md). Destruktive Integrationstests niemals in der Nähe produktiver Daten ausführen.

## Paketierung

Das Git-Archiv schließt über `.gitattributes` CI-Konfiguration, Dokumentation, Tests, Prüfwerkzeuge und reine Repository-Dateien aus. Das Plugin-ZIP entsteht erst beim ausdrücklichen Push eines Versionstags; solange die Entwicklung läuft, darf das Release nicht produktiv eingesetzt werden.

## README-Darstellung

Das private Repository verwendet ein einfaches relatives Markdown-Bild, damit die GitHub-App den Banner ohne Theme-spezifisches HTML anzeigen kann. Das gemeinsame Motiv ist für beide Themes vorgesehen. Native Workflow-Statusbadges sind eine genehmigte Designausnahme; sie sind keine Produktiv- oder Sicherheitsfreigabe.
