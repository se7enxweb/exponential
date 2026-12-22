---
title: Exponential Platform Multi-Kernel Bridge (MKB)
audience: developer, admin, hosting
summary: Das Handbuch der Exponential Platform Multi-Kernel Bridge (MKB) - ein Exponential-Platform-Projekt (DXP 2.5 bis 6.x), das WordPress, Laravel, Drupal, Joomla, Symfony-Anwendungen, CodeIgniter, andere Exponential-Installationen und jede HTTP-Anwendung daneben betreibt, im Prozess oder über Proxy, mit einem Router und Legacy-Fallback, einer signierten Identität, Cookie-Trennung, einem Leeren für jede Cache-Ebene und konsolenorientierten exponential:kernel-Befehlen; welche Seite Sie für welches Ziel lesen.
keywords: Multi-Kernel, Multi-Kernel Bridge, MKB, Exponential Platform, DXP, fremder Kernel, WordPress, Laravel, Drupal, Joomla, Symfony-Anwendung, CodeIgniter, Plone, Python, Ruby, WSGI, ASGI, Rack, im Prozess, Proxy-Modus, PHP-FPM, FastCGI, exponential:kernel:add, Routentabelle, Legacy-Fallback, Übersicht der Anleitung, foreign kernel, Symfony app, in-process, proxy mode, route table, legacy fallback, guide index
type: guide
---
# Exponential Platform Multi-Kernel Bridge (MKB)

Dieses Handbuch ist für Entwickler, Administratoren und Hosting-Teams, die mit einem Exponential-Platform-Projekt
andere Anwendungen daneben ausliefern möchten: ein Blog in WordPress, einen Shop in Laravel, ein Intranet in Drupal,
eine Joomla-Website, eine Symfony- oder CodeIgniter-Anwendung, eine ältere Exponential-Installation, eine Python- oder
Ruby-Anwendung. Exponential Platform bleibt die Eingangstür: Sie leitet jede Anfrage weiter, übergibt der Anwendung
dahinter eine signierte Identität, hält die Cookies jedes Kernels getrennt und leert jede Cache-Ebene auf einmal.

[Anleitungen](../README.md) · Verwandt: [Legacy-Bridge](../../funktionen/6.0/legacy-bridge.md) ·
[Namen der Platform-Konsolenbefehle](../../spezifikationen/6.0/platform-konsolenbefehle.md) ·
[Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md) · [Geheimnisspeicher](../../funktionen/6.0/geheimnisspeicher.md)

```
visitor --> Exponential Platform (routing, identity, cookies, cache tags)
              |-- platform routes (Symfony)
              |-- in-process kernel: WordPress, Laravel, Drupal, Symfony app, CodeIgniter (same PHP process)
              |-- proxied kernel: own PHP-FPM pool over FastCGI, or any HTTP application
              '-- fallback chain ... ending in Exponential legacy
```

## Hier beginnen: welcher Pfad ist Ihrer?

| Sie haben heute | Sie möchten | Lesen Sie |
|---|---|---|
| Eine laufende Website in WordPress, Drupal, Joomla, Laravel, CodeIgniter, einer Symfony-Anwendung, Plone, Python, Ruby, irgendeine HTTP-Anwendung oder eine ältere Exponential-Website | Exponential Platform jetzt davor, die Inhalte Schritt für Schritt in Exponential und am Ende (wenn Sie wollen) reines Exponential ohne MKB | **[Pfad A: eine bestehende Website migrieren](bestehende-site-migrieren.md)** |
| Noch nichts | Eine neue Exponential-Platform-Website mit MKB und fremden Kerneln vom ersten Tag an | **[Pfad B: eine neue Website installieren](neue-site-installieren.md)** |
| Ein bestehendes Exponential-Platform-Projekt | Einen fremden Kernel hinzufügen | [Pfad B](neue-site-installieren.md), ab Schritt 3 |

