---
title: Sitzungen, Dateien und Caches hinter HAProxy
audience: admin, hosting, developer
summary: Was mehrere Exponential-Knoten hinter HAProxy teilen müssen, damit jeder Knoten jede Anfrage beantworten kann - Sitzungen in der Datenbank oder in Valkey/Redis (und warum dann keine Sticky Sessions nötig sind), Sticky Sessions mit einem Cookie, wenn sie doch nötig sind, gespeicherte Dateien im DFS-Cluster, Cache-Ablauf und Leerungen über Knoten hinweg, der HTTP-Cache mit SharedStateDir, Varnish, nginx-Front-Caches und Cloudflare davor, Leeren beim Veröffentlichen mit exp_proxy_purge, und dasselbe für Exponential Platform.
keywords: Sitzungen, Sitzungs-Handler, Sticky Sessions, Persistenz, gespeicherte Dateien, gemeinsamer Speicher, Cache-Ablauf, Leeren beim Veröffentlichen, sessions, ezpSessionHandlerDB, session handler, Redis, Valkey, session.save_handler, sticky sessions, cookie SERVERID, stick table, persistence, CookieAlwaysAddToHttpResponse, DFS, cluster file handler, NFS, S3, index_cluster.php, expiry.php, httpcache.ini, SharedStateDir, exphttpcache, Velocity response cache, Varnish, nginx microcache, Cloudflare, exp_proxy_purge, purge on publish, sevenx_valkey_cache, SESSION_HANDLER_ID, HTTPCACHE_PURGE_TYPE
type: guide
---
# Sitzungen, Dateien und Caches

[HAProxy-Anleitung](README.md) · Zurück: [Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md) · Weiter: [HTTP/2 und HTTP/3](http2-und-http3.md)

## Inhalt

