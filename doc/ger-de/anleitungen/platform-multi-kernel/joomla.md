---
title: Joomla mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Joomla 5 und 6 neben Exponential Platform mit der Joomla-Bridge, über Proxy mit eigenem PHP-FPM-Pool auf jeder Linie von DXP 2.5 bis 6.x - warum nur über Proxy, die per SHA-256 geprüfte Installation des Releases, das System-Plugin plg_system_expmkb des Begleiters, die CSRF-Konformitätsprüfung, die Joomla-Konsole und der Scheduler über exponential:kernel:run, und das Entfernen.
keywords: Joomla, Joomla 5, Joomla 6, Joomla-Bridge, joomla bridge, exponential-platform-joomla-bridge, nur über Proxy, proxy only, PHP-FPM, joomla-release, joomla-sha256, SHA-256, plg_system_expmkb, expmkb.sub, CSRF, cli/joomla.php, scheduler:run, configuration.php, libraries/vendor
type: guide
---
# Joomla

[MKB-Anleitung](README.md) · Zurück: [Drupal](drupal.md) · Weiter: [Symfony-Anwendungen](symfony-anwendungen.md)

**Paket:** `se7enxweb/exponential-platform-joomla-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-joomla-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-joomla-bridge)), mit seinem Profil
`se7enxweb/exponential-platform-multi-kernel-profile-joomla`. **Versionen:** Joomla 5 und 6.

## Modus pro Plattformlinie

| Joomla | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|
| 5 | Proxy | Proxy | Proxy | Proxy | Proxy |
| 6 | Proxy | Proxy | Proxy | Proxy | Proxy |

**Warum nur über Proxy:** Joomla bringt seinen eigenen Composer-Baum (`libraries/vendor`) mit eigenem Autoloader mit.
Gegenüber DXP 5.x liegen sechs seiner Bibliotheken auf einer anderen Hauptversion als die der Plattform (lcobucci/jwt,
psr/link sowie symfony/uid, validator, web-link und yaml); in einem Prozess würden die Kopien der Plattform geladen, und
Joomla liefe auf APIs, für die es nicht gebaut wurde. In seinem eigenen PHP-FPM-Pool behält es seine eigenen.

## Installation

Joomla ist kein Composer-Paket. Die Bridge holt das Release-Archiv aus den Joomla-Releases auf GitHub und entpackt es nur,
wenn seine SHA-256 mit der übereinstimmt, die Sie angeben:

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-joomla-bridge:~1.4.0.0   # auch sein Profil
bin/console exponential:kernel:add joomla --kernel-version=6 --name=community --host=community.example.com \
    --set joomla-release=6.2.2 --set joomla-sha256=<sha256 of the release package> --dry-run
```

Dann installiert `kernel:add` das Plugin des Begleiters, den PHP-FPM-Pool mit den drei Front-Controllern von Joomla (die
Website, `administrator/` und `api/`) und die Datei mit dem Signaturschlüssel; `--apply-system` installiert den Pool.
Installieren Sie die Website mit dem Befehlszeilen-Installer von Joomla.

## Identität

Der Begleiter (companion) `plg_system_expmkb` (ein System-Plugin) prüft die signierte Identität der Plattform, weist
Wiederholungen poolweit ab, verknüpft den Plattformbenutzer (Profilschlüssel `expmkb.sub` oder über Benutzername oder
E-Mail mit `EXP_MKB_LINK_BY_LOGIN`) und lädt diese Identität für die Anfrage. Getestet gegen ein echtes Joomla 6.2.2:
Die Website und die Administration antworten über den FastCGI-Transport; eine signierte Identität öffnet das Dashboard
der Administration, eine wiederholte erhält das Anmeldeformular.

Die Formulare von Joomla tragen CSRF-Tokens; die Bridge reicht Inhalte und Header außer den Vertrauens-Headern
unverändert durch, und das Joomla-Profil enthält eine CSRF-Prüfung, die `exponential:kernel:conformance` ausführt (das
Token wird akzeptiert, sein Fehlen abgewiesen).

## Befehlszeile und Scheduler

```bash
bin/console exponential:kernel:run community -- extension:list      # cli/joomla.php
bin/console exponential:kernel:run community --cron                 # scheduler:run --all
```

Code über die Konsole zu installieren oder zu aktualisieren wird verweigert.

## Entfernen

```bash
bin/console exponential:kernel:remove community --yes
bin/console exponential:kernel:remove community --purge --yes --confirm-name=community --apply-system
```

Die Tabellen, die `configuration.php` nennt (ihre Datenbank und `dbprefix`), werden in die Sicherung gedumpt und dann
gelöscht. Ein Wurzelverzeichnis außerhalb des Projekts verliert das Plugin des Begleiters, sobald auch seine Tabellen
entfernt sind.

## Migration von Joomla

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add joomla ... --dry-run` (Proxy auf jeder Linie), oder die laufende Website unverändert mit `exponential:kernel:add generic --upstream-url=...`.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle `joomla`: der CSV-Export der Beitragstabelle oder J2XML.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit Joomla neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Verwandt: [Sicherheit](sicherheit.md) · [Profile und Konformität](profile-und-konformitaet.md)
