---
title: Profile und Konformität in der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Die versionierten Upstream-Profile der Multi-Kernel Bridge - was ein Profil beschreibt (Versionen und ihr Lebenszyklus, Transport, Identität, Cookies, Cache-Tags, Konformitätsprüfungen, das letzte wöchentliche Ergebnis), die acht Profilpakete, wie kernel:add und kernel:doctor dem Lebenszyklus folgen, die wöchentliche Upstream-Prüfung, das Schreiben eines Profils und exponential:kernel:conformance mit den eigenen Regeln der Bridge und den aufgezeichneten Läufen.
keywords: Profil, Profilpaket, Lebenszyklus, Konformität, Konformitätsprüfung, wöchentlicher Workflow, Korrelations-ID, Hop-by-Hop-Header, Cookie-Begrenzung, profile, profile package, exponential-mkb-profile, profile.yaml, profile.schema.json, schema 1, versions, lifecycle, supported, deprecated, removed, last_conformance, conformance, probes, missing_path, p95_ms, exponential:kernel:conformance, --profile-file, --samples, --report, bin/validate-profile, bin/check-upstream, weekly workflow, correlation id, hop-by-hop headers, cookie scope
type: guide
---
# Profile und Konformität

[MKB-Anleitung](README.md) · Zurück: [Sicherheit](sicherheit.md) · Weiter: [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)

Ein Profil beschreibt einen Upstream, nicht die Plattform: welche seiner Versionen unterstützt werden, wie er erreicht
wird, wie er Leser anmeldet und was eine funktionierende Installation von ihm antwortet. Das Bundle liest es, wenn eine
Instanz hinzugefügt wird, wenn der Doctor läuft und wenn die Konformität geprüft wird.

## Die Profilpakete

| Paket | Kernel | Hat eine Bridge |
|---|---|---|
| [`exponential-platform-multi-kernel-profile-wordpress`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-wordpress) | WordPress 6 und 7 | ja |
| [`exponential-platform-multi-kernel-profile-laravel`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-laravel) | Laravel 11 bis 13 | ja |
| [`exponential-platform-multi-kernel-profile-drupal`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-drupal) | Drupal 10 bis 12 | ja |
| [`exponential-platform-multi-kernel-profile-joomla`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-joomla) | Joomla 5 und 6 | ja |
| [`exponential-platform-multi-kernel-profile-symfony-app`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-symfony-app) | Symfony-Anwendungen 6.4 bis 8 | ja |
| [`exponential-platform-multi-kernel-profile-codeigniter`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-codeigniter) | CodeIgniter 4 | ja |
| [`exponential-platform-multi-kernel-profile-exponential`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-exponential) | Exponential- und Exponential-Platform-Ziele | nein |
| [`exponential-platform-multi-kernel-profile-generic`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-generic) | Jede HTTP-Anwendung; Referenzprofile für WSGI, ASGI, Rack und Plone | nein |

Alle liegen unter `se7enxweb/` auf Packagist, veröffentlicht als 1.0.0.0 (`~1.0.0.0`), mit einem einzigen Branch, `1.x`, für jede Plattformlinie.
Der Pakettyp ist `exponential-mkb-profile`; das Bundle findet installierte Profile über die `installed.json` von
Composer. Jede Bridge verlangt ihr Profil, daher müssen Sie selten eines von Hand verlangen.

## Was ein Profil aussagt

```yaml
schema: 1
name: wordpress
kernel: wordpress
description: WordPress 6.x and 7.x
upstream:
  package: johnpbloch/wordpress-core
versions:
  '7': supported
  '6': supported
  '5': removed
transport:
  type: fastcgi
  script: index.php
  php: '7.4'                 # die PHP-Untergrenze seines Pools
identity: assertion
cookies: path
cache_tag_header: auto
conformance:
  probes:
  - name: front page
    path: /
    expect: { status: [200], body_contains: '<html' }
  missing_path: /__mkb_conformance_missing__/
  p95_ms: 1000
last_conformance:
  result: pass               # vom wöchentlichen Lauf geschrieben
```

