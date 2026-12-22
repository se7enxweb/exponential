---
title: Exponential als Ziel der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Exponential-Installationen hinter einer Exponential Platform mit der Multi-Kernel Bridge - Exponential-6-Sites (Legacy) und andere Plattformlinien (DXP, Nexus, Legacy von 2.5 bis 6.x) als Ziele über Proxy einer neueren Plattform, der Legacy-Fallback, der im Prozess läuft, Sitzungs-Cookies mit Präfix, die Plattform-Identität in ein Ziel mit accept_identity, Cache-Tags mit Namensraum und ein einziges Leeren sowie die Konformitätsprüfungen des Profils exponential.
keywords: Exponential als Ziel, Legacy-Fallback, Legacy-Bridge, über Proxy, Upgrade-Pfad, nebeneinander, Leeren, Exponential as target, legacy fallback, legacy bridge, Exponential 6, DXP 2.5, DXP 3.3, DXP 4.6, DXP 5.x, DXP 6.x, Nexus, proxy, prefix_cookies, eZSESSID, accept_identity, firewall_context, platform.yaml, exponential-platform-multi-kernel-profile-exponential, upgrade path, side by side
type: guide
---
# Exponential als Ziel

[MKB-Anleitung](README.md) · Zurück: [Generisch, Python, Ruby und Plone](generisch-python-ruby-und-plone.md) · Weiter: [Identität](identitaet.md)

Exponential ist die Plattform, und es kann auch das sein, was die Plattform ausliefert: Eine Exponential-6-Site oder
eine Exponential-Platform-Installation einer anderen Linie kann hinter einer neueren Plattform stehen. So kann ein Team
eine Site Abschnitt für Abschnitt auf eine neuere Linie umziehen oder eine ältere Installation unter der Adresse, der
Anmeldung und dem Cache der neuen Site weiterlaufen lassen.

**Profil:** `se7enxweb/exponential-platform-multi-kernel-profile-exponential` ([GitHub](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-exponential),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-multi-kernel-profile-exponential)). Kein
Bridge-Paket: `exponential:kernel:add exponential` verwendet das Profil direkt.

## Zwei verschiedene Dinge

| | Legacy-Fallback | Exponential als Ziel |
|---|---|---|
| Was | Der Exponential-6-Kernel dieser Installation, über die Legacy-Bridge | Eine andere Exponential- oder Exponential-Platform-Installation |
| Modus | Im Prozess auf jeder Linie | Über Proxy auf jeder Linie, über HTTP oder FastCGI |
| Instanz | `legacy`, standardmäßig eingeschaltet, wenn die Legacy-Bridge installiert ist (`fallback.legacy`) | Beliebiger Name, hinzugefügt mit `kernel:add exponential` |
| Routing | Der letzte Eintrag der Fallback-Kette | Pfad- oder Host-Einhängepunkte oder ein Platz in der Fallback-Kette |

Der Legacy-Fallback erscheint in `exponential:kernel:route:list` als Fallback-Zeile. Wie der Exponential-6-Kernel in
der Plattform läuft, beschreibt die [Legacy-Bridge](../../funktionen/6.0/legacy-bridge.md).

## Ein Ziel hinzufügen

```bash
bin/console exponential:kernel:add exponential --name=archive --mode=proxy \
    --upstream-url=http://127.0.0.1:8081 --host=archive.example.com --dry-run
```

Setzen Sie `prefix_cookies: true` auf der Instanz. Das Sitzungs-Cookie von Exponential hat auf beiden Seiten denselben
Namen (`eZSESSID`), und der Proxy sendet die eigenen Cookies der Plattform nie an den Upstream; ohne Präfix könnte daher
niemand am Ziel angemeldet bleiben. Mit Präfix hält der Besucher `<instance>_eZSESSID`, und das Ziel erhält sein Cookie
ohne Präfix und allein.

```yaml
exponential_multi_kernel:
    instances:
        archive:
            kernel: exponential
            mode: proxy
            prefix_cookies: true
            public_base_url: 'https://archive.example.com'
            transport: { type: http, address: 'http://127.0.0.1:8081' }
```

