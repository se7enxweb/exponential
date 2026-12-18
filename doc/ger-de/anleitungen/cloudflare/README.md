---
title: Cloudflare mit Exponential
audience: admin, hosting, developer
summary: Die vollständige Anleitung für eine Exponential-6.x-Website hinter Cloudflare - was Cloudflare für sie tun kann, welche Seite Sie für welches Ziel lesen und wie die Teile zusammenpassen - DNS und TLS, Edge-Caching ohne Varnish, Leeren mit exp_proxy_purge, Sicherheitsregeln, R2 und Medien, Headless-Frontends am Edge, Lastverteilung und Betrieb.
keywords: Cloudflare, CDN, Edge, Proxy, DNS, SSL/TLS, Full (strict), Cache-Regeln, leeren, exp_proxy_purge, WAF, Rate Limiting, Turnstile, Zero Trust, Access, Tunnel, R2, Images, Stream, Workers, Pages, Load Balancing, Logpush, API-Token, Übersicht der Anleitung, cache rules, purge, API token, guide index
type: guide
---
# Cloudflare mit Exponential

Diese Anleitung ist für Administratoren, Hoster und Entwickler, die eine Exponential-6.x-Website hinter
**Cloudflare** stellen oder mehr von Cloudflare nutzen möchten als seinen Cache. Jede Seite geht von dem aus, was
Exponential bereits hat (Einstellungen, Erweiterungen, Konsolenbefehle), und zeigt, welche Cloudflare-Funktion dazu
passt, wo sich beide treffen und was Sie prüfen sollten.

[Anleitungen](../README.md) · Verwandt: [Cloudflare vor Varnish](../varnish/cloudflare-vor-varnish.md) ·
[CDN (Hosting)](../../hilfe/hosting/leistung/cdn.md) · [Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)

```
visitor --> Cloudflare (DNS, TLS, WAF, cache, Workers) --> origin: Apache / nginx / Velocity --> Exponential
```

## Kurz gesagt

- **Das Minimum:** DNS über Cloudflare als Proxy, SSL/TLS-Modus **Full (strict)**, die Adressbereiche von Cloudflare in
  `site.ini [HTTPHeaderSettings] TrustedProxies[]` (oder im Real-IP-Modul des Webservers) und der Ursprung für alle
  anderen geschlossen. [DNS, Proxy und SSL/TLS](dns-proxy-und-tls.md).
- **Seiten am Edge:** Cloudflare speichert HTML nur, wenn eine Cache Rule es sagt. Die Regel muss jede Anfrage umgehen,
  die ein Sitzungs-Cookie oder das Cookie `is_logged_in` trägt. [Seiten am Edge cachen](seiten-am-edge-cachen.md).
- **Leeren:** Die Erweiterung `exp_proxy_purge`, die mit jeder Installation ausgeliefert wird, hat einen
  Cloudflare-Treiber (`Type=cloudflare`): URLs mit jedem Tarif, Cache-Tags, Präfixe oder die ganze Zone, wo der Tarif es
  erlaubt. [Cloudflare beim Veröffentlichen leeren](leeren.md).
- **Sicherheit:** WAF- und Rate-Limiting-Regeln für die Anmeldung, die Administration, die API, die Suche und den
  Sprachwechsel; Access oder Tunnel vor der Administration. [Sicherheit](sicherheit.md).
- **Was nicht eingebaut ist:** Exponential hat keinen Datentyp für Cloudflare Turnstile, keine Anbindung an Cloudflare
  Images oder Stream und keinen eigenen Workers-Code. Die Seiten sagen, wo ein Template, ein Worker oder Ihr eigener
  Code diesen Platz füllt.

## Welche Seite für welches Ziel

| Ihr Ziel | Lesen Sie | Zeit |
|---|---|---|
| Die Website sicher hinter Cloudflare stellen, mit der echten Adresse des Besuchers und HTTPS durchgehend | [DNS, Proxy und SSL/TLS](dns-proxy-und-tls.md) | 20 Minuten |
| Anonyme Seiten, statische Dateien und Bilder vom Edge ausliefern, ohne Varnish | [Seiten am Edge cachen](seiten-am-edge-cachen.md) | 20 Minuten |
| Eine Änderung am Edge sehen, sobald ein Redakteur veröffentlicht | [Cloudflare beim Veröffentlichen leeren](leeren.md) | 15 Minuten |
| Bots, Brute Force und Crawl-Stürme von PHP fernhalten; die Administration schützen | [Sicherheit](sicherheit.md) | 30 Minuten |
| Dateien in R2 speichern, Bilder skalieren, Videos ausliefern | [Speicher und Medien](speicher-und-medien.md) | 20 Minuten |
| Ein Headless-Frontend oder eine App über Cloudflare gegen die Inhalts-API betreiben | [Headless und Edge](headless-und-edge.md) | 20 Minuten |
| Verkehr auf mehrere Exponential-Knoten verteilen und den Ausfall eines Knotens überstehen; DNS für ausgehende Mail | [Cluster und Ausfallsicherheit](cluster-und-ausfallsicherheit.md) | 20 Minuten |
| API-Tokens, Logs, Analysen und die Checkliste vor dem Go-Live | [Betrieb und Checkliste](betrieb-und-checkliste.md) | 15 Minuten |
| Cloudflare **und** Varnish, zwei Caches hintereinander | [Cloudflare vor Varnish](../varnish/cloudflare-vor-varnish.md) | 10 Minuten |

