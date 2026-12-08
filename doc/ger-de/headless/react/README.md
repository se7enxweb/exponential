# Exponential React: Entwickler- und Betriebshandbuch

**Worum es geht.** Die Dokumentation für Entwickler und Betreiber von Exponential React: das Design `react_media`
(Erweiterung `sevenx_themes_react`), das Design `media` aus `sevenx_themes_media`, auf dem Server von React
gerendert und im Browser hydriert, wobei das PHP-Design `media` jede Seite beantwortet, die React nicht zeichnet.
Sie behandelt die Architektur des SSR-Dienstes, die Inhalts-API, die er liest, das Portieren eines Seitentyps mit
dem Paritäts-Gate, Bauen, Ausliefern und Aktualisieren, den Betrieb und eine Referenz zu jeder Einstellung, jedem
Header, Endpunkt, Befehl und jeder Operation.

**Wann Sie sie lesen.** Wenn Sie eine Site betreiben, deren Siteaccess `react_media` nutzt, einen weiteren
Seitentyp portieren, ein eigenes React-Design auf derselben API bauen oder den SSR-Dienst auf einem oder mehreren
Webknoten betreiben.

Redakteure und Administratoren finden die Hilfe zu ihrer Arbeit im Hilfecenter; die Erweiterung selbst bringt ihre
Anleitungen für React-Designer in `extension/sevenx_themes_react/doc/` mit. Die Kernel-Seite der API beschreibt
[Headless Exponential](../README.md), besonders [Ansicht auflösen](../ansicht-aufloesen.md), [Suche](../suche.md)
und [Layouts](../layouts.md).

## Start und Architektur

Was Exponential React ist, wie eine Anfrage vom Webserver durch den SSR-Dienst bis zum PHP-Rückfall läuft und wie die Caches die Seiten schnell halten.

| # | Seite |
|---|---|
| 1 | [Exponential React für Entwickler und Betrieb: Überblick](ueberblick.md) |
| 2 | [Glossar](glossar.md) |
| 3 | [Versionen und Voraussetzungen](versionen-und-voraussetzungen.md) |
| 4 | [Die Bestandteile: Design, SSR-Dienst, Befehle, Site-Paket](architektur-bestandteile.md) |
| 5 | [Anfrageablauf: Frontend, SSR-Dienst, PHP-Rückfall](anfrageablauf.md) |
| 6 | [Ablehnen und Rückfall auf PHP](ablehnen-und-rueckfall.md) |
| 7 | [Serverseitiges Rendern und Hydration](rendern-und-hydration.md) |
| 8 | [Der Seitencache des SSR-Dienstes](seitencache.md) |
| 9 | [Die Renderzeit-Grenze: wie lange ein Besucher höchstens wartet](renderzeit-grenzen.md) |
| 10 | [Das Aufwärmen](aufwaermen.md) |
| 11 | [Der API-Antwortcache (im Prozess oder in Valkey)](api-antwortcache.md) |
| 12 | [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md) |
| 13 | [Den Kopfbereich von media lesen (Stylesheets und Kopfskripte)](media-kopfbereich.md) |
| 14 | [Die Designkette: react_media, media und der Rückfall](designkette.md) |
| 15 | [Mehrere Webknoten und Lastverteiler](mehrere-webknoten.md) |

## Die genutzte Inhalts-API

Jede Abfrage und Operation, die der SSR-Dienst an den Kernel sendet: die Seitenabfrage, view.resolve, search.page, accountForms, die Layouts, die REST-Gegenstücke und die Einstellungen, die sie einschalten.