Ein Ziel hinter der Plattform läuft ohne eigenen internen HTTP-Cache; der Cache und das Leeren der Plattform decken es ab.

## Anmeldung über die Plattform

- **Ein Exponential-6-Ziel** hat eine eigene Anmeldung: den OAuth-Server des Ziels oder sein Anmeldeformular. Die
  Weiterleitungen, die das Ziel sendet, werden auf den öffentlichen Host umgeschrieben.
- **Ein Plattform-Ziel** kann die Identität der Plattform übernehmen: Der Host sichert den angemeldeten Leser zu, das
  Ziel prüft die Zusicherung und meldet diesen Benutzer für die eine Anfrage an (`accept_identity`) und stellt danach
  seine Sitzung wieder her.

```yaml
# auf der Ziel-Plattform
exponential_multi_kernel:
    accept_identity:
        audience: archive                         # der Instanzname, den der Host dieser Plattform gab
        keys: '%env(json:EXP_MKB_ACCEPT_KEYS)%'   # dieselben Schlüssel wie identity.keys des Hosts
```

`firewall_context` (Standard `ibexa`, der Sitzungsschlüssel `_security_<context>`) sagt beiden Seiten, wo der
angemeldete Leser in der Sitzung liegt.

## Cache-Tags und Leeren

Die Cache-Tags des Ziels (`X-Cache-Tags` oder xkey) kommen beim Host mit Namensraum als `<instance>.<tag>` an, und ein
einziges Leeren erreicht jede Ebene:

```bash
bin/console exponential:kernel:cache:purge archive --tag=l2 --tag=c1
```

## Konformität

`profile.yaml` beschreibt Exponential-Ziele (Legacy): die Startseite, das Anmeldeformular, die OAuth-Metadaten, eine
fehlende Seite. `platform.yaml` beschreibt Plattform-Ziele (DXP und Nexus):

```bash
bin/console exponential:kernel:conformance archive
bin/console exponential:kernel:conformance archive \
    --profile-file=vendor/se7enxweb/exponential-platform-multi-kernel-profile-exponential/platform.yaml
```

Aufgezeichnete Paare: ein DXP-6.x-Host vor einem reinen Legacy-Exponential 6.0.15 (Konformität bestanden, Anmeldung
über die Plattform, Cookies mit Präfix, ein angehaltenes Ziel antwortete mit der gestalteten 502-Seite, während andere
Routen weiter auslieferten), 6.x vor 2.5, 4.6 vor 6.x und 5.x vor 3.3, mit der Plattform-Identität in ein 2.5-Ziel und
einem vollständigen Durchlauf des Leerens.

## Migration von einer älteren Exponential-Website

Der ganze Ablauf mit Prüfungen und Rückweg in jeder Stufe: [Eine bestehende Website migrieren](bestehende-site-migrieren.md).

1. [Stufe A1](bestehende-site-migrieren.md#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben), unverändert hinter der Plattform: `exponential:kernel:add exponential --name=<name> --mode=proxy --upstream-url=<ihre Adresse> --dry-run`, mit `prefix_cookies: true`.
2. [Stufe A2](bestehende-site-migrieren.md#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren), Inhalte mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess: Quelle `exponential_site` (REST, Remote-IDs bleiben) oder `ezpkg` (Exponential-Paket).
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, dann der Lauf; `undo <lauf>` nimmt eine Stufe zurück.
3. [Stufe A3](bestehende-site-migrieren.md#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht), reines Exponential: `exponential:kernel:remove <name> --dry-run`, dann `--yes` oder `--purge`.

## Neuinstallation

Ein neues Projekt mit einer älteren Exponential-Website neben der Plattform vom ersten Tag an: [Eine neue Website installieren](neue-site-installieren.md).

Siehe auch: [Identität](identitaet.md) · [Caching und Leeren](caching-und-leeren.md) · [Sicherheit](sicherheit.md#cookie-trennung)