## Was Cloudflare für eine Exponential-Website tun kann

| Cloudflare-Funktion | Was sie für Exponential tut | Die Seite von Exponential |
|---|---|---|
| DNS und der Proxy | verbirgt die Adresse des Ursprungs, beendet TLS am Edge, HTTP/2 und HTTP/3 zu den Besuchern | `TrustedProxies[]`, `ClientIpByCustomHTTPHeader` |
| Cache (Cache Rules, Tiered Cache, Cache Reserve) | beantwortet anonyme Besucher und statische Dateien ohne den Ursprung | `Cache-Control`, `ETag`, `Vary` des Kernels; `httpcache.ini` |
| Purge-API | entfernt geänderte Seiten am Edge | `exp_proxy_purge` mit `Type=cloudflare` |
| WAF, Rate Limiting, Bot-Verwaltung | hält Angriffe und Crawl-Stürme auf, bevor sie PHP erreichen | der Request Shield (`exp_request_shield`) arbeitet dahinter mit der Adresse des Besuchers |
| Access, Tunnel, mTLS | die Administration und die API nur für die richtigen Personen und Clients; keine offenen Ports | Admin-Siteaccess, OAuth und API-Schlüssel entscheiden weiter über die Rechte |
| R2 | Objektspeicher für gespeicherte Dateien | das S3-DFS-Backend (`expDFSFileHandlerS3Backend`) |
| Workers, Pages, KV | Frontends und Logik am Edge | die Inhalts-API, GraphQL, CORS-Einstellungen, statisches Veröffentlichen in ein Git-Repository |
| Load Balancing | Verkehr mit Zustandsprüfungen über mehrere Knoten | die Zustandsrouten der Inhalts-API, Cluster-Befehle |
| Logs, Analysen | wer was angefragt hat, was der Edge geantwortet hat | `X-Exp-Cache`, die Purge-Tags des Kernels, das Log des Shields |

## Tarife und Grenzen

Manche Funktionen hängen vom Cloudflare-Tarif der Zone ab (Leeren nach Tag oder Präfix, manche Optionen für Bots und
Rate Limiting, Load Balancing, Argo, Logpush, Cache Reserve). Cloudflare ändert Tarife und Grenzen oft, deshalb
wiederholt diese Anleitung sie nicht: Prüfen Sie den Tarif der Zone im Dashboard und in der Dokumentation von
Cloudflare, bevor Sie sich auf eine Funktion verlassen. Jede Einstellung auf der Seite von Exponential funktioniert mit
jedem Tarif gleich.

## Konventionen auf diesen Seiten

- `www.example.com` ist die Website, `admin.example.com` ein Host der Administration, `203.0.113.10` der Ursprung.
- Einstellungen gehören nach `settings/override/<datei>.ini.append.php`, sofern eine Seite nichts anderes sagt; führen
  Sie nach einer Änderung `./console exp:velocity deploy` aus (oder leeren Sie den INI-Cache und laden Sie PHP-FPM neu).
- Bezeichnungen aus dem Dashboard von Cloudflare stehen so, wie Cloudflare sie zeigt ("Cache Rules", "Full (strict)").
- Kein Token, keine Zonen-ID und keine Konto-ID gehören in eine Einstellungsdatei oder ein Repository: Tokens liegen in
  Dateien mit dem Modus `0600` oder im Geheimnisspeicher des Kernels.

## Verwandte Seiten

- [HAProxy vor Exponential](../haproxy/README.md)
- [Varnish vor Exponential](../varnish/README.md)
- [LiteSpeed Cache vor Exponential](../litespeed/README.md)
- [Serverless betreiben](../serverless/README.md)
- [HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md)
- [Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)
- [Der Request Shield](../request-shield.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