Pfad A hat drei Stufen, jede mit nummerierten Schritten, Prüfungen und Rückweg, und auf jeder dürfen Sie bleiben:

1. **[Die Website unverändert betreiben](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben)** hinter Exponential Platform, über ihre Bridge und ihr Profil
   (`exponential:kernel:add ... --mode=proxy`).
2. **[Inhalte in Stufen importieren](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren)** mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Probelauf,
   Lauf, Bericht, Wiederholen und Rückgängig als Rückweg; dann übergibt `exponential:kernel:route:remove` jeden
   fertigen Abschnitt an Exponential.
3. **[Reines Exponential](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht)**: `exponential:kernel:remove`, `composer remove` für Bridge und Bundle. Die MKB wird
   nicht mehr gebraucht.

## Kurz gesagt

- **Freiwillig, Konsole zuerst.** Kein Plattform-Release verlangt das Bundle oder einen fremden Kernel. Eine Website
  entscheidet sich mit Composer und `bin/console exponential:kernel:add <kernel>` dafür; nur diese Website erhält die
  Pakete.
- **Zwei Modi.** Ein Kernel, der zur Symfony-Version (7x Synergy) und PHP-Version der Linie passt, läuft **im Prozess**:
  Er startet bei Bedarf im PHP-Prozess der Plattform, und die globalen Variablen, Handler, die Locale und die
  Ausgabepuffer der Plattform werden nach jedem Aufruf wiederhergestellt. Jeder andere Kernel läuft **über Proxy**: in
  seinem eigenen PHP-FPM-Pool, erreicht über FastCGI, oder über internes HTTP, mit der PHP-Version, die er braucht. Die
  Kompatibilitätsprüfung wählt den Modus; Sie können den Proxy-Modus erzwingen.
- **Ein Router.** Zuerst die Plattform-Routen, dann Pfad- und Host-Mounts, dann eine geordnete Fallback-Kette von
  Kerneln, die in Exponential Legacy endet. `exponential:kernel:route:match <url>` zeigt, welcher Kernel eine beliebige
  Adresse bedient.
- **Eine Identität.** Die Plattform signiert für jeden Aufruf über Proxy eine kurzlebige, an die Anfrage gebundene
  Zusicherung des angemeldeten Lesers; der Begleiter (companion) jeder Bridge prüft sie. OAuth 2.0 mit PKCE und OpenID
  Connect gegen den eigenen Anbieter des Exponential-Kernels sind die Alternativen für Anwendungen mit eigener
  Anmeldung.
- **Ein Leeren.** Cache-Tags aus jedem Kernel werden gesammelt und mit einem Namensraum versehen; ein Leeren erreicht
  den Plattform-Cache, Varnish, Velocity und Cloudflare.
- **Fünf Plattformlinien.** DXP 2.5, 3.3, 4.6, 5.x und 6.x, ein Zweig pro Linie (`2.x` bis `6.x`).

## Status

