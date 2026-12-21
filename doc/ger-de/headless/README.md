# Headless Exponential: Beginnen Sie hier

**Was das ist.** Die Dokumentation all dessen, was ein Programm braucht, um eine Exponential-Installation als
Headless-Content-Repository zu verwenden: die GraphQL-API unter `/api/graphql`, die Content-REST-API unter
`/api/content/v1` mit ihrem OpenAPI-Dokument, die Funktionsbereiche des API-Vertrags (Suche, Medien, Formulare, Handel,
Webhooks ...), ihre Schlüssel und Token, ihre Cache-Tags, ihr Ereignisjournal mit Webhooks und Subscriptions sowie die
Regeln für CORS, Ratenlimits und den Request Shield, die vor ihr stehen. Das
[@exponentialcms TypeScript SDK](typescript-sdk.md) (auf npm als `@exponentialcms/*` verfügbar) baut genau auf diesen
Funktionen auf, daher sind diese Seiten auch die Referenz hinter jedem SDK-Paket.

**Wann Sie es verwenden.** Lesen Sie diesen Abschnitt, wenn Sie ein Frontend, eine App, eine statische Website, einen
Suchindex oder eine Integration auf Basis von Exponential-Inhalten bauen; wenn Sie eine Installation betreiben, die
solche Clients bedient; oder wenn Sie den Kernel-Code pflegen, der ihnen antwortet.

**Eine erste Anfrage** (anonym, nur lesend; ersetzen Sie den Host durch Ihre eigene Website):

```bash
curl -s https://www.example.com/api/graphql \
  -H 'Content-Type: application/json' \
  -d '{"query":"{ siteaccess { name languages rootNodeId schemaHash } }"}'
```

```json
{"data":{"siteaccess":{"name":"site","languages":["eng-US"],"rootNodeId":89,"schemaHash":"19deb36636de"}},
 "extensions":{"requestId":"78f2afed30f21b72","schemaHash":"19deb36636de"}}
```

