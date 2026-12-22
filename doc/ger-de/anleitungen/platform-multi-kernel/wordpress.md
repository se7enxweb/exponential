---
title: WordPress mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: WordPress 6 und 7 neben Exponential Platform mit der WordPress-Bridge - im Prozess auf jeder Linie von DXP 2.5 bis 6.x mit MySQL oder MariaDB, über Proxy mit eigenem PHP-FPM-Pool bei PostgreSQL, für eine zweite Instanz oder unter persistenten Workern; was kernel:add installiert, das Must-use-Plugin des Begleiters und seine Einstellungen, wp-cli und Cron über exponential:kernel:run, Plugins nur über Composer, und das Entfernen.
keywords: WordPress, WordPress 6, WordPress 7, WordPress-Bridge, wordpress bridge, exponential-platform-wordpress-bridge, im Prozess, in-process, Proxy, proxy, PHP-FPM, mu-plugin, exp-mkb-companion, Begleiter, companion, EXP_MKB_KEYS, EXP_MKB_KEYS_FILE, EXP_MKB_USERS, EXP_MKB_LINK_BY_LOGIN, wp-cli, WP-Cron, DISALLOW_FILE_MODS, johnpbloch/wordpress-core, Tabellenpräfix, table prefix
type: guide
---
# WordPress

[MKB-Anleitung](README.md) · Zurück: [Konsolenbefehle](konsolenbefehle.md) · Weiter: [Laravel](laravel.md)

**Paket:** `se7enxweb/exponential-platform-wordpress-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-wordpress-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-wordpress-bridge)), mit seinem Profil
`se7enxweb/exponential-platform-multi-kernel-profile-wordpress`. **Versionen:** WordPress 6 und 7.

Die Bridge verlangt nie WordPress. `exponential:kernel:add wordpress` installiert den WordPress-Core mit Composer, auf
der Website, die ihn anfordert.

## Modus pro Plattformlinie

| WordPress | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|
| 6 | im Prozess | im Prozess | im Prozess | im Prozess | im Prozess |
| 7 | im Prozess | im Prozess | im Prozess | im Prozess | im Prozess |

WordPress verwendet kein Symfony und passt daher auf jede Linie. Es läuft stattdessen **über Proxy**, wenn die
Datenbank der Plattform nicht MySQL oder MariaDB ist (WordPress unterstützt nur MySQL; es erhält dann eine eigene
MySQL-Datenbank), für eine zweite WordPress-Instanz (eine Kopie pro Prozess), wenn seine globalen Funktionen mit einem
anderen Kernel im Prozess kollidieren (die Helfer von Laravel, `site_url()` von CodeIgniter), und unter persistenten
Workern (Velocity, FrankenPHP-Worker), die nur im Proxy-Modus eine Hauptanfrage pro Prozess bedienen. `--mode=proxy`
erzwingt es.

## Installation

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0   # auch sein Profil
bin/console exponential:kernel:add wordpress --path=/blog --dry-run
bin/console exponential:kernel:add wordpress --path=/blog --yes
```

`kernel:add` plant und wendet an:

1. `composer require johnpbloch/wordpress-core --no-scripts`, wiederhergestellt, falls es fehlschlägt;
2. das eigene `wordpress/<name>/wp-content` der Instanz mit dem Begleiter in `mu-plugins`; das Tabellenpräfix
   (standardmäßig `wp_<name>_`) wird zuerst gegen die Datenbank geprüft, und eine Kollision verweigert das Hinzufügen;
3. `var/multi-kernel/system/<name>/static-assets.conf`: Apache- und nginx-Regeln, die nur die statischen Dateien von
   WordPress ausliefern, nie sein PHP;
4. im Proxy-Modus: der PHP-FPM-Pool, ein Front-Controller und eine `wp-config.php` ohne Geheimnisse sowie die Datei mit
   dem Signaturschlüssel (`var/multi-kernel/secrets/<name>-keys.json`, Modus 0640), auf die die Umgebungsvariable
   verweist, die der Befehl nennt.

Datenbankzugangsdaten sind Verweise: die Teile von `DATABASE_URL` für dieselbe Datenbank oder `EXP_MKB_<NAME>_DB_*` für
eine getrennte (`--db-mode=separate`).

## Im Prozess

WordPress läuft im PHP-Prozess der Plattform:

- es startet bei Bedarf, so wie WP-CLI WordPress lädt (Konstanten, dann `wp-settings.php`);
- jeder Aufruf läuft im Zustandswächter des Bundles, sodass Superglobals, Arbeitsverzeichnis, Handler, Locale, Zeitzone
  und Ausgabepuffer der Plattform danach wiederhergestellt werden;
