---
title: Laravel mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Laravel 11, 12 und 13 neben Exponential Platform mit der Laravel-Bridge - im Prozess auf DXP 5.x (11 bis 13) und 6.x (13), wo das Gate für gemeinsame Abhängigkeiten bestanden ist, über Proxy mit eigenem Composer-Projekt und PHP-FPM-Pool auf jeder anderen Linie; was kernel:add anlegt, die Identitäts-Middleware des Begleiters, artisan und der Scheduler über exponential:kernel:run, und das Entfernen.
keywords: Laravel, Laravel 11, Laravel 12, Laravel 13, Laravel-Bridge, laravel bridge, exponential-platform-laravel-bridge, im Prozess, in-process, Proxy, proxy, PHP-FPM, laravel-shared-deps, VerifyExponentialIdentity, Middleware, middleware, artisan, schedule:run, APP_KEY, Kollisionsscanner, collision scanner, Cannot redeclare __()
type: guide
---
# Laravel

[MKB-Anleitung](README.md) · Zurück: [WordPress](wordpress.md) · Weiter: [Drupal](drupal.md)

**Paket:** `se7enxweb/exponential-platform-laravel-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-laravel-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-laravel-bridge)), mit seinem Profil
`se7enxweb/exponential-platform-multi-kernel-profile-laravel`. **Versionen:** Laravel 11, 12 und 13.

Die Bridge verlangt nie Laravel (es ist nur eine Entwicklungsabhängigkeit für die eigenen Tests der Bridge).

## Modus pro Plattformlinie

| Laravel | 2.5 | 3.3 | 4.6 | 5.x (Synergy 7.4) | 6.x (Synergy 8.2) |
|---|---|---|---|---|---|
| 11 | Proxy | Proxy | Proxy | **im Prozess** | Proxy |
| 12 | Proxy | Proxy | Proxy | **im Prozess** | Proxy |
| 13 | Proxy | Proxy | Proxy | **im Prozess** | **im Prozess** |

Im Prozess setzt voraus, dass die Synergy der Linie die Symfony-Hauptversion ist, für die Laravel gebaut wurde, und das
Gate `laravel-shared-deps`, das seinen Nachweis auf 5.x und 6.x bestanden hat und dort standardmäßig eingeschaltet ist.
Eine Website kann es ausschalten (`exponential_multi_kernel.gates.laravel-shared-deps: false`), um Laravel dennoch über
Proxy zu betreiben.

**Nicht neben einem WordPress im Prozess:** Die Helfer von Laravel sind Composer-„files“-Autoloads, die bei jeder
Anfrage geladen werden, und WordPress schlägt dann mit „Cannot redeclare __()“ fehl. Der Kollisionsscanner verschiebt
die neuere Instanz in den Proxy-Modus.

## Installation

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-laravel-bridge:~1.4.0.0   # auch sein Profil
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --dry-run
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --pool-user=shop --apply-system --yes
```

`kernel:add` plant und wendet an:

- **im Prozess:** `composer require laravel/framework --no-scripts` (wiederhergestellt, falls es fehlschlägt), ein
  Anwendungsgerüst unter `laravel/<name>`, eine `APP_KEY`-Datei;
- **Proxy:** `composer create-project laravel/laravel --no-scripts` nach `laravel/<name>`, die Middleware des
  Begleiters, den PHP-FPM-Pool unter `var/multi-kernel/system/<name>/` und die Datei mit dem Signaturschlüssel.

Geheimnisse sind Dateien unter `var/multi-kernel/secrets/` (Modus 0640), auf die Umgebungsvariablen verweisen, die der
Befehl nennt; nie Werte in der Konfiguration.

## Im Prozess

Die Anwendung wird bei der ersten Verwendung aus ihrer `bootstrap/app.php` erzeugt, und jede Anfrage läuft im
Zustandswächter des Bundles. Die Umgebung von Laravel (`APP_KEY`, `APP_ENV` ...) existiert nur im Wächter;
Sitzungs- und Anmelde-Cookies der Plattform erreichen Laravel nie; der Exception-Bootstrapper von Laravel wird nach jeder
Anfrage abgekoppelt.

## Über Proxy

Laravel lebt in seinem eigenen Composer-Projekt und PHP-FPM-Pool, sodass seine Pakete nie auf die der Plattform
treffen. Die Middleware des Begleiters (companion) (`companion/VerifyExponentialIdentity.php`, eigenständig, kopiert nach
`app/Http/Middleware`) prüft die signierte Identität der Plattform, weist Wiederholungen poolweit über den Cache von
Laravel ab und setzt den verknüpften Benutzer für die Anfrage.

## Befehlszeile und Scheduler

```bash
bin/console exponential:kernel:run shop -- migrate --force       # artisan mit der Umgebung der Instanz
bin/console exponential:kernel:run shop --cron                   # artisan schedule:run
bin/console exponential:kernel:run shop --cron --print-timer     # systemd-Units für alle 5 Minuten
```

## Entfernen

```bash
bin/console exponential:kernel:remove shop --yes
bin/console exponential:kernel:remove shop --purge --yes --confirm-name=shop --apply-system
```

Ein Purge dumpt die Tabellen der Datenbank, die die `.env` der Anwendung nennt (MySQL oder MariaDB; `DB_PREFIX` grenzt
sie ein), in die Sicherung und löscht sie dann; andere Datenbanktreiber werden im Plan genannt und bleiben unberührt.

## Migration von Laravel

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add laravel --mode=proxy ... --dry-run`, oder die laufende Anwendung unverändert mit `exponential:kernel:add generic --upstream-url=...`.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle keine eigene Quelle: `sql`, `rest_api`, `json` oder `csv`.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit Laravel neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Verwandt: [Identität](identitaet.md) · [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md) · [Fehlersuche](fehlersuche.md)