- **versions** und ihr Lebenszyklus: `supported`, `deprecated` oder `removed`. `kernel:add` weist eine Version zurück,
  die das installierte Profil als entfernt markiert oder nicht aufführt, und warnt vor einer veralteten;
  `kernel:doctor` tut dasselbe für bestehende Instanzen.
- **transport**: FastCGI-Front-Controller oder HTTP und die PHP-Untergrenze für den Pool.
- **conformance**: die Prüfungen, ein optionaler `missing_path`, der ein 404 bleiben muss, und ein p95-Budget in
  Millisekunden.
- **last_conformance**: das neueste wöchentliche Ergebnis, das `kernel:doctor` meldet.

Das Schema ist `profile.schema.json`, Schema 1; neue optionale Schlüssel ändern die Schemaversion nicht, sodass ein für
Schema 1 geschriebenes Profil weiterhin gültig bleibt.

## Wöchentliche Upstream-Prüfungen

Jedes Profil-Repository führt in seiner CI `bin/validate-profile` aus (das Profil gegen das Schema) und jeden Montag
einen wöchentlichen Workflow, der `bin/check-upstream` ausführt: Wenn eine neue Hauptversion des Upstreams noch nicht in
der Versionsmatrix steht, eröffnet er ein Issue (eines, nicht eines pro Woche). Der eigene Live-Konformitäts-Workflow
des Bundles führt die Prüfungen gegen echte Upstreams aus.

## exponential:kernel:conformance

```bash
bin/console exponential:kernel:conformance shop
bin/console exponential:kernel:conformance portal --samples=50 --report=var/multi-kernel/conformance-portal.json
bin/console exponential:kernel:conformance app --profile-file=path/to/profile.yaml
```

Der Befehl führt die Prüfungen des Profils über den eigenen Proxy-Pfad der Plattform aus, denselben Pfad, den Besucher
nehmen, und fügt jeder Prüfung die Regeln der Bridge hinzu:

- die Anfrage trägt eine Korrelations-ID;
- es kommen keine Hop-by-Hop-Header zurück;
- Cookies sind auf den öffentlichen Pfad der Instanz begrenzt;
- keine Weiterleitung zeigt auf eine interne Adresse;
- eine fehlende Seite bleibt ein 404;
- die p95-Latenz von `--samples` Anfragen (Standard 20) bleibt innerhalb des Budgets des Profils.

Profile können eine CSRF-Prüfung hinzufügen (Joomla tut es): das Token des Formulars angenommen, sein Fehlen
zurückgewiesen. Die öffentliche Basis-URL wird aus dem laufenden Kernel genommen, sodass `%env()%`-Werte in
`public_base_url` funktionieren.

## Aufgezeichnete Läufe

| Kernel | Upstream | Prüfungen |
|---|---|---|
| WordPress | WordPress 6.9 und 7 | bestanden |
| Joomla | Joomla 6.2.2, drei Front-Controller | 13 bestanden, CSRF-Prüfung bestanden |
| Drupal | Drupal 11.5 und 12 | bestanden |
| Laravel | Laravel 13, Pool mit `--apply-system` installiert | bestanden |
| Symfony-Anwendung | Symfony-8-Skeleton, über Proxy | 7 bestanden |
| CodeIgniter | CodeIgniter-4.7-Appstarter, über Proxy | 7 bestanden |
| Exponential | Exponential 6.0.15 und Plattform-Paare 6.x zu 2.5, 4.6 zu 6.x | bestanden |
| Plone, WSGI, ASGI, Rack | Plone 6.1, Testanwendungen | 14 von 14, je 12 |

Die Berichte sind JSON-Dateien in `docs/e2e/` des Bundles.

Siehe auch: [Konsolenbefehle](konsolenbefehle.md#exponentialkernelconformance) · [Generisch, Python, Ruby und Plone](generisch-python-ruby-und-plone.md)
