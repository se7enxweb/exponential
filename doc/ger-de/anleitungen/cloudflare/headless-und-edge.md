---
title: Headless-Exponential auf Cloudflare Workers und Pages
audience: developer, admin
summary: Frontends und Apps über Cloudflare gegen den Headless-Vertrag von Exponential betreiben - CORS für eine App auf Pages ([CorsSettings]), OAuth mit PKCE für Apps hinter dem Edge, welche API-Antworten Cloudflare cachen darf (persistierte GraphQL-Abfragen per GET, ETags und 304, Vary auf Origin und Authorization), Workers mit dem Paket @exponentialcms/edge, Webhooks, die Cache-Tag am Edge leeren, ein Astro- oder React-Frontend auf Cloudflare Pages, statisches Veröffentlichen in ein Repository, aus dem Pages baut, und Workers KV.
keywords: Cloudflare, Workers, Pages, KV, Headless, Inhalts-API, /api/content/v1, GraphQL, /api/graphql, persistierte Abfrage, ETag, 304, Vary, Origin, Authorization, CORS, CorsSettings, AllowedOrigins, exp:graphql:enable, OAuth, PKCE, Redirect-URI, Webhooks, X-Exponential-Signature, Cache-Tag, @exponentialcms/edge, @exponentialcms/client, @exponentialcms/astro, cloudflarePurgeTags, cachedQuery, Astro, React, statisches Veröffentlichen, Subscriptions, Server-Sent Events, WebSockets, content API, persisted query, static publishing
type: guide
---
# Headless und Edge

[Cloudflare-Anleitung](README.md) · Zurück: [Speicher und Medien](speicher-und-medien.md) · Weiter: [Cluster und Ausfallsicherheit](cluster-und-ausfallsicherheit.md)

Der Headless-Vertrag von Exponential (die Inhalts-API unter `/api/content/v1`, GraphQL unter `/api/graphql`, das
OpenAPI-Dokument, Webhooks, [Headless-Exponential: hier beginnen](../../headless/README.md)) funktioniert hinter
Cloudflare unverändert. Diese Seite behandelt die Stellen, an denen sich Edge und API treffen.

## Inhalt

