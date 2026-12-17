---
title: Exponential-Seiten am Edge von Cloudflare cachen, ohne Varnish
audience: admin, hosting
summary: Cloudflare anonyme Besucher von seinem Edge bedienen lassen, ohne Varnish am Ursprung - den Kernel cachebare Header senden lassen (der rollenbewusste HTTP-Cache oder HTTPHeaderSettings nur für anonyme Besucher), eine Cache Rule, die das Sitzungs-Cookie, is_logged_in und die persönlichen Pfade umgeht, Edge-TTL, ETag und Vary, Cache-Schlüssel und Query-Strings, stale-while-revalidate, Tiered Cache, Cache Reserve, statische Dateien, Bild-Aliase in var/storage und der ezjscore-Packer.
keywords: Cloudflare, Edge-Cache, Cache Rules, eligible for cache, Cache umgehen, Cookie, eZSESSID, PHPSESSID, is_logged_in, SessionNameHandler, SessionNamePrefix, Cache-Control, public, max-age, s-maxage, ETag, Vary, Cookie, X-Exp-Cache, httpcache.ini, HttpCacheSettings, ClientStaleWhileRevalidate, ClientStaleIfError, HTTPHeaderSettings, OnlyForAnonymous, Cache-Schlüssel, Query-String, Tiered Cache, Cache Reserve, var/storage, Bild-Alias, ezjscore-Packer, AppendLastModifiedTime, StaticMaxAge, cf-cache-status, edge cache, bypass cache, cache key, image alias
type: guide
---
# Seiten am Edge cachen

[Cloudflare-Anleitung](README.md) · Zurück: [DNS, Proxy und SSL/TLS](dns-proxy-und-tls.md) · Weiter: [Cloudflare beim Veröffentlichen leeren](leeren.md)

Cloudflare allein, mit dem eigenen HTTP-Cache des Kernels am Ursprung, deckt die meisten Websites ab: Der Edge fängt
den anonymen Verkehr ab, und der Ursprung beantwortet Fehltreffer und angemeldete Mitglieder. Diese Seite richtet das
ein. Mit Varnish zusätzlich lesen Sie [Cloudflare vor Varnish](../varnish/cloudflare-vor-varnish.md).

## Inhalt

