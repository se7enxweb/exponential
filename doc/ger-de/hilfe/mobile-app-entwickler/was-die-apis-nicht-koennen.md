---
title: Was die APIs nicht können
audience: mobile-app-developer, app-creator, developer, project-manager
category: mobile-apps
order: 12
summary: Die bekannten Lücken der älteren HTTP-Schnittstellen von Exponential (REST v1/v2, ezjscore, expservices) für App-Entwickler, jede im Code geprüft, was die Headless-API von 6.0.15 (GraphQL, die Inhalts-REST-API, die Funktionsbereiche, das TypeScript SDK) schließt und was noch offen ist - Push-Benachrichtigungen, listAtom antwortet mit 500 - mit dem Umweg für jede.
keywords: Einschränkungen, Lücken, bekannte Probleme, nicht implementiert, listAtom, PKCE, state, Client-Secret, CORS, Push-Benachrichtigungen, SDK, Upload, Bildalias, Suche, Mobile App, limitations, gaps, known issues, not implemented, client secret, push notifications, image alias, search, mobile app
type: help
---
# Was die APIs nicht können

Diese Seite richtet sich an App-Entwickler und an die Personen, die mit ihnen eine App planen. Lesen Sie sie, bevor Sie
Bildschirme entwerfen und Aufwände schätzen: Jede Lücke unten wurde im Code geprüft, und für jede gibt es einen Umweg.
Nichts hier ist ein Grund, keine App zu bauen; es ist eine Liste von Dingen, die Sie einplanen, statt sie im letzten
Sprint zu entdecken.

**Seit 6.0.15 schließt die Headless-API die meisten dieser Lücken**; eine Website schaltet sie pro Siteaccess ein: die
GraphQL-API (`/api/graphql`), die Inhalts-REST-API (`/api/content/v1`, mit einem OpenAPI-3.1-Dokument unter
`/api/openapi.json`) und die Funktionsbereiche (Suche, Medien mit signierten Uploads, der Ereignis-Feed,
Benachrichtigungen ...), mit CORS, öffentlichen Leseschlüsseln und dem TypeScript SDK, auf npm verfügbar als
`@exponentialcms/*`. Beginnen Sie bei [Headless Exponential: Beginnen Sie hier](../../headless/README.md). Die Tabellen
unten sagen für jede Lücke der REST-API v1/v2, was Sie stattdessen nutzen.

## Inhalt