- `wp_redirect()` und `wp_die()` werden zu Exceptions statt `exit`, und Status, Header und Cookies, die WordPress
  sendet, werden in die Antwort der Plattform übernommen;
- die `shutdown`-Aktionen von WordPress laufen im Wächter; WP-Cron ist ausgeschaltet (es läuft über einen Timer, siehe
  unten);
- Updater und Dateibearbeitung sind ausgeschaltet (`DISALLOW_FILE_MODS`, `AUTOMATIC_UPDATER_DISABLED`): Plugins und
  Themes werden mit Composer installiert;
- Sitzungs- und Anmelde-Cookies der Plattform erreichen WordPress nie;
- ein fataler Fehler in WordPress endet in einer einfachen Fehlerseite und einer Logzeile, nie in einer halben Seite.

```yaml
exponential_multi_kernel:
    instances:
        blog:
            kernel: wordpress
            version: '6'
            mode: in-process
            root: '%kernel.project_dir%/wordpress'
            public_base_url: 'https://www.example.com/blog'
            identity: { mode: none }
            options:
                table_prefix: wp_blog_
                constants:
                    DB_NAME: '%env(EXP_MKB_BLOG_DB_NAME)%'
                    DB_USER: '%env(EXP_MKB_BLOG_DB_USER)%'
                    DB_PASSWORD: '%env(EXP_MKB_BLOG_DB_PASSWORD)%'
                    DB_HOST: '%env(EXP_MKB_BLOG_DB_HOST)%'
    routes:
        blog: { upstream: blog, path: /blog }
```

## Über Proxy

Das Bundle spricht FastCGI mit dem eigenen PHP-FPM-Pool von WordPress. Das Must-use-Plugin des Begleiters (companion)
`companion/mu-plugins/exp-mkb-companion.php` prüft die signierte Identitätszusicherung (Schlüssel, Zielgruppe,
Lebensdauer, Bindung an die Anfrage, Wiederholung) und meldet den verknüpften WordPress-Benutzer für die Anfrage an.
Alles Unsignierte oder falsch Signierte wird ignoriert.

Einstellungen des Begleiters, als Konstanten oder Umgebungsvariablen, nie als wörtliche Geheimnisse:

| Einstellung | Bedeutung |
|---|---|
| `EXP_MKB_INSTANCE` | Der Name der Instanz (die Zielgruppe der Zusicherung) |
| `EXP_MKB_KEYS_FILE` | Eine Datei mit den Schlüsseln als JSON (Schlüssel-ID => Base64-Geheimnis), nur für den Pool-Benutzer lesbar. Bevorzugt: `env[]` von PHP-FPM entfernt JSON-Anführungszeichen |
| `EXP_MKB_KEYS` | Dasselbe JSON direkt |
| `EXP_MKB_USERS` | `platform-master` (der Standard) oder `two-way`: der zugesicherte, verknüpfte Benutzer wird angemeldet; `separate`: WordPress hält seine eigenen Benutzer getrennt |
| `EXP_MKB_LINK_BY_LOGIN` | Bestehende WordPress-Benutzer über Login oder E-Mail verknüpfen |
| `EXP_MKB_APPLY_ROLES` | `0` hindert den Begleiter daran, die zugeordneten Rollen anzuwenden |

## Befehlszeile und Cron

```bash
bin/console exponential:kernel:run blog -- plugin list            # wp-cli mit der Umgebung der Instanz
bin/console exponential:kernel:run blog --cron                    # fällige WP-Cron-Ereignisse
bin/console exponential:kernel:run blog --cron --print-timer      # systemd-Units für alle 5 Minuten
```

Code-Installationen über die Befehlszeile werden verweigert; verwenden Sie Composer.

## Entfernen

```bash
bin/console exponential:kernel:remove blog --yes                                  # nur die Registrierung
bin/console exponential:kernel:remove blog --purge --yes --confirm-name=blog      # auch die Daten, zuvor gesichert
```

Mit `--db-mode=separate` werden die Tabellen der Instanz in ihrer eigenen Datenbank in die Sicherung gedumpt und dann
gelöscht; in der Datenbank der Plattform übernimmt das das Bundle.

## Migration von WordPress

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add wordpress --name=blog --path=/blog --mode=proxy --table-prefix=<sein Präfix> --set reconfigure=1 --no-composer --dry-run` (nutzt seine Tabellen; `--db-mode=separate` für eine eigene Datenbank).
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle `wxr`: die WordPress-Exportdatei (Werkzeuge, Exportieren).
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit WordPress neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Verwandt: [Identität](identitaet.md) · [Caching und Leeren](caching-und-leeren.md) · [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)