Wenn Sie `{"errors":[{"message":"The GraphQL API is switched off in this siteaccess." ... "code":"DISABLED"}]}` mit
HTTP 404 erhalten, schalten Sie die API zuerst ein: [Betrieb, „Die API einschalten“](betrieb.md#die-api-einschalten).

## Die Seiten

| # | Seite | Was sie beantwortet |
|---|---|---|
| 1 | [Headless-Überblick](ueberblick.md) | die Architektur, wie die Daten fließen und welcher Ansatz (einfaches fetch, das SDK, gespeicherte Abfragen, Webhooks, Subscriptions) zu welchem Projekt passt |
| 2 | [GraphQL-API-Referenz](graphql-referenz.md) | jede Query, Mutation, Subscription, jeder Typ, jedes Argument und jeder Fehler, mit Beispielen für curl, fetch und das SDK |
| 0 | [Exponential headless mit Astro und React in 10 Minuten](astro-react-in-10-minuten.md) | der schnellste Einstieg: Headless einschalten, Typen aus der Website erzeugen, eine typisierte React-App und eine Astro-Website |
| 2a | [Der Headless-Vertrag](headless-vertrag.md) | die Übersicht des Vertrags: ein Klassenkatalog in zwei Formaten, Versionen und Hashes, Klassenänderungen als Vertragsänderungen (Veraltung, Prüfung, CI), Rechte, generierte Clients, kein Node.js auf dem Server |
| 2b | [Die Inhalts-REST-API und der Vertrag](rest-und-openapi.md) | `/api/content/v1`, das OpenAPI-3.1-Dokument und das GraphQL-SDL, aus den Klassen erzeugt, Hashes, Veraltung, die Vertragsprüfung, erzeugte Clients |
| 2c | [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md) | die Operationen, die Kernel und Erweiterungen neben den Klassen anbieten (Suche, Medien, Redaktion ...): einen Bereich einschalten, was eine Anfrage sieht, Aufruf, Fehler, einen Bereich schreiben, die Abbildung auf OpenAPI und GraphQL, Veraltung |
| 2d | [Die Dienste-Brücke](dienste-bruecke.md) | die ezjscore-Serverfunktionen (1.160 expservices-Dienste und mehr), die eine Website freigibt, als typisierte Operationen: die Inventur (nützlich, nur UI, unsicher, tot), die Freigabeliste, Berechtigungen, Änderungen, typisierte Antworten, andere Funktionen deklarieren |
| 2e | [Zustand und Status](zustand-und-status.md) | der Bereich health: Live- und Ready-Proben für Monitore, der Status von Versionen, Vertrags-Hashes, Erweiterungen, Queue und Webhooks für Dashboards |
| 2f | [Der Werkzeugkatalog von tron](tron-werkzeuge.md) | der Bereich tron: die MCP-Werkzeuge von tron, die ein Anfragender ausführen darf, mit JSON Schemas für Ein- und Ausgabe, einem Hash pro Werkzeug und für den Katalog, der Export, aus dem das AI-Tools-SDK generiert wird |
| 2g | [Suche](suche.md) | der Bereich search: Treffer mit hervorgehobenen Namen und Textausschnitten, Filter, Sortierungen, Facetten (auch mit der Suchmaschine des Kernels), Vorschläge beim Tippen, die häufigsten Suchbegriffe, Rechtschreibung, ähnliche Inhalte, gespeicherte Suchen mit Benachrichtigung |
| 2h | [Medien](medien.md) | der Bereich media: der Aliaskatalog, ein Bildfeld mit seinen Varianten, srcset, Fokuspunkt und Zuschnitt, Datei-Metadaten (EXIF ohne Standort, PDF-Seiten) |
| 2i | [Sprachen (i18n)](sprachen-i18n.md) | der Bereich i18n: die Fallback-Reihenfolge eines Siteaccess, die Übersetzungen eines Inhalts (veraltet, fehlend), die Übersetzungsabdeckung eines Teilbaums |
| 2j | [SEO und Routing](seo-und-routing.md) | der Bereich seo: jede Adresse wie die Site auflösen (Weiterleitungen, Aliase, Wildcards, nicht gefunden), hreflang-Alternativen, Sitemap-Einträge, die Weiterleitungen alter Adressen |
| 2j | [Ansicht auflösen](ansicht-aufloesen.md) | der Bereich view: was das Design für eine Adresse darstellt: der Knoten, der Ansichtsmodus, das Template-Override, das content/view wählt (aus der override.ini des Siteaccess), die View-Parameter |
| 2k | [Die Webhooks-API](webhooks-api.md) | der Bereich webhooks: Endpunkte mit Zustand, das Zustellprotokoll, ein signierter Test-Ping, alle Ereignisarten; Endpunkte anlegen, ändern und löschen, das Signaturgeheimnis erneuern (einmal gezeigt); nie ein gespeichertes Geheimnis oder Token in einer Antwort |
| 2l | [Konten (Selbstbedienung)](konten.md) | der Bereich account: wer bin ich, Profil und Bild, E-Mail-Adresse, Passwort, Sitzungen, Einstellungen, die eine Site öffnet, die eigenen API-Schlüssel, Datenexport und Löschanträge (ein API-Schlüssel legt nie einen an; kein 2FA über die API) |
| 2m | [Mehrere Sites](mehrere-sites.md) | der Bereich sites: die sichtbaren Siteaccesses mit Sprachen, Wurzelknoten, Design und Adresse, geprüfte Einstellungen (nie ein Geheimnis) |
| 2n | [Analyse und Audit](analyse-und-audit.md) | die Bereiche analytics und audit: Aufrufzahlen, beliebte Inhalte, Veröffentlichungen pro Tag; das Audit-Log mit den Filtern der Konsole, Kettenzustände |
| 2o | [Massenoperationen und Content-Jobs](massenoperationen-und-jobs.md) | der Bereich bulk: Content-Jobs des Kernels planen (Probelauf), starten, verfolgen und abbrechen (Teilbaum löschen, kopieren, verschieben, verbergen, Sektion, Zustand, Orte, Inhaltsexport und -import); der Bereich migration: der Zustand und die Läufe der Migrationen |
| 2p | [Der Ereignis-Feed](ereignis-feed.md) | der Bereich events: das Ereignisjournal als seitenweiser Feed nach einem Cursor, wie der Anfragende es lesen darf (das Abfrage-Gegenstück zu Subscriptions und Webhooks) |
| 2q | [Formulare](formulare.md) | der Bereich forms: Felder und JSON-Schema eines Formulars der Informationssammlung, Absenden wie die Formularansicht (Regeln, Prüfung, Mail), die Einsendungen für Redakteure |
| 2r | [Handel](handel.md) | der Bereich commerce: Produkte mit Preisen (MwSt., Rabatte, andere Währung) und Optionen, die eigenen Bestellungen, Warenkorb (Token oder Benutzer), Checkout über die Operationen und Gateways des Shops, Wunschliste |
| 2s | [Zugriff: was darf ich?](zugriff.md) | der Bereich access: je Knoten, was der Anfragende darf (bearbeiten, entfernen, verschieben, welche Klassen anlegen, welche Sprachen übersetzen), und Modulfunktionen als yes, limited oder no |
| 2t | [Navigation](navigation.md) | der Bereich navigation: Menüs (Klassen aus menu.ini, Tiefe) und Brotkrumen ab der Wurzel der Site, wie der Anfragende sie lesen darf |
| 2u | [Beziehungen, Zustände, Sektionen und Papierkorb](objekte.md) | der Bereich objects: Beziehungen in beide Richtungen mit ihrer Art, Zustände eines Objekts, Sektionen, Papierkorb; Zustände setzen, Sektion zuweisen, aus dem Papierkorb wiederherstellen und löschen wie die Seiten der Administration; Beziehungen eines Entwurfs hinzufügen und entfernen wie das Bearbeitungsformular |
| 2v | [Cache: Zustand und Leeren](cache.md) | der Bereich cache: Zustand der HTTP-Caches, Leeren nach Cache-Tag (setup/managecache, Scope cache) |
| 2w | [E-Mail-Einstellungen und Einwilligung](mail-einstellungen.md) | der Bereich mailpreferences: Kategorien, Häufigkeit, Abmelden und "Link zusenden", angemeldet oder per Link einer Mail, als Einwilligung protokolliert |
| 2x | [Lesezeichen](lesezeichen.md) | der Bereich bookmarks: die Lesezeichen des angemeldeten Benutzers und ihre Ordner |
| 2y | [Community: Kommentare, Bewertungen, Umfragen](community.md) | der Bereich community: Kommentare (lesen, schreiben, moderieren), Bewertungen mit Sternen, Umfrageergebnisse |
| 2z | [Feeds als JSON Feed](feeds.md) | der Bereich feeds: die RSS-Exporte als JSON Feed 1.1, dieselben Einträge wie ihre öffentliche Adresse |
| 2z | [Inhalte als PDF](pdf-export.md) | der Bereich export: ein Knoten (und seine Kinder) als PDF über die PDF-Export-Templates, ein Hintergrund-Job mit signiertem Download |
| 2z | [Versionen und redaktionelle Arbeit](versionen-und-redaktion.md) | der Bereich editorial: Versionen, Entwürfe, Unterschiede, Plan, Kollaborations-Eingang und Freigaben |
| 2z | [Kollaboration](kollaboration.md) | der Bereich collaboration: die Kollaborationsgruppen des Anfragenden, Einträge nach Gruppe mit Zustand und Lesestatus, ein Eintrag mit Beteiligten und Nachrichten; Gruppen verwalten, Einträge ablegen, Nachrichten ergänzen, als gelesen markieren (collaboration/*) |
| 2z | [Links](links.md) | der Bereich links: die externen Links veröffentlichter Inhalte, defekt oder nie geprüft, wo jeder verwendet wird, einen gültig oder ungültig markieren (url/*) |
| 2z | [Rollen](rollen.md) | der Bereich roles: Rollen mit ihren Richtlinien und Einschränkungen, und wem jede zugewiesen ist; nur lesend (role/*) |
| 2z | [Workflows](workflows.md) | der Bereich workflows: Workflows mit Ereignissen und Auslösern, die Workflow-Prozesse und worauf jeder wartet, einen wartenden abbrechen (workflow/*) |
| 2z | [Benutzerverzeichnis](benutzer.md) | der Bereich users: die Benutzerkonten für Administratoren wie die Seite Benutzerkonten prüfen sie listet (Zustand, letzte Anmeldung, Gruppen, Rollen, Rollenzuweisungen, Profilfelder nach der Feldregel), die Benutzergruppen; nur lesend (user/hygiene) |
| 2z | [Inhaltsklassen](inhaltsklassen.md) | der Bereich contentclasses: die Klassendefinitionen wie die Klassenseiten sie zeigen (Gruppen, Muster, Standardsortierung, Übersetzungen, Objektzahlen, jedes Attribut, Datentypen); nur lesend (class/*) |
| 2z | [URL-Aliase und Platzhalter](url-aliase.md) | der Bereich urlaliases: die erzeugten und eigenen Aliase eines Knotens, URL-Platzhalter; hinzufügen und entfernen wie die URL-Alias-Seiten (content/urltranslator) |
| 2z | [Benachrichtigungen](benachrichtigungen.md) | der Bereich notifications: die eigenen Benutzer-Benachrichtigungen, ungelesen, gelesen, entfernen, Typen, eigene Kanal-Einstellungen je Typ |
| 2z | [Layouts](layouts.md) | Seiten von Exponential Layouts: das veröffentlichte Layout mit Zonen und Blöcken, geteilte Layouts, Cache-Tags, der optionale Layout-Editor (Entwürfe, Blöcke, Veröffentlichen, Vorschauen), das SDK-Paket |
| 2a | [Datentypen in GraphQL](datentypen.md) | die GraphQL-Form jedes Datentyps beim Lesen und das String-Format jedes Datentyps beim Schreiben |
| 3 | [Authentifizierung](authentifizierung.md) | anonymer Zugriff, persönliche API-Schlüssel, öffentliche Leseschlüssel, auf Siteaccesses beschränkte Schlüssel, OAuth-Token, Sessions; Rotation; die benötigten Rollen und Richtlinien |
| 3a | [OAuth für Apps](oauth-fuer-apps.md) | öffentliche Clients für Mobil-, Desktop- und Browser-Apps: PKCE mit S256, mehrere Redirect-URIs (Loopback mit beliebigem Port, eigene URI-Schemata), Discovery unter `/.well-known/oauth-authorization-server`, Rotation der Refresh-Token mit Erkennung der Wiederverwendung, CORS für Browser-Apps |
| 3b | [OpenID Connect](openid-connect.md) | andere Anwendungen melden Personen mit ihrem Exponential-Konto an: ID-Token (RS256, ES256), Discovery unter `/.well-known/openid-configuration`, JWKS mit Schlüsselrotation, Userinfo, Abmelden, Token-Widerruf |
| 4 | [Cache-Tags und Invalidierung](caching-und-invalidierung.md) | der Antwort-Cache, ETags, HTTP-Caching, das Leeren des CDN und der Cache des SDK |
| 5 | [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md) | das Ereignisjournal, die Nutzdaten jedes Ereignisses, Signieren und Prüfen von Webhooks (Node, PHP), Wiederholungen, Reihenfolge, Idempotenz, erneutes Abspielen, die Job-Warteschlange |
| 6 | [CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md) | die API aus Browsern und Programmen aufrufen, ohne abgewiesen zu werden |
| 7 | [Betrieb](betrieb.md) | Einschalten, Überwachung, Logs, Fehlersuche (eine Tabelle mit Fehlern und Lösungen), Leistungsoptimierung |
| 8 | [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md) | was stabil bleibt, wie etwas als veraltet markiert wird, welche PHP- und Exponential-Versionen unterstützt werden, wie Sie sicher aktualisieren |
| 9 | [Exponential React: Entwickler- und Betriebshandbuch](react/README.md) | das Design `react_media`, gerendert von einem Node.js-SSR-Dienst mit dem PHP-Design `media` als Rückfall: der Ablauf einer Anfrage, die Caches, die genutzten API-Operationen (`view.resolve`, `search.page`, `accountForms`), das Portieren eines Seitentyps mit dem Paritäts-Gate, Bauen, Ausliefern und Aktualisieren, der Betrieb und eine vollständige Referenz |
| 9 | [Leitfaden für Maintainer](leitfaden-fuer-maintainer.md) | wo der Code liegt; wie Sie ein Feld, einen Datentyp, eine Mutation oder eine Ereignisart hinzufügen; die Tests; die Release-Checkliste |
| 10 | [Rezepte](rezepte.md) | 30 vollständige Rezepte: Listen, Menüs, Suche, Bilder, Formulare, Vorschauen, Multisite, Sprachen, Sitemaps, statische Neuaufbauten und mehr |
| 11 | [Das TypeScript SDK: erste Schritte](typescript-sdk.md) | eine erste App in fünf Minuten, die Full-Stack-Starter, welche Pakete passen, Codegen, Schlüssel, Webhooks, Tests mit dem Mock, die Pakete, die auf Kernel-Funktionen warten |

Jede Seite steht für sich: Die Fakten, die eine Seite braucht, werden dort wiederholt, und jede Seite verweist auf die
Seite, die tiefer geht. Die Funktionsseite [Die GraphQL-API](../funktionen/6.0/graphql.md) ist die ursprüngliche
Beschreibung der Funktion und bleibt gültig; diese Seiten ordnen sie nach Aufgaben neu und erweitern sie.

## Beginnen Sie hier: ein Lesepfad für Ihre Rolle

### Site Builder (Sie richten eine Installation für ein Frontend-Team ein)

1. [Headless-Überblick](ueberblick.md): was die API ist und was sie nicht ist.
2. [Betrieb, „Die API einschalten“](betrieb.md#die-api-einschalten): `exp:graphql:enable`, der Siteaccess, eine
   nur lesende API.
3. [Authentifizierung](authentifizierung.md): welchen Schlüssel oder welches Token jeder Client erhält und welche
   Rolle sein Benutzer braucht.
4. [CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md): die Browser-Origins und der
   API-Pfad im Shield.
5. [Ereignisse, Webhooks und Subscriptions, „Einen Webhook einrichten“](ereignisse-und-webhooks.md#einen-webhook-einrichten):
   Teilen Sie dem Frontend mit, wann sich Inhalte ändern.
6. [Betrieb, „Checkliste vor dem Livegang“](betrieb.md#checkliste-vor-dem-go-live).

### Frontend-Entwickler (Sie bauen auf der API auf)

1. [Headless-Überblick, „Einen Ansatz wählen“](ueberblick.md#einen-ansatz-wählen).
2. [GraphQL-API-Referenz](graphql-referenz.md), ab „Ihre erste Query“ abwärts; halten Sie
   [Datentypen in GraphQL](datentypen.md) daneben geöffnet.
3. [Cache-Tags und Invalidierung](caching-und-invalidierung.md): Versehen Sie Ihren Cache mit Tags und leeren Sie ihn
   anhand von Ereignissen.
4. [Rezepte](rezepte.md): Kopieren Sie das Rezept, das Ihrer Seite am nächsten kommt.
5. [Authentifizierung, „Welche Zugangsdaten für welchen Client“](authentifizierung.md#welche-zugangsdaten-für-welchen-client):
   Liefern Sie niemals einen schreibenden Schlüssel an einen Browser aus.

### Betrieb (Sie betreiben die Server)

1. [Betrieb](betrieb.md): Überwachung, die Dateien unter `var/`, Logs, die Fehlertabelle, Optimierung.
2. [CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md).
3. [Ereignisse, Webhooks und Subscriptions, „Webhooks betreiben“](ereignisse-und-webhooks.md#webhooks-betreiben).
4. [Kompatibilität und Upgrades, „Sicher aktualisieren“](kompatibilitaet-und-upgrades.md#sicher-aktualisieren).

### Maintainer (Sie ändern den Kernel-Code)

1. [Leitfaden für Maintainer](leitfaden-fuer-maintainer.md).
2. [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md): der Vertrag, den Sie nicht brechen dürfen.
3. [GraphQL-API-Referenz, „Fehler“](graphql-referenz.md#fehler): die stabilen Fehlercodes.
4. [Ereignisse, Webhooks und Subscriptions, „Der Ereignisdatensatz“](ereignisse-und-webhooks.md#der-ereignisdatensatz): das
   Format des Journals, Version 1.

## Glossar

Dieselben Wörter bedeuten auf jeder Seite dieses Abschnitts dasselbe.

| Begriff | Bedeutung |
|---|---|
| **Siteaccess** | Eine konfigurierte Erscheinungsform einer Installation (ein Host, ein Pfadpräfix oder ein Header wählt sie aus): ihre Sprachen, ihr Wurzelknoten, ihre Einstellungen. Die API antwortet je Siteaccess; ein Client wählt einen über den Host, den Pfad oder den Header `X-Siteaccess`. |
| **Inhaltsobjekt** | Ein Inhalt (ein Artikel, ein Bild) mit Versionen und Übersetzungen. Seine ID ist in GraphQL `Content.id` (`objectId` in Ereignissen). |
| **Location (Knoten)** | Ein Platz eines Inhaltsobjekts im Inhaltsbaum. Ein Objekt kann mehrere Locations haben; eine davon ist seine Haupt-Location. Ihre ID ist `Location.id` (`nodeId` in Ereignissen und Mutationen). Knoten-IDs und Objekt-IDs sind verschiedene Zahlen. |
| **Inhaltsklasse** | Der Typ eines Inhaltsobjekts (`article`, `image`), mit Attributen. Jede im Schema gezeigte Klasse ist ein GraphQL-Typ, der das Interface `Content` implementiert. |
| **Attribut / Feld** | Ein Teil einer Klasse (`title`, `image`). In GraphQL ist jedes Attribut ein Feld des Klassentyps; sein Datentyp bestimmt seinen GraphQL-Typ. |
| **Datentyp** | Die Art des Werts, den ein Attribut enthält (`ezstring`, `ezimage`, `ezxmltext` ...). Siehe [Datentypen in GraphQL](datentypen.md). |
| **Übersetzung / Sprache** | Inhaltssprachen sind Codes wie `eng-GB`, `ger-DE`. Eine Query liest eine Übersetzung; `Content.language` sagt, welche. |
| **Remote-ID** | Eine stabile, von der Installation unabhängige String-ID eines Objekts oder einer Location, nützlich über Umgebungen hinweg. |
| **URL-Alias** | Der Pfad einer Location in einem Siteaccess (`about/company`); `""` ist die Startseite. |
| **Sektion** | Eine Gruppierung von Inhalten, die von Richtlinien verwendet wird (wer was lesen darf). `Content.sectionId`. |
| **Objektzustand** | Ein Zustand in einer Zustandsgruppe (`review/approved`), von dem Richtlinien abhängen können. |
| **Rolle / Richtlinie / Einschränkung** | Die Zugriffsregeln: Eine Rolle ist eine Menge von Richtlinien (`content/read`, `content/edit` ...), jede mit Einschränkungen (Klasse, Sektion, Teilbaum, Zustand). Jede Anfrage läuft als ein Benutzer, und dessen Rollen entscheiden. |
| **Anonymer Benutzer** | Der Benutzer, als der eine Anfrage ohne Zugangsdaten läuft; die Rolle *Anonymous* entscheidet, was er liest. |
| **Persönlicher API-Schlüssel** | Ein Schlüssel `expk_<12 characters>_<40 characters>`, den ein Benutzer für Programme anlegt; die Anfrage läuft als dieser Benutzer, beschränkt auf die Scopes des Schlüssels. |
| **Scope** | Wofür ein Schlüssel verwendet werden darf: `graphql:read` (Queries, Subscriptions), `graphql:write` (Mutationen) und die Scopes der anderen REST-Routen. |
| **Öffentlicher Leseschlüssel** | Ein Schlüssel nur mit `graphql:read`, auf Siteaccesses beschränkt, im Besitz eines Benutzers, der nur liest, mit eigenem Ratenlimit; dafür gedacht, in einem Frontend ausgeliefert zu werden. |
| **OAuth-Token** | Ein Bearer-Token des OAuth-Servers der REST-Schicht, für eine angemeldete Person, die eine App verwendet. |
| **Gespeicherte Abfrage (Persisted Query)** | Eine Query, die auf dem Server gespeichert ist und über einen Namen oder ihren SHA-256 aufgerufen wird; die einzige Art von Query, die der Antwort-Cache aufbewahrt. |
| **Automatic Persisted Query (APQ)** | Das Protokoll von Apollo: Der Client sendet einen SHA-256 und, wenn der Server ihn nicht kennt, den Text dazu, wodurch dieser gespeichert wird. |
| **Antwort-Cache** | Der serverseitige Cache der Antworten gespeicherter Abfragen unter `var/cache/graphql/responses/`, der bei jeder Veröffentlichung verfällt. |
| **Cache-Tag (Purge-Tag)** | Ein kurzer Name für etwas, das eine Antwort zeigt (`c57` das Objekt 57, `l59` der Knoten 59 ...), gesendet in `X-Exponential-Cache-Tags`, damit ein Client oder ein CDN genau die Antworten verwerfen kann, die ein Ereignis betrifft. |
| **Schema-Hash** | Ein Hash aus 12 Zeichen über das Schema eines Siteaccess (`X-GraphQL-Schema`, `extensions.schemaHash`). Er ändert sich, wenn sich eine Klasse, die Benennung oder die Erweiterungen ändern: Erzeugen Sie dann Ihre Typen neu. |
| **Ereignisjournal** | Die Dateien `var/<site>/graphql/events/events-<generation>.jsonl`: eine JSON-Zeile je Inhaltsänderung, gelesen von Webhooks und Subscriptions. |
| **Ereignis / Ereignisart** | Eine Zeile des Journals; ihre Art ist `publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`, `mutation`, `clear` oder eine Art, die ein Paket registriert (`newsletter.subscription.confirmed`). |
| **Position** | `<generation>.<byte offset>` im Journal: die ID eines Ereignisses in einem Subscription-Stream (`Last-Event-ID`) und der Cursor der Webhooks. |
| **Webhook / Endpunkt** | Eine URL, an die die Installation signierte Ereignisse per POST sendet, konfiguriert als `[GraphQLWebhook_<name>]` in `graphql.ini`. |
| **Zustellung** | Ein Ereignis, das an einen Endpunkt gesendet wird, mit eigener ID (`X-Exponential-Delivery`), die über seine Wiederholungen hinweg erhalten bleibt. |
| **Outbox** | Die Dateien `var/<site>/graphql/webhooks/outbox/`, die Zustellungen enthalten, die auf den Versand warten (die Standardzustellung). |
| **expqueue** | Die Erweiterung für die Job-Warteschlange; mit `Delivery=queue` ist jede Zustellung ein Job `graphql.webhook` mit den Wiederholungen und dem Dead Letter der Warteschlange. |
| **Subscription** | Eine GraphQL-Subscription über Server-Sent Events (`/api/graphql/subscribe`) oder einen WebSocket über Velocity. |
| **Vorschau-Token** | `exp1.<payload>.<signature>`: eine kurzlebige Erlaubnis, eine Version (einen Entwurf) ohne Anmeldung zu lesen. |
| **Request Shield** | Die Erweiterung `exp_request_shield`, eine kleine Web Application Firewall, die über jede Anfrage vor dem Kernel entscheidet. |
| **Velocity** | Der eigene Anwendungsserver von Exponential (persistente PHP-Worker), eine Alternative zu PHP-FPM; er trägt auch WebSockets. |
| **Request-ID** | 16 hexadezimale Zeichen in `X-Request-Id` und `extensions.requestId`; geben Sie sie an, wenn Sie ein Problem melden. |

Das allgemeine Glossar von Exponential ist [glossar.md](../glossar.md).

## Wo der Code und die übrige Dokumentation liegen

| Was | Wo |
|---|---|
| Der GraphQL-Kernel-Code | `kernel/classes/graphql/` (die Klassen `expGraphQL*`), `kernel/classes/graphql/rest/` (der REST-Controller), `kernel/classes/graphql/extensions/` (Tags, Layouts) |
| Einstellungen | `settings/graphql.ini`, `settings/rest.ini` (`[ApiKeySettings]`, `[CorsSettings]`), `settings/expqueue.ini` (der Job-Typ `graphql.webhook`) |
| Konsolenbefehle | `bin/php/expgraphql*.php`, ausgeführt als `./console exp:graphql:<name>` |
| Tests | `tests/tests/kernel/classes/graphql/` |
| Die Funktionsseite | [Die GraphQL-API](../funktionen/6.0/graphql.md) |
| Persönliche API-Schlüssel | [Persönliche API-Schlüssel](../anleitungen/api-schluessel.md) (Anleitung), [api-schluessel.md](../bc/6.0/api-schluessel.md) (Upgrade-Hinweise) |
| CORS der REST-Schicht | [CORS für die REST-API](../bc/6.0/cors-fuer-die-rest-api.md) |
| Upgrade auf 6.0.15 | [headless-api.md](../bc/6.0/headless-api.md) (Upgrade-Hinweise: was die Headless-API mitbringt, die Datenbankschritte, das Einschalten) |
| Webhook-Richtlinien | [webhook-richtlinien.md](../bc/6.0/webhook-richtlinien.md) (Upgrade-Hinweise: `webhook/read`, `webhook/manage`) |
| Webhook-Endpunkte in der Datenbank | [webhook-endpunkt-tabelle.md](../bc/6.0/webhook-endpunkt-tabelle.md) (Upgrade-Hinweise: Tabelle `exp_webhook_endpoint`, `--import`) |
| Der Request Shield | [Der Request Shield](../funktionen/6.0/request-shield.md), [Den Request Shield einrichten](../anleitungen/request-shield.md) |
| Das SDK | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme) und die Framework-Pakete, die im [Überblick](ueberblick.md#das-typescript-sdk) aufgeführt sind |