1. [Die REST-API](#die-rest-api)
2. [Authentifizierung](#authentifizierung)
3. [Browser und Web-Apps](#browser-und-web-apps)
4. [Dinge außerhalb der APIs](#dinge-außerhalb-der-apis)
5. [Wie Sie eine Lücke melden](#wie-sie-eine-lücke-melden)

## Die REST-API

| Lücke | Beleg | Umweg |
|---|---|---|
| Keine Suchroute | die Routentabelle von `ezp7xRestApiProvider` enthält keine | `/api/content/v1/search` der Inhalts-API oder GraphQL `search` ([Die Content-REST-API](../../headless/rest-und-openapi.md)); mit v1/v2 `expsearch::search` ([Inhalte suchen](json-endpunkte/inhalte-suchen.md)) |
| Bilder kommen nur als Pfad der Originaldatei | `attributeOutputData()` schneidet die `ezimage`-Zeichenkette bei `\|` ab | die Inhalts-API listet Aliase pro Bildfeld (`imageAliases=`), GraphQL `variations(aliases:)`, der Funktionsbereich `media` ([Medien](../../headless/medien.md)); mit v1/v2 `expimage::url` ([Bilder in REST-Antworten](medien-und-bilder/bilder-in-rest-antworten.md)) |
| Rich Text kommt als reiner Text | `ezxmltext`-Werte laufen durch `strip_tags()` | `OutputFormat=xhtml` mit einem Template der Website oder ein eigener Endpunkt ([Rich Text in Apps](inhaltsmodellierung/rich-text-in-apps.md)) |
| `listAtom` antwortet in v1 und v2 mit `500` | [Bekanntes Problem: listAtom](../../anleitungen/rest-api-v1-und-v2.md#8-bekanntes-problem-listatom) | die Route `list` |
| Keine Liste von Entwürfen oder Versionen | gelesen werden nur veröffentlichte Inhalte | der Funktionsbereich `editorial` ([Versionen und redaktionelle Arbeit](../../headless/versionen-und-redaktion.md)); mit v1/v2 die Versionsdienste von expservices, als Redakteur ([Entwürfe, Vorschau und Veröffentlichung](veroeffentlichungsablauf/entwuerfe-vorschau-und-veroeffentlichung.md)) |
| Kein Filter nach Klasse in einer Liste | die Route `list` nimmt nur Offset, Limit und Sortierung | `children?class=` der Inhalts-API oder GraphQL `children(classes:)`; mit v1/v2 `expnode::byClass` oder `expnode::children` mit einem Filter |
| Die Sortierung muss in der URL auf die Paginierung folgen | der reguläre Ausdruck der Route: `list(/offset/<n>)(/limit/<n>)(/sort/<key>(/asc\|desc))` | URLs in dieser Reihenfolge bauen ([Unterknoten auflisten und Paginierung](rest-api/unterknoten-auflisten-und-paginierung.md)) |

## Authentifizierung

| Lücke | Beleg | Umweg |
|---|---|---|
| Der Token-Endpunkt braucht `client_secret` für Clients, die in Setup > oAuth admin angelegt wurden | sie sind vertrauliche Clients; nur ein Client, der ohne Secret gespeichert ist, ist öffentlich | das Secret auf einem eigenen Server halten ([Ein Backend für Ihre App](anmeldung/ein-backend-fuer-ihre-app.md)) oder einen öffentlichen Client registrieren und PKCE nutzen |
| Höchstens drei Grants | `authorization_code` und `refresh_token`; `password` nur für die Clients in `rest.ini [OAuthSettings] PasswordGrantClients[]` (`validateGrantType()`) | kein Client Credentials Grant; nutzen Sie den Code-Ablauf, wenn die Site Ihre App nicht für den Password-Grant einträgt |
| PKCE und `state` (geschlossen in 6.0.15) | der Token-Endpunkt prüft `code_verifier`; `oauth/authorize` gibt `state` zurück; ein Client ohne Secret ist ein öffentlicher Client, der PKCE nutzen muss | PKCE mit `S256` nutzen ([PKCE und state](../../bc/6.0/oauth-pkce-und-state.md)); `@exponentialcms/auth` erledigt das |
| Persönliche API-Schlüssel sind persönlich | von einem Benutzer unter **Mein Konto > API-Zugang** erzeugt, einmal angezeigt | nie in einer App ausliefern ([Persönliche API-Schlüssel für Werkzeuge](anmeldung/persoenliche-api-schluessel-fuer-werkzeuge.md)); ein öffentlicher Leseschlüssel (nur lesend, auf Siteaccesses beschränkt) ist der eine Schlüssel, der für Apps gedacht ist ([Authentifizierung](../../headless/authentifizierung.md#öffentliche-leseschlüssel)) |

## Browser und Web-Apps

| Lücke | Beleg | Umweg |
|---|---|---|
| CORS (geschlossen in 6.0.15 für `/api/`) | alles, was `index_rest.php` ausliefert, sendet `Access-Control-*` für die Origins in `rest.ini [CorsSettings]`; ezjscore und expservices nicht | den Origin Ihrer App eintragen ([CORS für die REST-API](../../bc/6.0/cors-fuer-die-rest-api.md)); für ezjscore und expservices die Web-App vom selben Origin ausliefern oder die Header in einem Proxy setzen ([Web-Apps, CORS und CSP](offline-und-leistung/web-apps-cors-und-csp.md)) |
| Der Service Worker ist für Seiten der Website | `/index.js` speichert nur GET-Navigationen desselben Origins ohne Sitzungscookie | eine App braucht einen eigenen Offline-Speicher ([Synchronisation und Offline-Lesen](offline-und-leistung/synchronisation-und-offline-lesen.md)) |

Native Apps sind keine Browser und von CORS nicht betroffen.

## Dinge außerhalb der APIs

- **SDKs.** Für JavaScript- und TypeScript-Apps (React Native mit Expo, Electron, Tauri, Web-Apps) ist das
  TypeScript SDK auf npm verfügbar als `@exponentialcms/*` ([Das TypeScript SDK](../../headless/typescript-sdk.md)). Ein
  natives SDK für Kotlin oder Swift gibt es nicht: Erzeugen Sie einen Client aus dem OpenAPI-Dokument der Website mit
  openapi-generator ([Die Content-REST-API, „Clients generieren“](../../headless/rest-und-openapi.md#clients-generieren))
  oder beginnen Sie bei der [expservices-Referenz](../../bc/6.0/backend-dienste-ueber-ezjscore.md#clients).
- **Keine Push-Benachrichtigungen.** Nichts in den APIs sendet Nachrichten an Geräte. Inhaltsereignisse auf dem Server
  können Ihren Push-Dienst über ein Workflow-Ereignis oder einen Listener aufrufen, den ein Anwendungsentwickler
  schreibt ([Workflows, Trigger und Ereignisse](../ersteller/anwendungsentwickler/workflows-und-ereignisse.md)).
- **Uploads.** Die Headless-API nimmt Dateien an: GraphQL `uploadImage` (multipart) und signierte Uploads in einen
  Entwurf über den Funktionsbereich `media` ([Medien](../../headless/medien.md)). REST v1/v2 nimmt einen Dateiwert nur
  als öffentliche `http(s)`-URL an, die der Server herunterlädt (`ezprestapi` 1.2.9), und expservices lehnt entfernte Schreibzugriffe auf Felder vom Typ `ezimage`, `ezbinaryfile`, `ezmedia`,
  `ezuser`, `ezpassword` und `ezflowblock` ab ([Dateien und Uploads](medien-und-bilder/dateien-und-uploads.md)).
- **Änderungs-Feed.** Das Ereignisjournal ist als Feed nach einem Cursor lesbar (der Funktionsbereich `events`,
  [Der Ereignis-Feed](../../headless/ereignis-feed.md)), als Webhooks und als Subscriptions
  ([Ereignisse, Webhooks und Subscriptions](../../headless/ereignisse-und-webhooks.md)). REST v1/v2 hat keinen; siehe
  [Synchronisation und Offline-Lesen](offline-und-leistung/synchronisation-und-offline-lesen.md).

## Wie Sie eine Lücke melden

Wenn eine Lücke Ihre App blockiert, melden Sie sie mit der Route, der Anfrage, der Antwort und dem, was Sie erwartet
haben. Die Seite **Fehler melden** der Hilfe und [Wenn etwas schiefgeht](../wenn-etwas-schiefgeht.md) sagen, wo.
Bis sie geschlossen ist, kann ein Anwendungsentwickler die Route in Ihrer Installation ergänzen
([Ihr eigener REST-Provider](../ersteller/anwendungsentwickler/rest-api.md#ein-eigener-rest-provider)).

## Verwandte Seiten

- [Welche API für Ihre App](welche-api-fuer-ihre-app.md)
- [REST-API v1 und v2 für Unternehmen: bekannte Lücken](../unternehmen/mobil-und-headless/rest-api-v1-und-v2-fuer-unternehmen.md#bekannte-lücken)
- [FAQ für Mobile-App-Entwickler](faq-fuer-mobile-app-entwickler.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und [Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