| # | Seite |
|---|---|
| 16 | [Die Inhalts-API, die der SSR-Dienst nutzt](api-ueberblick.md) |
| 17 | [Die Seitenabfrage: loadPage() Schritt für Schritt](graphql-seitenabfrage.md) |
| 18 | [view.resolve (viewResolve) im SSR-Dienst](ansicht-aufloesen-in-react.md) |
| 19 | [Kernel-Fehler und die Fehlerseiten von media (kernelError)](kernelfehler-und-fehlerseiten.md) |
| 20 | [search.page (searchPage): die Suchseite der Site aus der API](suchseite-operation.md) |
| 21 | [accountForms: die Benutzerseiten vom Sitzungsendpunkt](kontoformulare.md) |
| 22 | [Exponential Layouts über die API: Zonen, Blöcke, Summen](layouts-api.md) |
| 23 | [Dieselben Operationen über REST (/api/content/v1)](rest-inhalts-api.md) |
| 24 | [GraphQL und die Funktionsbereiche einschalten (rest.ini EnabledSetList)](funktionsbereiche-einschalten.md) |
| 25 | [Der Sitzungsendpunkt <prefix>/graphql/query](graphql-sitzungsendpunkt.md) |
| 26 | [Mehr laden: seitenweise Layout-Sammlungen](mehr-laden-endpunkt.md) |
| 27 | [Content.formFields: Formulare, die an den Kernel senden](formularfelder-api.md) |
| 28 | [Rich Text, Links und Inhaltsverzeichnis-Anker](rich-text-und-links.md) |
| 29 | [Der Dokumentkopf: Titel, Canonical, Open Graph, JSON-LD](kopf-und-seo.md) |

## Portieren und das Paritäts-Gate

Einen Seitentyp Schritt für Schritt vom PHP-Design media nach React bringen und nachweisen, dass es dieselbe Seite ist.

| # | Seite |
|---|---|
| 30 | [Einen Seitentyp portieren: die Methode](portieren-ueberblick.md) |
| 31 | [Einen Seitentyp portieren, Schritt für Schritt](portieren-schritt-fuer-schritt.md) |
| 32 | [Von den Templates von media zu React-Komponenten](template-zu-komponente.md) |
| 33 | [Vollansichten: FULL_VIEWS, LAYOUT_PAGES, REDIRECT_TO_ROOT](vollansichten.md) |
| 34 | [Listenansichten und ITEM_SELECTION](listenansichten.md) |
| 35 | [Einen Block von Exponential Layouts portieren](block-portieren.md) |
| 36 | [Block-Referenz: was React darstellt und wie](block-referenz.md) |
| 37 | [Modulseiten und Knotenansichten (enabledModules)](modulseiten.md) |
| 38 | [Seiten für eine Sitzung: Anmeldung, Profil, Registrierung, Warenkorb, Merkliste](sitzungsseiten.md) |
| 39 | [Formulare senden an den Kernel](formulare-an-den-kernel.md) |
| 40 | [Kontaktformulare (ng_contact_form)](kontaktformulare.md) |
| 41 | [Die Suchseite in React](suchseite.md) |
| 42 | [Interaktive Teile nach der Hydration](interaktive-teile.md) |
| 43 | [Inline-Bearbeitung für angemeldete Redakteure](inline-bearbeitung.md) |
| 44 | [Das Paritäts-Gate: wie ein Seitentyp abgenommen wird](paritaets-gate.md) |
| 45 | [Parität: der normalisierte DOM-Vergleich](paritaet-dom-vergleich.md) |
| 46 | [Parität: der Kopfvergleich](paritaet-kopfvergleich.md) |
| 47 | [Parität: Bildschirmfotos hell und dunkel bei 375, 768 und 1440](paritaet-bildschirmfotos.md) |
| 48 | [Parität: Seiten ohne JavaScript](paritaet-ohne-javascript.md) |
| 49 | [Parität: Hydration- und Konsolenprüfung](paritaet-hydration-pruefung.md) |
| 50 | [Parität in der CI: sieben Datenbanken](paritaet-ci-workflow.md) |
| 51 | [Paritätsergebnisse festhalten: Fehlerklassen und Urteile](paritaet-fehlerklassen.md) |