Das Bundle, die sechs Bridges und die acht Profile sind öffentlich auf GitHub und Packagist als
Releases: **1.4.0.0** für DXP 6.x, **1.3.0.0** für 5.x, **1.2.0.0** für 4.6, **1.1.0.0** für 3.3 und **1.0.0.0**
für 2.5 (Bundle und Bridges), die Profile **1.0.0.0** für jede Linie; siehe [Installation](installation.md#die-releases). Alle 36 Anforderungen
des Plans (MKB-R01 bis MKB-R36) sind erfüllt, jede zugeordnet zu Code, Tests und einem festgehaltenen Nachweis in
`docs/drop-readiness.md` des Bundles.

## Welche Seite für welches Ziel

| Ihr Ziel | Lesen Sie | Zeit |
|---|---|---|
| Eine bestehende Website unter Exponential bringen, ihre Inhalte importieren, bei reinem Exponential ankommen | [Eine bestehende Website migrieren](bestehende-site-migrieren.md) | 30 Minuten |
| Eine neue Website mit MKB vom ersten Tag an | [Eine neue Website installieren](neue-site-installieren.md) | 20 Minuten |
| Das Bundle auf Ihrer Plattformlinie installieren und einen ersten Kernel hinzufügen | [Installation auf jeder Plattformlinie](installation.md) | 20 Minuten |
| Jeden `exponential:kernel:*`-Befehl mit Optionen und Exit-Codes kennen | [Konsolenbefehle](konsolenbefehle.md) | Referenz |
| WordPress 6 oder 7 neben der Plattform betreiben | [WordPress](wordpress.md) | 15 Minuten |
| Laravel 11, 12 oder 13 betreiben | [Laravel](laravel.md) | 15 Minuten |
| Drupal 10, 11 oder 12 betreiben | [Drupal](drupal.md) | 15 Minuten |
| Joomla 5 oder 6 betreiben | [Joomla](joomla.md) | 15 Minuten |
| Eine Symfony-6.4-, -7- oder -8-Anwendung betreiben | [Symfony-Anwendungen](symfony-anwendungen.md) | 15 Minuten |
| CodeIgniter 4 betreiben | [CodeIgniter](codeigniter.md) | 15 Minuten |
| Jede HTTP-Anwendung, Python (WSGI, ASGI), Ruby (Rack) oder Plone hinter die Plattform stellen | [Generisch, Python, Ruby und Plone](generisch-python-ruby-und-plone.md) | 15 Minuten |
| Eine ältere Exponential-Installation über eine neuere Plattform ausliefern | [Exponential als Ziel](exponential-als-ziel.md) | 15 Minuten |
| Leser in jedem Kernel auf einmal anmelden, Rollen zuordnen | [Identität](identitaet.md) | 20 Minuten |
| Mit einem Leeren jede Cache-Ebene erreichen | [Caching und Leeren](caching-und-leeren.md) | 15 Minuten |
| Vertrauenswürdige Header, Cookie-Trennung, Geheimnisse, Sicherheitsmeldungen | [Sicherheit](sicherheit.md) | 20 Minuten |
| Versionierte Upstream-Profile und Konformitätsprüfungen | [Profile und Konformität](profile-und-konformitaet.md) | 15 Minuten |
| Sehen, welcher Kernel auf welcher Linie im Prozess läuft | [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md) | Referenz |
| Etwas funktioniert nicht | [Fehlersuche](fehlersuche.md) | Referenz |

## Die Pakete

| Paket | Repository | Packagist |
|---|---|---|
| `se7enxweb/exponential-platform-multi-kernel-bundle` | [GitHub](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-multi-kernel-bundle) |
| `se7enxweb/exponential-platform-wordpress-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-wordpress-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-wordpress-bridge) |
| `se7enxweb/exponential-platform-laravel-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-laravel-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-laravel-bridge) |
| `se7enxweb/exponential-platform-drupal-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-drupal-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-drupal-bridge) |
| `se7enxweb/exponential-platform-joomla-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-joomla-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-joomla-bridge) |
| `se7enxweb/exponential-platform-symfony-app-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-symfony-app-bridge) |
| `se7enxweb/exponential-platform-codeigniter-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-codeigniter-bridge) |
| `se7enxweb/exponential-platform-multi-kernel-profile-<name>` (wordpress, laravel, drupal, joomla, symfony-app, codeigniter, exponential, generic) | [Profile und Konformität](profile-und-konformitaet.md#die-profilpakete) | [Packagist](https://packagist.org/packages/se7enxweb/?query=exponential-platform-multi-kernel-profile) |

Jede Bridge verlangt ihr Profil, daher installiert Composer das Profil mit der Bridge. Das Profil generic und das
Profil exponential haben keine Bridge: `exponential:kernel:add generic` und `exponential:kernel:add exponential`
verwenden sie direkt. Alle Pakete stehen unter der Lizenz GPL-2.0-or-later.

## Wie ein Kernel hinzugefügt wird

1. **Planen.** `exponential:kernel:add wordpress --path=/blog --dry-run` gibt den Plan aus: Pakete, Tabellen, Routen,
   den PHP-FPM-Pool und die zu setzenden Umgebungsvariablen. Nichts wird geändert.
2. **Modus.** Die Kompatibilitätsprüfung wählt aus der Linie, der PHP-Version und der Datenbank zwischen im Prozess und
   Proxy. Der Kollisionsscanner verschiebt einen Kernel, dessen globale Funktionen oder Klassen mit einem Kernel im
   Prozess kollidieren, in den Proxy-Modus.
3. **Anwenden.** Führen Sie den Befehl erneut ohne `--dry-run` aus. Schlägt ein Schritt fehl, wird jeder Schritt davor
   rückgängig gemacht, der neueste zuerst. `--apply-system` installiert zusätzlich den PHP-FPM-Pool des Kernels, testet
   die Konfiguration des Masters und lädt sie sanft neu.
4. **Ausliefern.** Die Routentabelle schickt `/blog` an WordPress, mit der signierten Identität, getrennten Cookies und
   der gebrandeten Fehlerseite der Plattform, falls der Kernel ausfällt.
5. **Gesund halten.** `exponential:kernel:doctor` prüft die Einrichtung, die Profile, das PHP des Pools und die
   ignorierten Sicherheitsmeldungen; `exponential:kernel:conformance <instance>` führt die Prüfungen des Profils über den
   echten Proxy-Pfad aus.

## Konfiguration in einer Datei

`config/packages/exponential_multi_kernel.yaml` (unter 2.5: `app/config/exponential_multi_kernel.yml`) ist die
maßgebliche Quelle; die Konsolenbefehle bearbeiten sie und schreiben für jede Änderung einen Plan. Geheimnisse sind nur
Verweise (`%env(...)%` oder der [Geheimnisspeicher](../../funktionen/6.0/geheimnisspeicher.md)), nie wörtliche Werte.

```yaml
exponential_multi_kernel:
    line: '6.x'
    instances:
        blog:
            kernel: wordpress
            version: '6'
            mode: proxy
            public_base_url: 'https://www.example.com/blog'
            transport:
                address: 'unix:///run/php-fpm/exp-mk-site-blog.sock'
                script_filename: '/var/www/site/wordpress/index.php'
            identity:
                keys: '%env(json:EXP_MKB_KEYS_BLOG)%'
    routes:
        blog:
            upstream: blog
            path: /blog
```

## Die gemeinsame Ebene (optional)

Fremde Anwendungen können Inhaltszusammenfassungen an die Plattform veröffentlichen. Die Plattform liefert sie dann mit
einem Menüvertrag (`menu.json`, `menu.html`) und einer gemeinsamen Suche unter `/_exp_mkb/` aus, gefiltert nach den
Rollen des Lesers. Zusammenfassungen kommen als signierte CloudEvents (`com.exponential.mkb.summary.upsert` und
`.delete`) oder werden mit `exponential:kernel:hub import` aus einem Atom- oder JSON-Feed importiert. Die Schemas werden
unter `/_exp_mkb/openapi.json` und `/_exp_mkb/schema.graphql` ausgeliefert.
Siehe [Konsolenbefehle](konsolenbefehle.md#die-gemeinsame-ebene-hub).

## Weiterlesen

- Die Produktseite: [Exponential Platform Multi-Kernel](https://se7enx.com/products/exponential-platform-multi-kernel)
- Der Community-Überblick in eZpedia: [Exponential Platform Multi-Kernel Bridge](https://ezpedia.se7enx.com/en/platform/exponential_platform_multi_kernel_bridge)
- Die Entscheidungen und die Anforderungszuordnung des Bundles: `docs/decisions.md` und `docs/drop-readiness.md` im
  [Repository des Bundles](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle)
