---
title: Zurück zu media wechseln
audience: website-creator, admin
category: website-creation
order: 44
summary: Jederzeit von react_media zum PHP-Media-Design zurückkehren - für den ganzen Siteaccess, für einen Seitentyp oder für eine Adresse - und was gemeinsam bleibt.
keywords: zurückwechseln, media, react_media, SiteDesign, React abschalten, React ausschalten, Rückkehr, enabledTypes, holdAliases, Dienst stoppen, vcc node disable
type: help
---
# Zurück zu media wechseln

Inhalte, Adressen und Einstellungen teilen sich beide Designs; der Weg zurück ist schnell und kostet nichts.

## Der ganze Siteaccess

1. Setzen Sie in `site.ini.append.php` des Siteaccess `SiteDesign=media` und entfernen Sie `media` aus
   `AdditionalSiteDesignList[]`.
2. Leeren Sie die Caches: `--clear-tag=ini`, dann template, template-override und design_base.
3. Senden Sie die Seiten des Siteaccess nicht mehr an den SSR-Dienst (die Node-Route in vcc oder Velocity abschalten
   oder die nginx-`location` entfernen), und stoppen Sie den Dienst, wenn nichts anderes ihn verwendet.

Auch ohne Schritt 3 liefert PHP jede Seite, die der Dienst ablehnt; mit `SiteDesign=media` sind die PHP-Seiten aber
ohnehin die Referenz.

## Nur einige Seiten

Sie müssen nicht alles umschalten:

- **Ein Seitentyp**: Entfernen Sie seine Klasse aus `enabledTypes` ([Seitentypen](seitentypen-ein-und-ausschalten.md)).
- **Eine Modulseite** (Suche, Warenkorb ...): Entfernen Sie sie aus `enabledModules` ([Modulseiten](modulseiten-ein-und-ausschalten.md)).
- **Eine Adresse**: Tragen Sie sie mit Grund in `holdAliases` ein ([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)).

Der Dienst liest `site.config.json` neu, sobald sich die Datei ändert; ein Neustart ist nicht nötig.

## Für einen Moment, für eine Anfrage

Der Anfrage-Header `X-Exp-SSR: off` liefert die PHP-Seite unter derselben Adresse, ohne etwas zu ändern.

## Verwandte Seiten

- [React zu einer bestehenden Media-Site hinzufügen](react-zu-einer-bestehenden-media-site-hinzufuegen.md)
- [React und media vergleichen](react-und-media-vergleichen.md)