## Bauen und Ausliefern

Der Build, die Site-Einstellungen, die Schalter, das vorgebaute Paket, Upgrades mit xne, exp:velocity deploy und die drei Wege, den Dienst zu betreiben.

| # | Seite |
|---|---|
| 52 | [Den SSR-Dienst bauen (ssr/dist)](ssr-dienst-bauen.md) |
| 53 | [site.config.json und exp:react:config](site-konfiguration.md) |
| 54 | [Die Schalter: enabledTypes, enabledModules, holdAliases](schalter.md) |
| 55 | [Das vorgebaute Paket und seine festgelegte SHA-256](vorgebautes-paket.md) |
| 56 | [Der Upgrade-Schritt expReactUpgradeStepSsrBundle (ExtensionStepList)](upgrade-schritt-ssr-paket.md) |
| 57 | [Eine Installation mit React über xne aktualisieren](xne-upgrade.md) |
| 58 | [exp:velocity deploy und der Neustart der Dienste](velocity-deploy.md) |
| 59 | [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md) |
| 60 | [Den SSR-Dienst hinter Velocity betreiben (node-Modul)](betrieb-mit-velocity.md) |
| 61 | [Den SSR-Dienst mit systemd und nginx betreiben](betrieb-mit-systemd-und-nginx.md) |
| 62 | [Das Site-Paket sevenx_multisite_react](site-paket.md) |
| 63 | [Einen Siteaccess zwischen media und react_media umschalten](siteaccess-umschalten.md) |
| 64 | [Zurücknehmen: pro Seitentyp, pro Siteaccess, pro Release](zuruecknehmen.md) |
| 65 | [Checkliste für die Auslieferung](auslieferungs-checkliste.md) |

## Betrieb, Tests, Fehlersuche und Referenz

Überwachung, Protokolle, Leistung, Sicherheit, der Request Shield, Tests, Symptome und Lösungen sowie eine Referenzseite für jede Einstellung, jeden Header, Endpunkt, Befehl und jede Operation.

| # | Seite |
|---|---|
| 66 | [Zustand und Überwachung](zustand-und-ueberwachung.md) |
| 67 | [Das Dienstprotokoll](protokolle.md) |
| 68 | [Leistung optimieren](leistung-optimieren.md) |
| 69 | [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md) |
| 70 | [Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md) |
| 71 | [Sicherheitsmodell](sicherheitsmodell.md) |
| 72 | [Der Service Worker, Browser- und CDN-Caches](service-worker-und-browser-caches.md) |
| 73 | [Testen: Unit, PHP und Parität](testen.md) |
| 74 | [Fehlersuche: Symptome und Lösungen](fehlersuche.md) |
| 75 | [Warum antwortete PHP? Den Ablehnungsgrund finden](warum-php-antwortete.md) |
| 76 | [Veraltete Seiten](veraltete-seiten.md) |
| 77 | [Hydrationsabweichungen](hydration-abweichungen.md) |
| 78 | [FAQ für Entwicklung und Betrieb](faq.md) |
| 79 | [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md) |
| 80 | [Referenz: Schlüssel von site.config.json](referenz-site-config.md) |
| 81 | [Referenz: HTTP-Header](referenz-http-header.md) |
| 82 | [Referenz: Ablehnungsgründe (X-Exp-SSR-Reason)](referenz-ablehnungsgruende.md) |
| 83 | [Referenz: Dienst-Endpunkte](referenz-dienst-endpunkte.md) |
| 84 | [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md) |
| 85 | [Referenz: INI-Einstellungen](referenz-ini-einstellungen.md) |
| 86 | [Referenz: API-Operationen und GraphQL-Felder](referenz-api-operationen.md) |
| 87 | [Referenz: Quelldateien des SSR-Dienstes](referenz-quelldateien.md) |
| 88 | [Referenz: Protokollereignisse](referenz-protokollereignisse.md) |
