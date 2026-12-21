---
title: Die Multi-Kernel Bridge auf jeder Plattformlinie installieren
audience: developer, admin, hosting
summary: Wie Sie die Exponential Platform Multi-Kernel Bridge auf DXP 2.5, 3.3, 4.6, 5.x und 6.x installieren - Zweig und PHP-Version pro Linie, die Composer-Constraints der ersten Releases (1.0.0.0 auf 2.5 bis 1.4.0.0 auf 6.x, Profile 1.0.0.0), die Registrierung ohne Flex unter 2.5 mit mkb-install, eine erste Instanz hinzufügen und prüfen, die optionale gemeinsame Ebene, eine Instanz entfernen und eine Website auf die nächste Plattformlinie bringen.
keywords: Installation, installieren, Composer, Packagist, 1.4.0.0, 1.3.0.0, 1.2.0.0, 1.1.0.0, 1.0.0.0, Release, Symfony Flex, AppKernel, mkb-install, ohne Flex, DXP 2.5, DXP 3.3, DXP 4.6, DXP 5.x, DXP 6.x, exponential:kernel:add, exponential:kernel:doctor, kernel:remove, Aktualisierung, Plattformlinie, install, no Flex, upgrade, platform line
type: guide
---
# Installation auf jeder Plattformlinie

[MKB-Anleitung](README.md) · Weiter: [Konsolenbefehle](konsolenbefehle.md)

Das Bundle und seine Bridges folgen der Plattformlinie: ein Zweig pro Linie, überall dieselben Befehle. Nur DXP 2.5,
das kein Symfony Flex hat, registriert das Bundle stattdessen mit einem kleinen Installationsskript.

## Inhalt

