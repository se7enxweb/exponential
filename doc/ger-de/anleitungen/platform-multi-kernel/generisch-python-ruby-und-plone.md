---
title: Beliebige HTTP-Anwendungen, Python, Ruby und Plone hinter der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Beliebige PHP-Anwendungen, Python-WSGI- oder -ASGI-Anwendungen, Ruby-Rack-Anwendungen oder Plone-Sites hinter Exponential Platform über den Proxy-Pfad der Multi-Kernel Bridge - immer über Proxy, erreicht über FastCGI oder HTTP, nur über offene Standards angebunden (HTTP, RFC 7239, OAuth 2.0 und OpenID Connect, Cookies, Cache-Tags); das generische Profil und seine Referenzprofile für WSGI, ASGI, Rack und Plone, Identität ohne Begleiter und Konformität.
keywords: generisch, beliebige HTTP-Anwendung, nur Proxy, HTTP-Transport, Begleiter, Konformität, generic, any HTTP application, Python, WSGI, PEP 3333, ASGI, Ruby, Rack, Plone, Zope, proxy only, HTTP transport, mTLS, exponential-platform-multi-kernel-profile-generic, standards/wsgi.yaml, standards/asgi.yaml, standards/rack.yaml, standards/plone.yaml, OpenID Connect, OAuth, JWS, HS256, X-Exp-Kernel-Identity, conformance
type: guide
---
# Generisch, Python, Ruby und Plone

[MKB-Anleitung](README.md) · Zurück: [CodeIgniter](codeigniter.md) · Weiter: [Exponential als Ziel](exponential-als-ziel.md)

**Profil:** `se7enxweb/exponential-platform-multi-kernel-profile-generic` ([GitHub](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-generic),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-multi-kernel-profile-generic)). Es gibt kein
Bridge-Paket: `exponential:kernel:add generic` (sowie `plone`, `wsgi`, `asgi`, `rack`) verwendet das Profil direkt.

## Was es abdeckt

| Kernel-Name | Upstream | Referenzprofil |
|---|---|---|
| `generic` | Jede HTTP-Anwendung oder jede PHP-Anwendung hinter einem eigenen PHP-FPM-Pool | `profile.yaml` |
| `wsgi` | Eine Python-WSGI-Anwendung (PEP 3333) | `standards/wsgi.yaml` |
| `asgi` | Eine Python-ASGI-Anwendung (ASGI 3.0) | `standards/asgi.yaml` |
| `rack` | Eine Ruby-Rack-Anwendung (Rack 3) | `standards/rack.yaml` |
| `plone` | Eine Plone-6-Site (WSGI, Zope), Classic UI | `standards/plone.yaml` |

Alle laufen **auf jeder Plattformlinie über Proxy**: Sie laufen immer in einem eigenen Prozess. Nichts
Sprachspezifisches läuft in der Plattform; die Anwendung wird nur über Standards angebunden: HTTP, die
Forwarded-Header nach RFC 7239, OAuth 2.0 und OpenID Connect, pfadgebundene Cookies und Cache-Tags.

## Eine Anwendung hinzufügen

```bash
# eine beliebige HTTP-Anwendung auf einem Loopback-Port, eingehängt unter /app
bin/console exponential:kernel:add generic --name=app --upstream-url=http://127.0.0.1:8000 --path=/app --dry-run

# eine PHP-Anwendung in einem eigenen PHP-FPM-Pool
bin/console exponential:kernel:add generic --name=legacyapp --upstream-url=unix:///run/php-fpm/legacyapp.sock \
    --script-filename=/var/www/legacyapp/public/index.php --path=/old --dry-run

# eine Plone-Site auf einem eigenen Host, Anmeldung mit OpenID Connect
bin/console exponential:kernel:add plone --name=plone --upstream-url=http://127.0.0.1:8080 \
    --host=plone.example.com --identity=oidc --oauth-issuer=https://www.example.com --dry-run
```

Der HTTP-Transport hält Verbindungen offen, verarbeitet Chunked-Bodies, hat Verbindungs- und Lese-Timeouts
(`transport.connect_timeout_ms`, Standard 1000; `transport.read_timeout_ms`, Standard 15000) und nimmt mTLS-Optionen an
(`transport.tls`: `cafile`, `local_cert`, `local_pk`, `peer_name`, als Dateipfade, nie als Schlüsselmaterial). Ein
Circuit Breaker je Ziel (`transport.breaker`, Standard `5/30/60`) ruft einen Upstream, der immer wieder fehlschlägt,
nicht mehr auf; der Besucher erhält die gestaltete Fehlerseite der Plattform mit einer Korrelations-ID.

## Identität ohne Begleiter

In einer Python- oder Ruby-Anwendung ist kein Begleiter (Companion) zu installieren. Zwei Standardwege melden Leser an:

- **OpenID Connect oder OAuth 2.0 mit PKCE** gegen den eigenen Anbieter des Exponential-Kernels (`--identity=oidc`
  oder `--identity=oauth`). `kernel:add` registriert die Instanz als öffentlichen Client. Jede OIDC-Client-Bibliothek
  funktioniert; der Nachweis der Bridge verwendete Pythons authlib sowie Rubys Gems oauth2 und jwt (ID-Tokens gegen das
  JWKS geprüft, userinfo, Refresh, Widerruf, End Session). Siehe [Identität](identitaet.md#openid-connect-und-oauth-20).
- **Die signierte Zusicherung** (`--identity=assertion`): ein kompaktes JWS (HS256) in einem Request-Header, höchstens
  30 Sekunden gültig und an die Anfrage gebunden. Jede JWT-Bibliothek kann es mit dem Schlüssel der Instanz prüfen.

## Konformität

```bash
bin/console exponential:kernel:conformance app
bin/console exponential:kernel:conformance plone --profile-file=vendor/se7enxweb/exponential-platform-multi-kernel-profile-generic/standards/plone.yaml
```

Die Referenzprofile prüfen zusätzlich zu den Regeln der Bridge die Startseite, eine Weiterleitung und eine fehlende
Seite (Korrelations-ID, keine Hop-by-Hop-Header, Cookies auf den öffentlichen Pfad begrenzt, keine internen
Weiterleitungen, eine fehlende Seite bleibt ein 404, ein p95-Budget). Aufgezeichnete Läufe: Die Testanwendungen für
WSGI, ASGI und Rack bestanden je 12 Prüfungen, und eine echte Plone-6.1-Site bestand 14 von 14, wobei die anonyme
Weiterleitung auf den Login von Plone auf den öffentlichen Host umgeschrieben wurde.

## Migration von einer generischen, Python-, Ruby- oder Plone-Website

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add generic --name=<name> --upstream-url=<ihre Adresse> --dry-run` (`plone` für Plone): die Website läuft weiter wie bisher.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle `rest_api` oder `json`, `sitemap` mit `webpage`.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit einer generischen, Python-, Ruby- oder Plone-Website neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Siehe auch: [Profile und Konformität](profile-und-konformitaet.md) · [Sicherheit](sicherheit.md)
