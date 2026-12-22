---
title: Eine neue Website mit der Multi-Kernel Bridge installieren
audience: developer, admin, hosting
summary: Pfad B der Exponential Platform Multi-Kernel Bridge - ein neues Exponential-Platform-Projekt (Platform Legacy mit dem Exponential-6-Kernel, oder DXP nur mit Symfony) mit MKB, Bridge und Profil vom ersten Tag an: Distribution und Release der Linie wählen, Bundle und Bridge verlangen, die Instanz planen und hinzufügen, prüfen, ihre Werkzeuge und ihren Cron über die Plattform ausführen, die optionale gemeinsame Ebene und Importe, Rückweg.
keywords: neue Website, Neuinstallation, Pfad B, installieren, composer create-project, exponential-platform-legacy, exponential-platform-dxp-skeleton, exponential:kernel:add, Bridge, Profil, 1.4.0.0, 1.3.0.0, 1.2.0.0, 1.1.0.0, 1.0.0.0, mkb-install, exponential:kernel:run, hub, SQLi Import, new site, new installation
type: guide
---
# Eine neue Website installieren (Pfad B)

[MKB-Anleitung](README.md) · Anderer Pfad: [Eine bestehende Website migrieren](bestehende-site-migrieren.md) · Einzelheiten: [Installation auf jeder Plattformlinie](installation.md)

Welcher Pfad ist Ihrer? Eine laufende Website, die unter Exponential kommen soll: [Pfad A](bestehende-site-migrieren.md).
Ein neues Projekt mit MKB vom ersten Tag an: diese Seite. Ein bestehendes Exponential-Platform-Projekt, dem ein
fremder Kernel hinzugefügt wird: diese Seite ab Schritt 3.

## Die Schritte

1. **Distribution wählen.**
   - Mit Exponential 6 neben der Plattform (Legacy-Administration, SQLi Import, Exponential-6-Erweiterungen):
     **Exponential Platform Legacy** (`se7enxweb/exponential-platform-legacy`, Linien 2.5/3.3/4.6/5.0) oder Nexus
     1.2.0.x oder älter. Linie 2.5:
     `composer create-project --ignore-platform-req=php+ se7enxweb/exponential-platform-legacy:~2.5.0.8 exponential_website`;
     die anderen Linien: das README ihres Zweigs.
   - Nur Symfony: **Exponential Platform DXP**:
     `composer create-project se7enxweb/exponential-platform-dxp-skeleton exponential_website` (ohne Exponential-6-Kernel).
   Dann nach dem README dieses Projekts Datenbank und Website installieren.
2. **Das Release des Bundles für die Linie wählen:** 6.x `~1.4.0.0`, 5.x `~1.3.0.0`, 4.6 `~1.2.0.0`, 3.3 `~1.1.0.0`,
   2.5 `~1.0.0.0`; Profile `1.0.0.0` (siehe [die Releases](installation.md#die-releases)).
3. **Bundle verlangen:** `composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0`
   (2.5: `bin/mkb-install register`, `bin/mkb-install config`).
4. **Eine Bridge je fremdem Kernel** (holt ihr Profil):
   `composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0`, dann `bin/console exponential:kernel:doctor`.
5. **Die Instanz planen:** `bin/console exponential:kernel:add wordpress --path=/blog --dry-run`. Die
   Kompatibilitätsprüfung wählt im Prozess oder Proxy; `--mode=proxy` erzwingt Proxy.
6. **Hinzufügen:** `bin/console exponential:kernel:add wordpress --path=/blog --yes` - installiert die eigenen Pakete
   des fremden Kernels (etwa den WordPress-Kern) mit Composer auf dieser Website. Ein Proxy-Kernel mit eigenem Pool:
   `bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --pool-user=shop --apply-system --yes`.
   Setzen Sie die ausgegebenen Umgebungsvariablen (Datenbankzugang, Schlüsseldateien).
7. **Prüfen:** `exponential:kernel:list`, `exponential:kernel:status`, `exponential:kernel:route:match <url>`,
   `exponential:kernel:conformance <name>` (Proxy-Instanzen), `exponential:kernel:doctor`.
8. **Werkzeuge und Cron des Kernels über die Plattform:** `bin/console exponential:kernel:run blog -- plugin list`;
   `bin/console exponential:kernel:run shop --cron --print-timer` gibt systemd-Units für seinen Cron aus.
9. **Wahlweise die gemeinsame Ebene:** `hub.enabled: true` und die Hub-Routing-Datei,
   `bin/console exponential:kernel:hub install`.
10. **Wahlweise Importe:** mit Platform Legacy den
    [Import-Siteaccess einrichten](bestehende-site-migrieren.md#den-import-siteaccess-einrichten) (Exponential 6.0.15,
    `dev-main`, `-s <siteaccess>`) und die Website mit SQLi Import aus Dateien oder anderen Systemen füllen.

**Rückweg:** `bin/console exponential:kernel:remove <name> --yes` (Daten bleiben) oder `--purge ...` (vorher
gesichert), dann `composer remove` für die Bridge.

Verwandt: [Konsolenbefehle](konsolenbefehle.md) · [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)