1. [Den Zweig für Ihre Linie wählen](#den-zweig-für-ihre-linie-wählen)
2. [Das Bundle und eine Bridge einbinden](#das-bundle-und-eine-bridge-einbinden)
3. [DXP 2.5: Registrierung ohne Flex](#dxp-25-registrierung-ohne-flex)
4. [Eine erste Instanz hinzufügen](#eine-erste-instanz-hinzufügen)
5. [Prüfen](#prüfen)
6. [Eine Instanz entfernen](#eine-instanz-entfernen)
7. [Auf die nächste Plattformlinie wechseln](#auf-die-nächste-plattformlinie-wechseln)

## Den Zweig für Ihre Linie wählen

| Plattformlinie | Bundle und Bridges | Symfony (7x Synergy) | PHP | Registrierung |
|---|---|---|---|---|
| DXP 6.x | `~1.4.0.0` (Zweig `6.x`) | 8.2 | 8.4+ | Symfony Flex: `config/bundles.php` |
| DXP 5.x | `~1.3.0.0` (Zweig `5.x`) | 7.4 | 8.3+ | Flex |
| DXP 4.6 | `~1.2.0.0` (Zweig `4.x`) | 5.4 | 7.4 bis 8.5 | Flex |
| DXP 3.3 | `~1.1.0.0` (Zweig `3.x`) | 5.4 | 8.0+ | Flex |
| DXP 2.5 | `~1.0.0.0` (Zweig `2.x`) | 3.4 | 7.4+ | ohne Flex: `bin/mkb-install` |

Der Zweig `6.x` ist die Referenzimplementierung; `5.x` ist derselbe Code, `4.x` entsteht aus `5.x` durch ein
automatisches Downgrade, `3.x` ist derselbe Code wie `4.x`, und `2.x` ergänzt die Unterschiede von Symfony 3.4 und den
Installer ohne Flex. Die Profile haben einen einzigen Zweig, `1.x`, für jede Linie: Sie beschreiben den Upstream, nicht
die Plattform.


### Die Releases

Die ersten Releases tragen für das Bundle und alle sechs Bridges einer Linie dieselbe Nummer; die Tags haben kein `v` davor.

| Plattformlinie | Zweig | Release | Constraint | GitHub-Releases |
|---|---|---|---|---|
| DXP 6.x | `6.x` | 1.4.0.0 | `~1.4.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.4.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.4.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.4.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.4.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.4.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.4.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.4.0.0) |
| DXP 5.x | `5.x` | 1.3.0.0 | `~1.3.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.3.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.3.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.3.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.3.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.3.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.3.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.3.0.0) |
| DXP 4.6 | `4.x` | 1.2.0.0 | `~1.2.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.2.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.2.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.2.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.2.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.2.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.2.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.2.0.0) |
| DXP 3.3 | `3.x` | 1.1.0.0 | `~1.1.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.1.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.1.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.1.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.1.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.1.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.1.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.1.0.0) |
| DXP 2.5 | `2.x` | 1.0.0.0 | `~1.0.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.0.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.0.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.0.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.0.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.0.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.0.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.0.0.0) |
| jede Linie | `1.x` (Profile) | 1.0.0.0 | `~1.0.0.0` | [wordpress](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-wordpress/releases/tag/1.0.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-laravel/releases/tag/1.0.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-drupal/releases/tag/1.0.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-joomla/releases/tag/1.0.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-symfony-app/releases/tag/1.0.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-codeigniter/releases/tag/1.0.0.0), [exponential](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-exponential/releases/tag/1.0.0.0), [generic](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-generic/releases/tag/1.0.0.0) |

## Das Bundle und eine Bridge einbinden

Nichts zu konfigurieren: Jedes Paket liegt auf Packagist. Verlangen Sie das Release Ihrer Linie:

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0   # holt auch sein Profil
bin/console exponential:kernel:doctor
```

Verwenden Sie das Release Ihrer Linie (`~1.3.0.0` auf 5.x, `~1.2.0.0` auf 4.6, `~1.1.0.0` auf 3.3, `~1.0.0.0` auf
2.5). Die Bridges sind `exponential-platform-wordpress-bridge`, `-laravel-bridge`, `-drupal-bridge`, `-joomla-bridge`,
`-symfony-app-bridge` und `-codeigniter-bridge`, alle unter `se7enxweb/`. Sie brauchen nur die Bridges der Kernel, die
Sie hinzufügen; die Ziele generic und Exponential brauchen überhaupt keine Bridge.

Kein Plattformpaket verlangt das Bundle oder einen fremden Kernel, und die Grundsatzprüfung des Doctors meldet es, falls
das je der Fall sein sollte. Die eigenen Pakete eines fremden Kernels (WordPress-Core, Laravel, Drupal ...) installiert
`exponential:kernel:add` auf der Website, die sie anfordert, nie die Bridge.

## DXP 2.5: Registrierung ohne Flex

DXP 2.5 läuft auf Synergy 3.4 mit einem `AppKernel` und ohne Symfony Flex, daher bringt der Zweig `2.x` ein eigenes,
umkehrbares Registrierungsskript mit. 2.5-Projekte setzen das `bin-dir` von Composer auf `bin/`, daher heißt das Skript
dort `bin/mkb-install` (`vendor/bin/mkb-install` mit dem Standard-bin-dir). Es läuft, bevor die Konsole das Bundle
kennt, und ist daher ein einfaches Skript ohne Container.

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.0.0.0
bin/mkb-install register --dry-run        # zeigt, was hinzugefügt würde
bin/mkb-install register                  # fügt das Bundle zu app/AppKernel.php hinzu
bin/mkb-install config                    # app/config/exponential_multi_kernel.yml und sein Import
bin/console exponential:kernel:list

# eine Bridge fügt ihr eigenes Bundle auf dieselbe Weise hinzu
bin/mkb-install register 'Exponential\MultiKernel\WordPress\ExponentialWordPressBridgeBundle'

# alles, was es hinzugefügt hat, lässt sich wieder herausnehmen, sonst nichts
bin/mkb-install unregister
```

| | 3.3 und neuer | 2.5 |
|---|---|---|
| Registrierung des Bundles | `config/bundles.php` (Flex) | `app/AppKernel.php::registerBundles()` |
| Konfigurationsdatei | `config/packages/exponential_multi_kernel.yaml` | `app/config/exponential_multi_kernel.yml`, importiert aus `app/config/config.yml` |
| Konsole | `bin/console` | `bin/console` |
| Erzeugte Dateien | `var/multi-kernel/` | `var/multi-kernel/` |

Die Regeln des Installers:

- **Nur markierte Zeilen.** Jede Zeile, die er zu `AppKernel.php` hinzufügt, endet mit `// exponential-multi-kernel`,
  und der Import in `config.yml` trägt `# exponential-multi-kernel`; `unregister` entfernt genau diese Zeilen.
- **Zuerst eine Sicherung.** Die Datei wird vor jeder Änderung nach `var/multi-kernel/backup/<time>/` kopiert.
- **Nie ein kaputter Kernel.** Nach dem Hinzufügen von Zeilen muss `AppKernel.php` `php -l` bestehen; tut es das nicht,
  wird die vorherige Datei zurückgeschrieben und der Befehl schlägt mit Exit-Code 2 fehl.
- **Idempotent.** Ein bereits eingetragenes Bundle oder ein bereits vorhandener Import bleibt unberührt. `--dry-run`
  zeigt die Änderung.

Unter 2.5 bleibt die Sperre für Sicherheitsmeldungen in Composer eingeschaltet: Die `composer.json` des Zweigs trägt die
dokumentierte Fork-Nachweisliste in `config.policy.advisories.ignore-id` und `config.audit.ignore`, wobei jeder Eintrag
das 7x-Fork-Release mit der Korrektur nennt (siehe
[Sicherheit](sicherheit.md#sicherheitsmeldungen-und-die-fork-nachweisliste)).

## Eine erste Instanz hinzufügen

```bash
bin/console exponential:kernel:add wordpress --path=/blog --dry-run      # der Plan, nichts wird geändert
bin/console exponential:kernel:add wordpress --path=/blog --yes
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop \
    --pool-user=shop --apply-system --yes                                 # über Proxy, mit seinem Pool
bin/console exponential:kernel:list
bin/console exponential:kernel:conformance shop                           # Instanzen über Proxy
```

`kernel:add` gibt die zu setzenden Umgebungsvariablen aus (Datenbankzugangsdaten, Dateien mit Signaturschlüsseln); es
schreibt nie ein Geheimnis in die Konfiguration. Ohne `--apply-system` ändert sich außerhalb des Projekts nichts: Die
erzeugte PHP-FPM-Pool-Datei wartet in `var/multi-kernel/system/<name>/` auf die Prüfung und auf
`exponential:kernel:system:apply <name>`.

Die Option für die fremde Version heißt `--kernel-version`, weil die Symfony-Konsole `--version` für sich selbst
reserviert.

## Prüfen

```bash
bin/console exponential:kernel:doctor               # Einrichtung, Profile, Pool-PHP, Sicherheitsmeldungen
bin/console exponential:kernel:status               # Instanzen, Routen, antwortet jeder Upstream
bin/console exponential:kernel:route:match https://www.example.com/blog/hello
bin/console exponential:kernel:route:export --server=nginx --check   # nur für Routen, die am Edge geroutet werden
```

## Eine Instanz entfernen

```bash
bin/console exponential:kernel:remove shop --dry-run                      # was entfernt würde
bin/console exponential:kernel:remove shop --yes                          # nur die Registrierung (der Standard)
bin/console exponential:kernel:remove shop --purge --yes --confirm-name=shop --apply-system
composer remove se7enxweb/exponential-platform-laravel-bridge             # wenn keine Instanz sie mehr verwendet
```

Der Standard entfernt die Instanz, ihre Routen und ihren Platz in der Fallback-Kette; Dateien, Tabellen, der Pool und
die Composer-Pakete bleiben. `--purge` sichert zuerst alles nach `var/multi-kernel/backup/<time>-<name>/` (die
Konfiguration, einen Dump der Tabellen der Instanz, eine `manifest.json`), verschiebt dann die Verzeichnisse der Instanz
dorthin und löscht ihre Tabellen. Siehe [Konsolenbefehle](konsolenbefehle.md#exponentialkernelremove).

## Auf die nächste Plattformlinie wechseln

Eine Website von DXP 2.5 auf 3.3 zu bringen (oder von 3.3 auf 4.6, von 4.6 auf 5.x, von 5.x auf 6.x) bedeutet, die
nächste Hauptversion des Bundles und jeder Bridge im selben Composer-Lauf zu verlangen, dann:

```bash
bin/console cache:clear
bin/console exponential:kernel:doctor      # die Modus-Entscheidungen werden für die neue Linie neu getroffen
```

Der Doctor meldet jede Instanz, deren Modus die neue Linie anders wählen würde (ein Kernel, der auf 5.x im Prozess
passt, braucht auf 4.6 vielleicht einen Proxy, und umgekehrt), und sagt Ihnen, was zu tun ist. Um den Modus einer
Instanz zu ändern, entfernen Sie sie (`exponential:kernel:remove <name>`, das die Daten behält) und fügen sie mit
`--set reconfigure=1` erneut hinzu; WordPress verwendet seine Tabellen weiter. Um das PHP eines Pools zu ändern, setzen
Sie `options.pool_php` und führen `exponential:kernel:system:apply <name> --pool-php=<version>` aus.

Von **2.5 auf 3.3** wechselt die Registrierung von `AppKernel` zu Symfony Flex:

1. `bin/mkb-install unregister` entfernt genau die Zeilen, die es zu `app/AppKernel.php` hinzugefügt hat, und den Import
   aus `app/config/config.yml` (vorher wird eine Sicherung angelegt).
2. Verschieben Sie `app/config/exponential_multi_kernel.yml` nach `config/packages/exponential_multi_kernel.yaml`
   (gleicher Inhalt).
3. Verlangen Sie das Bundle und die Bridges in `~1.1.0.0`; Flex registriert sie in `config/bundles.php`.

Die Entwicklungszweige bleiben als `2.x-dev` bis `6.x-dev` (Profile `1.x-dev`) auf Packagist, um Kommendes zu testen.
