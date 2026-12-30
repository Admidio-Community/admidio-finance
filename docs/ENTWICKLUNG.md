# Entwicklung

Regeln für die Arbeit am Plugin. Wie die Tests laufen, steht in der [README](../README.de.md#für-entwickler).

## Sprache und Neutralität

- Kommentare und Texte im Code, Commit-Nachrichten und Pull Requests sind auf Englisch. Texte der Oberfläche stehen nur in den Sprachdateien. Ausnahme sind amtliche Vordrucke wie die Zuwendungsbestätigung und Formate wie DATEV.
- Keine echten Namen von Personen, Vereinen oder Verbänden, auch nicht in Tests und Beispielen. Alle Beispieldaten sind erfunden.
- Keine internen Absprachen und keine Hinweise auf verwendete Werkzeuge.

## Versionsnummern

- In der Entwicklung zählt nur die dritte Stelle hoch, mit dem Zusatz `-dev.1`: 0.4.1, 0.4.2, … 0.4.10. Das gilt auch für neue Funktionen und Datenbankänderungen.
- Die zweite Stelle steigt nur bei einem größeren Funktionsblock und nur nach Entscheidung der Projektleitung. Nach 0.9 kommt 0.10, nicht 1.0.
- 1.0 gibt es erst nach Entscheidung der Projektleitung.
- Eine Nummer wird nie kleiner. Admidio bietet sonst kein Update mehr an.
- Datenbankänderungen kommen als neuer Schritt mit höherer Nummer in die Update-Datei der aktuellen zweiten Stelle, zurzeit `db_scripts/update_0_4.xml`.

Diese Stellen nennen dieselbe Version und werden zusammen geändert:

- `plugin.json`: `"version"`
- `README.md` und `README.de.md`: `Version X.Y.Z`
- `CHANGELOG.md` (Englisch, Hauptfassung für den Release-Text): neuer Abschnitt ganz oben, `## X.Y.Z (JJJJ-MM-TT)`
- `CHANGELOG.de.md`: derselbe Abschnitt auf Deutsch, `## X.Y.Z (TT.MM.JJJJ)`

Der Release-Workflow bricht ab, wenn eine davon nicht zum Tag passt. `CHANGELOG.de.md` prüft er nicht.

## Automatische Prüfungen

Die Schritte stehen zentral in [admidio-plugin-workflows](https://github.com/Admidio-Community/admidio-plugin-workflows).

| Datei in `.github/workflows` | Wann | Was |
| --- | --- | --- |
| `php-check.yml` | bei jedem Push | PHP-Syntax mit der ältesten und der neuesten Version |
| `security-scan.yml` | bei Push und Pull Request auf `main`, einmal pro Woche | Gitleaks und Semgrep. Funde von Semgrep werden gezeigt, lassen den Lauf aber nicht scheitern |
| `release.yml` | nur beim Push eines Tags wie `v0.5.0` | Versionen vergleichen, ZIP bauen, Release anlegen |

Die Code-Prüfung (`plugin-code-check.yml`) ist noch nicht eingebunden. Sie kennt PHPUnit, die Bibliotheken von Admidio und die Konstante `DATE_NOW` nicht und würde deshalb bei jedem Push scheitern. Das muss zuerst im zentralen Workflow gelöst werden.

## Was im Paket landet

`.gitattributes` lässt beim Bauen des ZIP alles weg, was ein Verein nicht braucht: `.github/`, `docs/`, `tests/`, `SECURITY.md` und die Git-Dateien.

## Banner in den READMEs

Solange das Repository privat ist, wird das Banner als einfaches Markdown-Bild mit relativem Pfad eingebunden. Mit einem picture-Element oder dem Zusatz `#gh-dark-mode-only` zeigt die GitHub-App es nicht an.
