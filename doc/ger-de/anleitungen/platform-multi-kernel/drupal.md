---
title: Drupal mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Drupal 10, 11 und 12 neben Exponential Platform mit der Drupal-Bridge - Drupal 11 im Prozess auf DXP 5.x innerhalb des nativen Sitzungsumschalters, über Proxy mit eigenem Composer-Projekt und PHP-FPM-Pool überall sonst; was kernel:add anlegt (settings.mkb.php, das Authentifizierungsmodul des Begleiters), drush über exponential:kernel:run, und das Entfernen mit vorheriger Sicherung.
keywords: Drupal, Drupal 10, Drupal 11, Drupal 12, Drupal-Bridge, drupal bridge, exponential-platform-drupal-bridge, im Prozess, in-process, Proxy, proxy, NativeSessionSwitch, Sitzungsumschalter, drupal-session, drupal-session-12, exp_mkb_companion, Authentifizierungsanbieter, authentication provider, settings.mkb.php, EXP_MKB_<NAME>_DB_URL, drush, drupal/recommended-project, PHP 8.5
type: guide
---
# Drupal

[MKB-Anleitung](README.md) · Zurück: [Laravel](laravel.md) · Weiter: [Joomla](joomla.md)

**Paket:** `se7enxweb/exponential-platform-drupal-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-drupal-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-drupal-bridge)), mit seinem Profil
`se7enxweb/exponential-platform-multi-kernel-profile-drupal`. **Versionen:** Drupal 10, 11 und 12.

Die Bridge verlangt nie Drupal. `exponential:kernel:add drupal` installiert es für die Website, die es anfordert.

## Modus pro Plattformlinie

| Drupal | 2.5 | 3.3 | 4.6 | 5.x (Synergy 7.4) | 6.x (Synergy 8.2) |
|---|---|---|---|---|---|
| 10 | Proxy | Proxy | Proxy | Proxy | Proxy |
| 11 | Proxy | Proxy | Proxy | **im Prozess** (Gate `drupal-session` bestanden) | Proxy |
| 12 | Proxy | Proxy | Proxy | Proxy | Proxy |

Drupal 10 braucht Symfony 6.4, das keine Linie mitbringt, und läuft daher überall über Proxy. Drupal 12 braucht PHP 8.5
und Symfony 8.2; es passt auf die Linie 6.x und bleibt dort über Proxy, bis sein eigenes Sitzungs-Gate
(`drupal-session-12`) nachgewiesen ist.

## Installation

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-drupal-bridge:~1.4.0.0   # auch sein Profil
bin/console exponential:kernel:add drupal --kernel-version=11 --name=portal --host=portal.example.com --dry-run
bin/console exponential:kernel:add drupal --kernel-version=11 --name=portal --host=portal.example.com --yes
```

`kernel:add` plant und wendet an:

- **im Prozess:** `composer config` für das Scaffold-Webverzeichnis, `composer require drupal/core
  drupal/core-composer-scaffold --no-scripts` (wiederhergestellt, falls es fehlschlägt);
- **Proxy:** `composer create-project drupal/recommended-project`, das Modul des Begleiters, den PHP-FPM-Pool und die
  Datei mit dem Signaturschlüssel; `--apply-system` installiert den Pool;
- **beide:** `sites/default/settings.mkb.php`, eingebunden aus `settings.php`, das die Datenbank-URL aus
  `EXP_MKB_<NAME>_DB_URL` und das Hash-Salt aus einer Datei unter `var/multi-kernel/secrets/` liest.

Die Website selbst wird danach installiert: `bin/console exponential:kernel:run portal -- site:install`.

## Im Prozess

Drupal startet seine eigene native PHP-Sitzung. Ohne Trennung würde es in die Sitzung der Plattform schreiben und sie
schließen, daher läuft jeder Aufruf sowohl im nativen Sitzungsumschalter des Bundles als auch in seinem
Zustandswächter: Die Sitzung der Plattform wird geschlossen, bevor Drupal läuft, und danach mit derselben ID, demselben
Save-Handler und denselben Daten wieder geöffnet. Das Webverzeichnis von Drupal wird nach `drupal/<name>/web`
gescaffoldet, nie in das `public/` der Plattform. Sitzungs- und Anmelde-Cookies der Plattform erreichen Drupal nie.

## Über Proxy

Drupal lebt in seinem eigenen Composer-Projekt und PHP-FPM-Pool. Das Modul des Begleiters (companion)
`exp_mkb_companion` (ein Authentifizierungsanbieter) prüft die signierte Identität der Plattform, weist Wiederholungen
poolweit ab (Key/Value-Speicher mit Ablauf) und verknüpft Plattformbenutzer mit Drupal-Konten: in der
Key/Value-Sammlung `exp_mkb_companion.links` oder über E-Mail oder Namen mit `EXP_MKB_LINK_BY_LOGIN`.

## Befehlszeile und Cron

```bash
bin/console exponential:kernel:run portal -- cache:rebuild       # drush
bin/console exponential:kernel:run portal --cron                 # drush cron
```

## Entfernen

```bash
bin/console exponential:kernel:remove portal --yes
bin/console exponential:kernel:remove portal --purge --yes --confirm-name=portal --apply-system
```

Die Tabellen der Datenbank, die `EXP_MKB_<NAME>_DB_URL` nennt, werden in die Sicherung gedumpt und dann gelöscht; nie
die der eigenen Datenbank der Plattform. Ein Webverzeichnis außerhalb des Projekts verliert `settings.mkb.php` und das
Modul des Begleiters.

## Migration von Drupal

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add drupal --mode=proxy ... --dry-run`, oder die laufende Website unverändert mit `exponential:kernel:add generic --upstream-url=...`.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle `drupal`: die Website über JSON:API.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit Drupal neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Verwandt: [Identität](identitaet.md) · [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)