1. [Was Cloudflare von sich aus speichert](#was-cloudflare-von-sich-aus-speichert)
2. [Schritt 1: cachebare Header vom Kernel](#schritt-1-cachebare-header-vom-kernel)
3. [Schritt 2: die Cache Rule](#schritt-2-die-cache-rule)
4. [Edge-Lebensdauer, ETag und Vary](#edge-lebensdauer-etag-und-vary)
5. [Cache-Schlüssel und Query-Strings](#cache-schlüssel-und-query-strings)
6. [Veraltete Inhalte, während der Ursprung arbeitet oder ausfällt](#veraltete-inhalte-während-der-ursprung-arbeitet-oder-ausfällt)
7. [Tiered Cache und Cache Reserve](#tiered-cache-und-cache-reserve)
8. [Statische Dateien, Bilder und gepackte Skripte](#statische-dateien-bilder-und-gepackte-skripte)
9. [Prüfen](#prüfen)

## Was Cloudflare von sich aus speichert

- **Statische Dateien** nach Dateiendung (Stylesheets, Skripte, Bilder, Schriften, Dokumente), nach dem
  `Cache-Control` des Ursprungs.
- **HTML: nie**, bis eine Cache Rule es "Eligible for cache" macht.
- **Eine Antwort mit `private`, `no-store` oder `no-cache`** wird nicht gespeichert, solange die Regel die Header des
  Ursprungs verwendet.

Ohne weitere Einstellung antwortet der Kernel auf Seiten mit `Cache-Control: no-cache, must-revalidate`
(`site.ini [HTTPHeaderSettings]`), sodass nichts Persönliches versehentlich am Edge landet. Seiten zu cachen sind zwei
bewusste Schritte.

## Schritt 1: cachebare Header vom Kernel

Wählen Sie einen Weg.

**A. Der rollenbewusste HTTP-Cache** (`settings/httpcache.ini`, [Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)).
Er beantwortet anonyme Besucher aus seinem Speicher, und jede Antwort an einen anonymen Besucher ohne Sitzung trägt
`Cache-Control: public, max-age=300` (weniger, wenn die Seite über `{cache_until()}` früher abläuft), ein `ETag` und
`Vary: Accept-Encoding, Cookie`. Eine Anfrage mit diesem `ETag` in `If-None-Match` erhält `304 Not Modified`.
Angemeldete Besucher und Besucher mit Sitzung erhalten `private, no-store`.

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
CachedSiteAccesses[]
CachedSiteAccesses[]=site
# let the edge serve an expired copy while it refetches, or while the origin fails (0 = not sent)
ClientStaleWhileRevalidate=60
ClientStaleIfError=86400
```

**B. Header nur für anonyme Besucher** ([HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md)), wenn der
HTTP-Cache aus bleibt. `OnlyForAnonymous=enabled` lässt angemeldete Benutzer bei den No-Cache-Vorgaben. `s-maxage`
gilt für gemeinsame Caches wie Cloudflare; Browser halten sich an `max-age`:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
CustomHeader=enabled
OnlyForAnonymous=enabled
OnlyForContent=enabled
HeaderList[]
HeaderList[]=Cache-Control
HeaderList[]=Expires
Cache-Control[]
Cache-Control[/]=public, max-age=60, s-maxage=600
Expires[]
Expires[/]=60
```

Leeren Sie bei beiden Wegen den INI-Cache und laden Sie PHP neu (`./console exp:velocity deploy`).

## Schritt 2: die Cache Rule

Cloudflare hält keine getrennten Kopien pro Cookie (es ignoriert `Vary: Cookie` bei HTML), deshalb muss die Regel selbst
persönliche Anfragen vom Cache fernhalten. Die Cookies von Exponential:

| Cookie | Gesetzt, wenn | Name |
|---|---|---|
| Die Sitzung | ein Besucher sich anmeldet, etwas in den Warenkorb legt, ein Formular sendet, das eine Sitzung braucht | `site.ini [Session] SessionNameHandler=default`: `session.name` von PHP, meist `PHPSESSID`; `custom`: `eZSESSID`, gefolgt von einem md5 des Siteaccess-Namens (`SessionNamePerSiteAccess=enabled`) |
| `is_logged_in` | ein Benutzer sich anmeldet; beim Abmelden entfernt | `is_logged_in` |

Legen Sie eine Cache Rule für den Host der Website an (Caching > Cache Rules):

- **When incoming requests match** (Ausdruckseditor):

  ```
  (http.host eq "www.example.com")
  and not http.cookie contains "is_logged_in="
  and not http.cookie contains "eZSESSID"
  and not http.cookie contains "PHPSESSID"
  and not starts_with(http.request.uri.path, "/user/")
  and not starts_with(http.request.uri.path, "/shop/")
  and not starts_with(http.request.uri.path, "/content/edit")
  and not starts_with(http.request.uri.path, "/content/action")
  and not starts_with(http.request.uri.path, "/api/")
  and http.request.method in {"GET" "HEAD"}
  ```

- **Then:** Eligible for cache. **Edge TTL:** "Use cache-control header if present, bypass cache if not".
- Eine zweite Regel danach mit der umgekehrten Bedingung und **Bypass cache** macht die Absicht im Dashboard und in
  `cf-cache-status: BYPASS` sichtbar.

Ergänzen Sie die Pfade Ihrer eigenen Erweiterungen, die eine Seite personalisieren (ein Warenkorb, ein
Mitgliederbereich, eine Suche mit persönlichen Filtern). Eine Administration auf einem eigenen Host
(`admin.example.com`) erhält gar keine Cache-Regel; eine Administration unter einem Pfad (`/admin`) kommt in die Liste.
Hat Ihr Sitzungs-Cookie einen anderen Namen (`session.name` in `php.ini`, ein anderes `SessionNamePrefix`), verwenden
Sie diesen Namen.

Setzen Sie die Edge-TTL für HTML **nicht** auf "Ignore cache-control header and use this TTL": Das ersetzt die
Entscheidungen des Kernels, auch die `private`-Antworten, die er Besuchern mit Sitzung sendet.

## Edge-Lebensdauer, ETag und Vary

- **Lebensdauer:** Mit "use cache-control header" hält Cloudflare eine Seite für `s-maxage`, sonst `max-age`: 300
  Sekunden bei Antworten des HTTP-Caches. Das [Leeren](leeren.md) entfernt geänderte Seiten früher, also ist eine
  längere Lebensdauer mit Leeren (Weg B mit größerem `s-maxage`) sicher für Inhalte, die das Leeren erfasst.
- **Browser-TTL:** Lassen Sie die "Browser Cache TTL" von Cloudflare auf "Respect existing headers", damit der Browser
  das `max-age` des Kernels behält, nicht das des Edges.
- **ETag:** Der Kernel beantwortet `If-None-Match` mit `304`, sodass eine Neuvalidierung durch den Edge günstig ist.
  Cloudflare kann ein starkes `ETag` beim Komprimieren in ein schwaches verwandeln; die Zoneneinstellung "Respect strong
  ETags" behält es, wie es gesendet wurde.
- **Vary:** Behalten Sie `Vary: Accept-Encoding, Cookie`, wie der Kernel es sendet: Browser und jeder andere Cache
  brauchen es, auch wenn Cloudflare sich stattdessen auf die Regel oben verlässt.

## Cache-Schlüssel und Query-Strings

- Die View-Parameter von Exponential sind Teil des Pfads (`/news/(offset)/10`), also trennt der Standard-Cache-Schlüssel
  (Host, Pfad, Query-String) sie bereits.
- Tracking-Parameter (`utm_*`, `fbclid`, `gclid`) erzeugen einen neuen Schlüssel für dieselbe Seite. Wo Ihr Tarif einen
  eigenen Cache-Schlüssel erlaubt, schließen Sie sie aus dem Query-String aus. Am Ursprung speichert der HTTP-Cache des
  Kernels keine Seite, die mit einem Parameter angefragt wird, den er in
  `httpcache.ini [HttpCacheSettings] QueryStringParameters[]` nicht führt, sodass zufällige Query-Strings seinen
  Speicher nicht füllen können.
- Nehmen Sie keine Cookies oder Header in den Cache-Schlüssel auf, um den Edge zu "personalisieren": Persönliche Seiten
  gehören zum Ursprung, wo der rollenbewusste HTTP-Cache eine Kopie pro Rollenkombination hält.
- Mehrere Siteaccesses auf mehreren Hosts (einer pro Sprache) sind getrennte Schlüssel nach Host; mehrere Siteaccesses
  auf einem Host mit Pfadpräfix sind getrennt nach Pfad. Nichts zu konfigurieren.

## Veraltete Inhalte, während der Ursprung arbeitet oder ausfällt

- `ClientStaleWhileRevalidate=<n>` fügt `stale-while-revalidate=<n>` hinzu: Cloudflare darf sofort mit einer
  abgelaufenen Kopie antworten, während es die neue holt.
- `ClientStaleIfError=<n>` fügt `stale-if-error=<n>` hinzu: Cloudflare darf mit einer abgelaufenen Kopie antworten,
  während der Ursprung Fehler liefert oder nicht erreichbar ist.
- Keines von beiden wird mit einer `private`-Antwort gesendet, und keines reicht über das eigene Ablaufdatum einer Seite
  hinaus (`{cache_until()}`, [Zeitabhängige Inhalte cachen](../zeitabhaengige-inhalte-cachen.md)).
- **Always Online** von Cloudflare ist ein eigener Rückfall: [Cluster und Ausfallsicherheit](cluster-und-ausfallsicherheit.md#always-online-und-wartung).

## Tiered Cache und Cache Reserve

- **Tiered Cache** lässt Edge-Standorte einige übergeordnete Standorte fragen statt des Ursprungs. Schalten Sie ihn ein:
  Er senkt die Fehltreffer, die der Ursprung nach einem Leeren oder bei selten gelesenen Seiten sieht. Auf der Seite von
  Exponential ändert sich nichts; das Leeren erreicht jede Ebene.
- **Cache Reserve** hält langlebige Objekte (Bilder, Dokumente, gepackte Dateien) in dauerhaftem Speicher hinter dem
  Edge. Das passt gut zu `var/<site>/storage/`, weil ein geändertes Bild eine neue URL erhält. Das Leeren erreicht auch
  ihn. Beachten Sie die zusätzlichen Speicher- und Operationskosten des Tarifs.

## Statische Dateien, Bilder und gepackte Skripte

| Pfad | Was | Lebensdauer |
|---|---|---|
| `/design/*`, `/extension/*/design/*`, `/share/icons/*` | Stylesheets, Skripte, Bilder, Schriften des Designs | was der Ursprung sendet: unter Velocity ein Jahr (`StaticMaxAge=31536000`); unter Apache oder nginx setzen Sie sie selbst ([CDN (Hosting)](../../hilfe/hosting/leistung/cdn.md#statische-dateien-am-edge)) |
| `/var/<site>/storage/images/*` | Bild-Aliase der Inhaltsbilder | lang: die URL ändert sich, wenn das Bild aktualisiert wird |
| `/content/download/*` | hochgeladene Dateien (`ezbinaryfile`, `ezmedia`) | der Kernel beantwortet sie selbst und prüft das Leserecht; überlassen Sie sie den Headern des Ursprungs |
| `/var/<site>/cache/public/*` | gepackte Skripte und Stylesheets des ezjscore-Packers | lang: mit `ezjscore.ini [Packer] AppendLastModifiedTime=enabled` (so ausgeliefert) erhält eine geänderte Datei einen neuen Namen |

- Fügen Sie für diese Präfixe eine Cache Rule mit langer Edge-TTL hinzu, wenn der Ursprung für sie kurze
  Lebensdauern sendet.
- Machen Sie `/var/<site>/cache/` (außer `public/`), `/var/log/` oder `/settings/` niemals erreichbar; die
  mitgelieferten Rewrite-Regeln der Webserver lehnen sie bereits ab, und der Edge darf das nicht aufheben.
- Mit [R2 als Speicher-Backend](speicher-und-medien.md#r2-als-s3-dfs-backend) kommen gespeicherte Dateien über eine
  eigene Domain aus R2 und erreichen den Ursprung überhaupt nicht.

## Prüfen

```bash
# Anonymous: the second request is a HIT at the edge
curl -sI https://www.example.com/ | grep -i -E '^(cache-control|cf-cache-status|x-exp-cache|age|etag)'
curl -sI https://www.example.com/ | grep -i cf-cache-status        # HIT

# With a session or the is_logged_in cookie: never from the edge
curl -sI -H 'Cookie: is_logged_in=true' https://www.example.com/ | grep -i -E '^(cache-control|cf-cache-status)'
# cache-control: private, no-store         cf-cache-status: BYPASS (or DYNAMIC)
```

Melden Sie sich dann in einem Browser an und öffnen Sie einige Seiten: Sie müssen jedes Mal Ihr Benutzermenü zeigen.
Eine Seite, die einem angemeldeten Benutzer das anonyme Menü zeigt, bedeutet, dass ein Cookie oder ein Pfad in der
Regel fehlt.

## Verwandte Seiten

- [Die Ebenen des HTTP-Caches](../varnish/http-cache-ueberblick.md)
- [Grace und veraltete Inhalte](../varnish/grace-und-veraltete-inhalte.md)
- [Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)
- [HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md)
- [CDN (Hosting)](../../hilfe/hosting/leistung/cdn.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