1. [Jeder Knoten beantwortet jede Anfrage](#jeder-knoten-beantwortet-jede-anfrage)
2. [Sitzungen](#sitzungen)
3. [Wenn Sie doch Sticky Sessions wollen](#wenn-sie-doch-sticky-sessions-wollen)
4. [Gespeicherte Dateien: der DFS-Cluster](#gespeicherte-dateien-der-dfs-cluster)
5. [Caches auf jedem Knoten](#caches-auf-jedem-knoten)
6. [Caches vor den Knoten](#caches-vor-den-knoten)
7. [Leeren beim Veröffentlichen](#leeren-beim-veröffentlichen)
8. [Exponential Platform](#exponential-platform)

## Jeder Knoten beantwortet jede Anfrage

HAProxy schickt jede Anfrage an den Knoten, den seine Lastverteilung wählt. Eine Installation dahinter funktioniert
ohne Überraschungen, wenn nichts, was eine Anfrage braucht, nur auf einem Knoten liegt:

| Was | Wie geteilt | Ohne |
|---|---|---|
| Datenbank | eine Datenbank (Primary, wahlweise Replikate) | Knoten zeigen unterschiedliche Inhalte |
| Sitzungen | Datenbank oder Valkey/Redis | Benutzer werden abgemeldet, wenn sie den Knoten wechseln |
| Gespeicherte Dateien | DFS-Cluster-Datei-Handler (NFS-Mount oder S3-Bucket) | auf einem Knoten hochgeladene Bilder fehlen auf dem anderen |
| Cache-Ablauf | DFS (Cache-Dateien und `expiry.php`) oder ein gemeinsamer Valkey-Cache | ein Leeren auf einem Knoten ist auf den anderen nicht zu sehen |
| Leerungen des HTTP-Caches | `httpcache.ini SharedStateDir` auf dem gemeinsamen Datenträger | veraltete Seiten auf den Knoten, die nicht veröffentlicht haben |
| Code und Einstellungen | aus einer Quelle auf jeden Knoten ausgerollt | Anfragen verhalten sich je nach Knoten unterschiedlich |

[Mehrere Web-Knoten (Hosting)](../../hilfe/hosting/betrieb/mehrere-web-knoten.md) und der
[Clustering-Überblick](../../funktionen/6.0/clustering-ueberblick.md) beschreiben jeden Teil.

## Sitzungen

`site.ini [Session] Handler` entscheidet, wo Sitzungen liegen ([Sitzungen](../sitzungen.md)):

```ini
# settings/override/site.ini.append.php: sessions in the database, seen by every node
[Session]
Handler=ezpSessionHandlerDB
```

Oder behalten Sie den Standard-Handler (den von PHP) und lassen PHP für alle Knoten auf einen Redis- oder
Valkey-Server zeigen, im PHP-FPM-Pool jedes Knotens:

```ini
; php-fpm pool or php.ini, the same on every node (phpredis extension)
php_value[session.save_handler] = redis
php_value[session.save_path]    = "tcp://10.0.0.20:6379?database=2"
```

Mit geteilten Sitzungen sind **keine Sticky Sessions nötig**: Ein angemeldeter Redakteur kann bei jeder Anfrage einen
anderen Knoten erreichen und bleibt angemeldet. Für Redakteure ist das die bessere Wahl: Ein Knoten, der ausfällt oder
per Drain herausgenommen wird, nimmt niemandes Sitzung mit, und die Administration hält Entwürfe und Sperren ohnehin
in der Datenbank. `ezpSessionHandlerDB` erlaubt außerdem, unter **Setup > Sitzungen** Sitzungen aufzulisten und zu
entfernen.

Ein Valkey- oder Redis-Server, der Schlüssel verdrängt, wenn er voll ist, verliert Sitzungen ohne Meldung: Geben Sie
ihm genug Speicher, eine `maxmemory-policy`, die keine Sitzungsschlüssel verdrängt (oder eine eigene Datenbank oder
Instanz für Sitzungen), und beobachten Sie die Verdrängungen.

## Wenn Sie doch Sticky Sessions wollen

Wenn Sitzungen in Dateien auf jedem Knoten bleiben, muss HAProxy jeden Benutzer auf dem Knoten halten, der die Sitzung
hat. Im HTTP-Modus (TLS auf HAProxy beendet):

```haproxy
backend be_example
    mode http
    cookie SRV insert indirect nocache httponly secure
    server node1 10.0.0.11:80 check cookie n1
    server node2 10.0.0.12:80 check cookie n2
```

HAProxy fügt ein eigenes Cookie hinzu, das den Knoten nennt, und schickt wiederkehrende Benutzer dorthin. Ein Knoten,
der ausfällt oder per Drain herausgenommen wird, meldet dann seine Benutzer ab. `[Session]
CookieAlwaysAddToHttpResponse=enabled` lässt Exponential das Sitzungs-Cookie mit jeder Antwort senden, sobald eine
Sitzung läuft, für Load Balancer, die nach dem Sitzungs-Cookie selbst routen (diese Antworten sind
`Cache-Control: private`).

Im TCP-Modus (Durchreichen) sieht HAProxy keine Cookies; die einzige Persistenz dort ist nach Quelladresse
(`balance source` oder eine `stick-table` auf `src`), die alle hinter einem Firmen-Proxy oder einer Edge-Adresse von
Cloudflare zum selben Knoten schickt. Bevorzugen Sie geteilte Sitzungen.

## Gespeicherte Dateien: der DFS-Cluster

Hochgeladene Dateien, Bildvarianten und (mit DFS) Cache-Dateien liegen in `var/<site>/storage/`. Mit mehreren Knoten
verwenden Sie den DFS-Cluster-Datei-Handler: Metadaten in der Datenbank, die Dateien auf einem gemeinsamen Mount (NFS)
oder in einem S3-Bucket, eine lokale Kopie auf jedem Knoten, und `index_cluster.php` liefert gespeicherte Dateien aus
([Clustering und gemeinsamer Speicher (Hosting)](../../hilfe/hosting/betrieb/clustering-und-gemeinsamer-speicher.md)).

- Binden Sie die Freigabe auf jedem Knoten auf dieselbe Weise und unter demselben Pfad ein; die produktive Freigabe ist
  mit einem Timeout eingebunden, sodass eine hängende Freigabe Anfragen, die Dateien brauchen, scheitern lässt, statt
  PHP-Worker für immer zu blockieren.
- Auf einem Knoten erzeugte Bildvarianten sind für alle sichtbar.
- Schreib- und Leseprüfungen gehören nur dann in die Zustandsprüfung, wenn eine fehlende Freigabe den Knoten
  herausnehmen soll; die Route `health/ready` schließt den Speicher ein.

## Caches auf jedem Knoten

| Cache | Wo | Nach einem Veröffentlichen | Nach einem Deployment |
|---|---|---|---|
| View-Cache, Template-Blöcke, `expiry.php` | DFS (geteilt) oder `sevenx_valkey_cache` | durch das Veröffentlichen für alle Knoten geleert | einmal leeren |
| Kompilierte Templates, INI-Cache | lokales `var/cache/` (oder Valkey) | nicht betroffen | auf jedem Knoten leeren (`exp:velocity deploy`) |
| Rollenbewusster HTTP-Cache (`var/<site>/cache/exphttpcache`) | lokal je Knoten | Leerungszustand über `SharedStateDir` geteilt | auf jedem Knoten leeren |
| Antwort-Cache von Velocity | lokal je Knoten | folgt den Leerungen des Kernels | `exp:velocity cache clear` auf jedem Knoten |
| OPcache | je PHP-FPM oder Velocity | nicht betroffen | PHP-FPM-Reload, Velocity-Neustart |

`httpcache.ini SharedStateDir` legt den Leerungszustand des HTTP-Caches in ein Verzeichnis auf dem gemeinsamen
Datenträger; jeder Knoten sieht dann eine Leerung, die auf irgendeinem Knoten erfolgt ist
([Einstellungen in httpcache.ini](../varnish/einstellungen-in-httpcache-ini.md)).

## Caches vor den Knoten

| Schicht | Wo sie sitzt | Hinweise hinter HAProxy |
|---|---|---|
| Ein nginx-Microcache auf jedem Knoten | zwischen HAProxy und PHP | höchstens wenige Minuten; nie für Anfragen mit Sitzungs- oder Anmelde-Cookie, nie für Zustandsprüfungen |
| Varnish | zwischen HAProxy und den Knoten, oder auf jedem Knoten | ein gemeinsames Varnish ist ein Cache für alle Knoten; HAProxy schickt an Varnish, Varnish an die Knoten ([Varnish](../varnish/README.md)) |
| Cloudflare | vor HAProxy | ein Edge-Cache für alle Knoten ([Cloudflare](../cloudflare/README.md)) |
| Der eigene Cache von HAProxy (Abschnitt `cache`, `http-request cache-use`) | auf dem Load Balancer, HTTP-Modus | kleine Objekte im Speicher, kein Leeren nach Tag; höchstens für statische Dateien |

Jeder Cache muss Anfragen durchlassen, die ein Sitzungs-Cookie oder das Cookie `is_logged_in` tragen, und darf nie eine
Antwort mit `Set-Cookie`, `private` oder `no-store` speichern. Der Kernel sendet die Header, die sagen, was gespeichert
werden darf ([HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md)).

## Leeren beim Veröffentlichen

`exp_proxy_purge` wird mit jeder Installation ausgeliefert und schickt die Leerungen des Kernels an Caches außerhalb
von PHP: Varnish (`Type=varnish`, jeder Server in `Servers[]` erhält jede Anfrage), LiteSpeed und Cloudflare. Hinter
HAProxy:

- Schicken Sie Leerungen direkt an jeden Varnish-Server, nicht über HAProxy: Eine Leerung über einen Load Balancer
  erreicht nur einen Server.
- Mit einem Cache auf jedem Knoten (Varnish je Knoten) führen Sie den Cache jedes Knotens in `Servers[]` auf.
- Mit Cloudflare davor leert der Cloudflare-Treiber den Edge einmal für alle Knoten; der Knoten, auf dem veröffentlicht
  wurde, sendet ihn.
- nginx-Microcaches mit einer Lebensdauer von wenigen Minuten lässt man meist ablaufen; leeren Sie sie je Knoten, wenn
  eine Änderung sofort sichtbar sein muss.

[Einstellungen von exp_proxy_purge](../varnish/einstellungen-von-exp-proxy-purge.md) führt jede Einstellung auf.

## Exponential Platform

- **Sitzungen:** der Sitzungs-Handler von Symfony. Auf 1.0.0.x wählen ihn `SESSION_HANDLER_ID` und `SESSION_SAVE_PATH`
  (das mitgelieferte Docker-Beispiel verwendet `ezplatform.core.session.handler.native_redis` mit `tcp://<host>:6379`).
  Auf den späteren Linien verwendet `framework.session.handler_id: null` in `config/packages/framework.yaml` den
  eigenen Handler von PHP, sodass die Einstellung `session.save_handler = redis` oben gilt; die `.env` des
  DXP-Skeletons setzt `SESSION_HANDLER_ID=session.handler.native_file` und `SESSION_SAVE_PATH`, die Sie für mehrere
  Knoten auf einen gemeinsamen Speicher richten.
- **Dateien:** Die DFS-Einstellungen (`DFS_NFS_PATH` und die Variablen `DFS_DATABASE_*` auf der Nexus-Linie 1.0.0.x)
  schalten den DFS-Datei-Handler ein; jeder Knoten bindet dieselbe Freigabe ein.
- **HTTP-Cache:** `HTTPCACHE_PURGE_TYPE=local` hält den HTTP-Cache von Symfony auf jedem Knoten, und eine Leerung
  erreicht nur den Knoten, auf dem veröffentlicht wurde. Mit mehreren Knoten verwenden Sie Varnish
  (`HTTPCACHE_PURGE_TYPE=varnish`, `HTTPCACHE_PURGE_SERVER` mit jedem Varnish) und führen Varnish und HAProxy in
  `TRUSTED_PROXIES` auf.
- **Cache-Pools der Anwendung:** Ein gemeinsamer Redis- oder Valkey-Cache-Pool (`CACHE_POOL`) hält den Inhalts-Cache
  über Knoten hinweg konsistent; ein Dateisystem-Pool auf jedem Knoten sieht die Invalidierungen der anderen Knoten
  nicht.

## Verwandte Seiten

- [Mehrere Web-Knoten (Hosting)](../../hilfe/hosting/betrieb/mehrere-web-knoten.md)
- [Sitzungen](../sitzungen.md)
- [Valkey und Redis (Hosting)](../../hilfe/hosting/leistung/valkey-und-redis.md)
- [Cache-Schichten (Hosting)](../../hilfe/hosting/leistung/cache-schichten.md)
- [Mehrere Varnish-Server und Cluster](../varnish/mehrere-server-und-cluster.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