1. [CORS für eine App auf einem anderen Host](#cors-für-eine-app-auf-einem-anderen-host)
2. [OAuth für Apps](#oauth-für-apps)
3. [Die API am Edge cachen](#die-api-am-edge-cachen)
4. [Ein Worker vor der API](#ein-worker-vor-der-api)
5. [Ein Frontend am Edge leeren](#ein-frontend-am-edge-leeren)
6. [Ein Frontend auf Cloudflare Pages](#ein-frontend-auf-cloudflare-pages)
7. [Workers KV](#workers-kv)
8. [Subscriptions und lange Anfragen](#subscriptions-und-lange-anfragen)

## CORS für eine App auf einem anderen Host

Eine Browser-App auf Pages (`https://app.example.com`, oder `https://<project>.pages.dev`, während Sie sie bauen) ruft
die API auf dem Host der Website auf, also muss die Website diesen Ursprung erlauben
([CORS für die REST-API](../../bc/6.0/cors-fuer-die-rest-api.md)):

```ini
# settings/override/rest.ini.append.php
[CorsSettings]
Cors=enabled
AllowedOrigins[]
AllowedOrigins[]=https://app.example.com
```

Oder an der Konsole: `./console exp:graphql:enable --siteaccess=site --origin=https://app.example.com --apply`.

- Führen Sie jeden Ursprung genau auf (Schema, Host, Port); jede Vorschau-Bereitstellung von Pages hat einen eigenen
  Host, erlauben Sie Vorschauen also nur auf einer Staging-Website, nicht in der Produktion.
- Lassen Sie `AllowCredentials=disabled` für Apps, die ein OAuth-Token oder einen API-Schlüssel senden; das ist der
  übliche Fall.
- Cloudflare reicht den `OPTIONS`-Preflight und die `Access-Control-*`-Header durch. Beantworten Sie Preflights nicht
  zusätzlich in einer Transform Rule oder einem Worker: Zwei Sätze von CORS-Headern lassen den Browser ablehnen.

## OAuth für Apps

Apps melden Benutzer mit dem Authorization-Code-Ablauf und PKCE an ([OAuth für Apps](../../headless/oauth-fuer-apps.md)):

- die Autorisierungsseite (`/oauth/authorize`) und der Token-Endpunkt (`/api/auth/v1/oauth/token`) dürfen nie gecacht
  werden: Keine Cache Rule erfasst `/oauth/` oder `/api/auth/`;
- registrieren Sie die Redirect-URI der App mit ihrem endgültigen Host; eine `pages.dev`-Adresse ist eine andere
  Redirect-URI;
- die [Rate-Limiting-Regel](sicherheit.md#rate-limiting-regeln) auf dem Token-Endpunkt schützt den Passwort-Grant;
- [Access](sicherheit.md#zero-trust-access-vor-der-administration) vor der Administration darf `/oauth/authorize` auf
  dem öffentlichen Host nicht erfassen, sonst treffen App-Benutzer auf eine Anmeldung für Mitarbeiter.

## Die API am Edge cachen

Was die API sendet ([Cache-Tags und Invalidierung](../../headless/caching-und-invalidierung.md)):

| Antwort | `Cache-Control` | `Vary` |
|---|---|---|
| Ad-hoc-GraphQL-Abfrage, Mutation, Fehler | `private, no-store` | |
| persistierte Abfrage, anonym | `public, max-age=0, must-revalidate` | `Origin, Authorization` |
| persistierte Abfrage, angemeldet | `private, no-cache` | `Origin, Authorization` |

Jede Antwort hat ein `ETag`; eine Anfrage mit `If-None-Match` erhält `304`, für persistierte Abfragen früh und günstig
beantwortet.

- **Cachen Sie nur anonyme persistierte Abfragen per `GET`.** Nie `POST`, nie Antworten auf eine Anfrage mit
  `Authorization`-Header oder Sitzungs-Cookie, nie `/api/graphql/subscribe`.
- **Cloudflare hält keine getrennten Kopien pro `Origin` oder `Authorization`.** Eine Cache Rule für die API darf also
  nur Anfragen **ohne** `Authorization` und ohne Cookies erfassen und entweder nur einen Ursprung bedienen oder den
  Header `Origin` in den Cache-Schlüssel aufnehmen, wo der Tarif eigene Cache-Schlüssel erlaubt. Sonst erreichen die
  CORS-Header einer App eine andere.
- Mit `max-age=0` validiert Cloudflare jedes Mal neu. Damit der Edge ohne Nachfrage antwortet, geben Sie der Regel nur
  für diese Anfragen eine kurze Edge-TTL (einige Sekunden bis eine Minute) und nehmen diese Verzögerung hin, oder Sie
  leeren nach Tag: Mit `httpcache.ini TagHeader=Cache-Tag` tragen die Antworten die Tags, und ein Webhook-Empfänger
  leert dieselben Tags.
- Antworten von `/api/content/v1/health/*` dürfen `[ContentApiSettings] AnonymousMaxAge` Sekunden gecacht werden;
  halten Sie die Zustandsrouten aus dem Edge-Caching heraus
  ([Cluster und Ausfallsicherheit](cluster-und-ausfallsicherheit.md#zustandsprüfungen)).

## Ein Worker vor der API

Das npm-Paket **`@exponentialcms/edge`** (Repository `se7enxweb/exponentialcms-edge`) betreibt Exponential-Frontends
auf Edge-Laufzeiten, darunter Cloudflare Workers: Abfrageantworten im Cache API des Workers mit ihren Purge-Tags
gespeichert, der Webhook-Endpunkt als `fetch`-Handler, Tag-Leerungen für Cloudflare, Tag-Header für Seiten und ein
kleiner Router.

```ts
import { createClient } from '@exponentialcms/client';
import { cachedQuery, cloudflarePurgeTags, createEdgeHandler } from '@exponentialcms/edge';
```

- `cachedQuery()` bildet den Schlüssel einer Antwort aus Siteaccess, Abfrage und Variablen und lässt Vorschauen und
  Sitzungen am Cache vorbeigehen.
- `cloudflarePurgeTags({ zoneId, apiToken })` leert die Tags, die ein Webhook nennt.
- Halten Sie `EXPONENTIAL_URL`, `EXPONENTIAL_WEBHOOK_SECRET`, `CF_ZONE_ID` und `CF_API_TOKEN` als Worker-Geheimnisse
  (`wrangler secret put`), nie im Code oder in `wrangler.toml`.

Die vollständige API, die Plattformen und die Tests beschreibt die eigene Dokumentation des Pakets.

## Ein Frontend am Edge leeren

Wenn das Frontend die Seiten rendert (Workers, Pages Functions, ein Astro- oder React-Build), kennt `exp_proxy_purge`
von Exponential diese Seiten nicht. Seine Webhooks schon:

1. Legen Sie in der Administration (Setup > GraphQL) oder über die API einen Webhook-Endpunkt an, der auf Ihren Worker
   oder Ihre Pages Function zeigt, mit einem Geheimnis
   ([Ereignisse, Webhooks und Subscriptions](../../headless/ereignisse-und-webhooks.md)).
2. Der Empfänger prüft `X-Exponential-Signature` (`sha256=`-HMAC aus Zeitstempel und Body) und
   `X-Exponential-Timestamp` und leert dann die Tags des Ereignisses in der Zone (`cloudflarePurgeTags` oder der Aufruf
   `purge_cache` mit `tags`).
3. Jede Seite, die das Frontend ausliefert, trägt die Vereinigung der Tags der verwendeten Antworten in `Cache-Tag`
   (`cdnCacheTagHeaders(..., 'cloudflare', 'site1-')` aus `@exponentialcms/client`). Verwenden Sie ein Präfix pro
   Website oder Umgebung, wenn sich mehrere eine Zone teilen, damit ein Leeren auf Staging nie die Produktion trifft.

Das Token für das Leeren braucht nur **Zone > Cache Purge** für diese Zone; [Betrieb](betrieb-und-checkliste.md#api-tokens).

## Ein Frontend auf Cloudflare Pages

- **Astro oder React** ([Exponential headless mit Astro und React in 10 Minuten](../../headless/astro-react-in-10-minuten.md)):
  Verbinden Sie das Repository des Frontends mit Pages, setzen Sie den Build-Befehl (`npm run build`) und das
  Ausgabeverzeichnis (`dist`) und geben Sie dem Build die Adresse der Website als Umgebungsvariable (`EXPONENTIAL_URL`,
  oder `VITE_EXPONENTIAL_URL` für Vite). Eine zur Build-Zeit gerenderte Website liest die Inhalte beim Bauen; lösen Sie
  bei Inhaltsänderungen über einen Webhook (einen Deploy Hook von Pages) einen neuen Build aus. Die Astro-Integration
  `@exponentialcms/astro` bringt einen Content Loader, den Webhook-Endpunkt und Cache-Tag-Header mit; ihre Adapter für
  Cloudflare sollen funktionieren, werden in ihrer CI aber nicht getestet.
- Legen Sie **nie** einen API-Schlüssel mit Schreibrechten in die Build-Variablen eines Frontends, wenn der Code ihn
  zeigen kann; verwenden Sie einen öffentlichen Leseschlüssel
  (`./console exp:graphql:public-key --siteaccess=site --apply`).
- **Statisches Veröffentlichen** ([Statisches Veröffentlichen](../statisches-veroeffentlichen.md)): Exponential kann
  eine statische Kopie der Website in ein Git-Repository veröffentlichen
  ([Repositorys und Zugangsdaten](../statisches-veroeffentlichen-repositorys-und-zugangsdaten.md)). Verbinden Sie dieses
  Repository und seinen Branch mit einem Pages-Projekt, und Pages liefert jede neue Veröffentlichung aus. Exponential
  selbst überträgt nur in das Repository; einen direkten Upload zu Pages hat es nicht.

## Workers KV

Exponential hat keine Anbindung an KV. KV passt zu dem, was der Edge allein entscheidet, ohne die Website zu fragen:
ein Wartungsbanner, eine A/B-Aufteilung, eine Weiterleitungsliste, die Sie aus der Website exportieren und in KV laden,
Feature-Flags eines Frontends. Inhalte bleiben in Exponential; kopieren Sie keine Inhalte als zweite maßgebliche Quelle
in KV.

## Subscriptions und lange Anfragen

- GraphQL-Subscriptions verwenden Server-Sent Events und WebSockets; Cloudflare leitet beides weiter. Cachen Sie
  `/api/graphql/subscribe` nie und prüfen Sie die Verbindungs- und Leerlauf-Zeitgrenzen von Cloudflare für langlebige
  Verbindungen.
- Cloudflare beendet eine Anfrage, deren Ursprung nicht innerhalb seiner Proxy-Zeitgrenze (in den meisten Tarifen etwa
  100 Sekunden) zu antworten beginnt, mit einem `524`. Massenaufträge, große Exporte und Importe über die API sollten
  die Job-Routen verwenden ([Massenoperationen und Jobs](../../headless/massenoperationen-und-jobs.md)) und abfragen,
  statt einer einzigen langen Anfrage.

## Verwandte Seiten

- [Headless-Exponential: hier beginnen](../../headless/README.md)
- [Cache-Tags und Invalidierung](../../headless/caching-und-invalidierung.md)
- [CORS, Ratenlimits und der Request Shield](../../headless/cors-ratenlimits-und-request-shield.md)
- [CORS für die REST-API](../../bc/6.0/cors-fuer-die-rest-api.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
