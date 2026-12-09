# Der Upgrade-Schritt expReactUpgradeStepSsrBundle (ExtensionStepList)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Ein Update über Composer oder xne bringt die neuen Quellen von `sevenx_themes_react`, aber nicht ihren Build:
`ssr/dist` ist nicht Teil des Pakets. Die Erweiterung meldet daher beim `exp:upgrade` des Kernels einen
Upgrade-Schritt an, der das vorgebaute Paket des installierten Release an seinen Platz bringt. Diese Seite erklärt,
wie der Schritt gefunden wird, was er tut und was Sie prüfen, wenn die Erweiterung nur in einem Siteaccess
eingeschaltet ist.

## Die Anmeldung

```ini
# extension/sevenx_themes_react/settings/upgrade.ini.append.php
[UpgradeSettings]
# The prebuilt SSR service (ssr/dist) from the release bundle, checked against ssr/bundle.sha256
ExtensionStepList[]=expReactUpgradeStepSsrBundle
```

| Eigenschaft | Wert |
|---|---|
| Klasse | `expReactUpgradeStepSsrBundle` (`classes/expreactupgradestepssrbundle.php`), erbt von `expUpgradeBaseStep` |
| Id | `6.0.15-sevenx-themes-react-ssr-bundle` |
| Stufe | `scripts` |
| Beschreibung | The prebuilt SSR service of sevenx_themes_react (ssr/dist), checked against its pinned SHA-256 |

## Wie der Kernel Schritte von Erweiterungen findet

`expUpgradeRegistry::fromSettings()` liest `upgrade.ini [UpgradeSettings] StepList[]` und `ExtensionStepList[]`. Es
liest `upgrade.ini` so, wie die Dateien jetzt auf der Platte stehen (am INI-Cache vorbei), mit den Overrides und den
Einstellungen der **im Konsolenlauf aktiven Erweiterungen**. Das heißt:

- eine Erweiterung in `ActiveExtensions[]` (`settings/override/site.ini.append.php`) sieht jedes
  `./console exp:upgrade`, und ihr Schritt läuft;
- eine Erweiterung, die nur in `ActiveAccessExtensions[]` eines Siteaccess eingeschaltet ist, ist in einem
  einfachen Konsolenlauf nicht aktiv: Ihre `upgrade.ini.append.php` wird nicht gelesen, ihr Schritt nicht aufgeführt.

`sevenx_themes_react` ist eine Design-Erweiterung (`DesignExtensions[]=sevenx_themes_react` in ihrer `design.ini`).
Schalten Sie sie in `ActiveExtensions[]` ein, wie es das Site-Paket tut:

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=sevenx_themes_react
```

Wenn Sie sie pro Siteaccess belassen, bringen Sie das festgelegte Paket nach jedem Update von Hand an seinen Platz
([Das vorgebaute Paket](vorgebautes-paket.md)).

## Prüfen, ob der Schritt aufgeführt ist

```bash
./console exp:upgrade --stages=scripts          # Probelauf der Stufe scripts
./console exp:upgrade:steps | grep react         # jeder Schritt in seiner Reihenfolge
```

Der Probelauf nennt den Schritt und was er tun würde, zum Beispiel
`download sevenx_themes_react-ssr-dist-0.0.1.5.tar.gz, check its SHA-256 against ssr/bundle.sha256, unpack it into ssr/dist`.
Eine in den Einstellungen genannte Klasse, die sich nicht laden lässt, wird als
`the step class ... does not exist (autoloads not regenerated, or the extension is not active)` gemeldet: Erzeugen
Sie die Autoloads der Erweiterungen neu (`php bin/php/ezpgenerateautoloads.php -e`) und prüfen Sie die Aktivierung.

## Was der Schritt tut

1. **detect**: nicht anwendbar ohne `ssr/bundle.sha256` (ein Quell-Checkout); fehlend ohne `ssr/dist/server.js`;
   vorhanden bei einem lokalen Build (ohne Marke) oder beim festgelegten Paket; fehlend bei einem Paket eines
   anderen Release.
2. **plan**: eine Zeile, Download und Prüfung, oder nichts.
3. **apply**: liest die Version aus `ezinfo.php`, lädt
   `https://github.com/se7enxweb/sevenx_themes_react/releases/download/v<version>/sevenx_themes_react-ssr-dist-<version>.tar.gz`,
   vergleicht dessen SHA-256 mit der Festlegung (eine Abweichung beendet den Schritt: `nothing was changed`), entpackt
   es, kopiert `dist/` nach `ssr/dist` und schreibt die Marke `ssr/dist/.bundle.sha256`.

Er antwortet mit `ssr/dist of <version> put in place (...)` und erinnert an den Neustart des SSR-Dienstes.

## Ausführen

```bash
./console exp:upgrade --stages=scripts --apply
vcc node restart <site>                    # oder: systemctl restart exp-react-ssr@<Site-Benutzer>
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

`./console exp:upgrade --apply` führt ihn mit allen anderen offenen Schritten aus, und `xne upgrade` ruft das
`exp:upgrade` des Kernels auf; der Schritt ist also Teil jedes regulären Upgrades.

## Siehe auch

- [Das vorgebaute Paket und seine festgelegte SHA-256](vorgebautes-paket.md)
- [Eine Installation mit React über xne aktualisieren](xne-upgrade.md)
- [Upgrade-Schritte für Erweiterungen](../../anleitungen/upgrade-schritte-fuer-erweiterungen.md)
- [Aktualisieren mit der Konsole](../../anleitungen/aktualisieren-mit-der-konsole.md)
- [Referenz: INI-Einstellungen](referenz-ini-einstellungen.md)
