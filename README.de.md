![Admidio Finance – Mitgliedsbeiträge und Kassenbuch, mit beispielhafter Beitragsliste und Kassenbuch ohne personenbezogene Daten](docs/images/banner.webp)

# Finanzen – Plugin für Admidio

[English](README.md) · **Deutsch**

[![Admidio 6.0+](https://img.shields.io/badge/Admidio-6.0%2B-237887?style=flat-square&labelColor=555555)](https://www.admidio.org/)
[![PHP 8.2 oder neuer](https://img.shields.io/badge/PHP-8.2%2B-61659A?style=flat-square&labelColor=555555)](#voraussetzungen)
[![Lizenz GPL-2.0](https://img.shields.io/badge/Lizenz-GPL--2.0-20753A?style=flat-square&labelColor=555555)](LICENSE)

[![PHP-Syntaxprüfung](https://github.com/Admidio-Community/admidio-finance/actions/workflows/php-check.yml/badge.svg?branch=main)](https://github.com/Admidio-Community/admidio-finance/actions/workflows/php-check.yml)
[![Sicherheitsprüfung](https://github.com/Admidio-Community/admidio-finance/actions/workflows/security-scan.yml/badge.svg?branch=main)](https://github.com/Admidio-Community/admidio-finance/actions/workflows/security-scan.yml)
[![Plugin-Tests](https://github.com/Admidio-Community/admidio-finance/actions/workflows/plugin-tests.yml/badge.svg?branch=main)](https://github.com/Admidio-Community/admidio-finance/actions/workflows/plugin-tests.yml)

Mitgliedsbeiträge und Kassenbuch für Vereine, die [Admidio](https://www.admidio.org/) nutzen: Beiträge aus einer Tarifliste berechnen, Zahlungen erfassen, SEPA-Lastschriften einziehen und die Vereinskasse führen.

> **In Entwicklung:** nicht für den Produktivbetrieb freigegeben. Bitte nur in einer Testinstallation ausprobieren.
> Teil der unabhängigen [Admidio-Community](https://github.com/Admidio-Community). Dies ist kein offizielles Projekt des Admidio-Teams.

## Projektstatus

| Punkt | Angabe |
| --- | --- |
| Version | Version 0.4.79-dev.1 |
| Plugin-ID und Ordner | `finance` |
| Name im Menü | Finanzen |
| Sprachen der Oberfläche | Englisch, Deutsch (Du und Sie) |
| Änderungen | [CHANGELOG.de.md](CHANGELOG.de.md) |
| CI | [Workflow-Läufe](https://github.com/Admidio-Community/admidio-finance/actions) |

Die nativen CI-Badges zeigen den Status des jeweiligen Workflows auf `main`; sie sind keine Produktivfreigabe und keine Sicherheitsgarantie.

## Inhalt

[Funktionen](#funktionen) · [Grenzen](#grenzen) · [Voraussetzungen](#voraussetzungen) · [Installation](#installation) · [Dokumentation](#dokumentation) · [Sicherheit](#sicherheit) · [Für Entwickler](#für-entwickler) · [Mitmachen](#mitmachen) · [Lizenz](#lizenz)

## Funktionen

Immer dabei sind Tarife, Beiträge, Beitragsanalyse, neue Mitglieder und Mitgliedsnummern. Alles andere schalten Administratoren als Modul ein.

| Bereich | Was er kann |
| --- | --- |
| Tarife und Beiträge | Feste Beträge, Prozentsätze, Betrag × Profilfeld und Staffeln in der Familie. Bedingungen nach Rolle, Alter und Familie. Vorschau, wiederholbarer Beitragslauf und Jahresabschluss |
| Mitglieder | Fehlende Angaben neuer Mitglieder ergänzen, Mitgliedsnummern vergeben |
| Zahlungen | Zahlungen, Teilzahlungen und Rückbuchungen erfassen, offene Beträge sehen |
| Lastschrift | Kontodaten, Mandate und eine SEPA-Datei (pain.008.001.08), die der Verein selbst bei der Bank einreicht |
| Zahlungsaufforderungen | E-Mails an Mitglieder, die überweisen |
| Verbände | Zusätzliche Mitgliedschaften mit eigenen Stufen, Nummern und Meldelisten |
| Kassenbuch | Konten, Buchungen mit Belegen, Kontoauszüge (CAMT.053 und CSV), Monats- und Jahresabschluss, Kassenprüfung, Berichte. Auf Wunsch: offene Posten, Spenden, Umsatzsteuer und DATEV-Export |
| Listen | Beiträge, Zahlungen und Einzüge als Excel oder CSV |

## Grenzen

- Das Kassenbuch ist gebaut, aber noch nicht vollständig getestet. Das Banner zeigt Beispieldaten.
- Eine Verbindung zur Bank gibt es nicht. Die SEPA-Datei reicht der Verein selbst ein.
- Rechnungen im steuerlichen Sinn, Mahnstufen und Mahngebühren gibt es nicht.
- Zuwendungsbestätigung, Umsatzsteuer und DATEV-Export folgen den Regeln in Deutschland.

**Gebaut, aber nicht extern geprüft.** Lass diese Teile vor dem ersten echten Einsatz von der genannten Stelle prüfen:

| Teil | Stand | Prüfen lassen von |
| --- | --- | --- |
| DATEV-Export | In DATEV eingelesen wurde noch keine Datei | Steuerbüro |
| Zuwendungsbestätigung | Noch von niemandem außerhalb des Projekts geprüft | Finanzamt oder Steuerberatung |
| Umsatzsteuer | Noch von niemandem außerhalb des Projekts geprüft | Steuerberatung |
| SEPA-Datei | Entspricht dem [Schema der Deutschen Kreditwirtschaft](docs/TESTING.md#sepa-schema). Angenommen hat sie noch keine Bank | Bank |

**Server mit nginx:** Finanzen speichert Belege im Ordner `adm_my_files` von Admidio. Apache sperrt ihn über die Datei `.htaccess`, nginx beachtet diese Datei nicht. Dort musst du den Zugriff auf `adm_my_files` selbst in der Serverkonfiguration sperren. Prüfe das mit der Adresse einer Testdatei in diesem Ordner. Die Adresse des Ordners allein reicht nicht, weil nginx sie normalerweise auch ohne Sperre ablehnt.

## Voraussetzungen

- Admidio 6, ab Version 6.0. Automatisch getestet wird mit 6.0.0 Beta 3 und einem Entwicklungsstand von 6.1. Ältere Versionen werden nicht unterstützt.
- PHP 8.2 oder neuer
- PostgreSQL oder MariaDB

## Installation

Nur in einer Testinstallation und mit einer Sicherung.

1. Den Inhalt dieses Repositorys in den Ordner `plugins/finance` der Admidio-Installation kopieren.
2. Das Plugin im Plugin-Manager aktivieren.
3. In den Einstellungen von Finanzen die Rollen und Regeln wählen. Wer eine dieser Rollen hat, sieht die berechneten Beiträge aller Mitglieder.
4. Unter Finanzen → Zahnrad → Familien und Beitritt den Beziehungstyp „Beitragszahler“ anlegen und das Profilfeld für das Beitrittsdatum anlegen oder wählen.
5. Unter Finanzen → Zahnrad → Module einschalten, was der Verein braucht.
6. Im Profil aller, die nicht selbst zahlen, die Beziehung „Beitragszahler“ zu der Person eintragen, die zahlt.

Beim **Deaktivieren** bleiben alle Daten erhalten. Beim **Entfernen** löscht das Plugin alles, was es in der Datenbank gespeichert hat, und zwar für alle Organisationen: Tariflisten, Beiträge, Zahlungen, Einzüge, Jahresabschlüsse, Verbände und das **ganze Kassenbuch**. Der Beziehungstyp und die eingetragenen Beziehungen bleiben in Admidio.

## Dokumentation

- [Anleitung](docs/ANLEITUNG.md): Rechenregeln, Module und alle Seiten · [Englische Übersicht](docs/GUIDE.md)
- [Umstieg von Mitgliedsbeitrag](docs/UMSTIEG-MITGLIEDSBEITRAG.md) · [Englische Übersicht](docs/MIGRATION.md)
- Prüfanleitung [Deutsch](docs/PRUEFUNG.md) / [English](docs/TESTING-MANUAL.md) · [Automatisierte Tests](docs/TESTING.md)
- [Offene Fragen und Entscheidungen](docs/OFFENE-FRAGEN.md)
- [Dokumentationsverzeichnis und Übersetzungsstatus](docs/INDEX.md)

## Sicherheit

Finanzen arbeitet mit personenbezogenen Daten und Bankdaten. Auf den Seiten zur Lastschrift sieht die vollständigen IBANs der Mitglieder nur, wer Kontodaten verwalten darf. Sicherheitslücken bitte vertraulich melden, wie in [SECURITY.md](SECURITY.md) beschrieben, nie als öffentliches Issue.

## Für Entwickler

| Ordner | Inhalt |
| --- | --- |
| `src/` | Klassen, Namensraum `AdmidioPlugin\Finance` |
| `modules/` | Startseite des Plugins |
| `templates/` | Smarty-Templates |
| `languages/` | Texte in `en.xml`, `de.xml` (Du) und `de-DE.xml` (Sie) |
| `db_scripts/` | Tabellen anlegen, aktualisieren und entfernen |
| `tests/` | Unit- und Integrationstests |
| `docs/` | Dokumentation und Banner |

Die Tests laufen mit der Testumgebung von Admidio. Das Plugin muss dafür in `plugins/finance` eines Admidio-Quellcodes mit Entwicklungspaketen liegen:

```bash
vendor/bin/phpunit plugins/finance/tests/Unit
vendor/bin/phpunit plugins/finance/tests/Integration
```

Die Integrationstests brauchen eine eigene Testdatenbank, siehe `.env.test.example` von Admidio. **Sie löschen alle Tabellen dieser Datenbank.** Alle Testdaten sind erfunden.

Versionsnummern, automatische Prüfungen und das Paket beschreibt die [Entwicklungsanleitung](docs/ENTWICKLUNG.md). Prüfumfang, Datenbankisolation und Freigabekriterien sind in [Qualität und Freigabe](docs/QUALITAET.md) festgelegt.

## Mitmachen

Fehler und Ideen bitte als Issue in diesem Repository melden oder einen Pull Request schicken. Halte dabei beide READMEs und alle drei Sprachdateien gleich, ergänze Tests bei geänderten Berechnungen und verwende nur erfundene Daten.

## Lizenz

GNU General Public License, Version 2. Siehe [LICENSE](LICENSE).
