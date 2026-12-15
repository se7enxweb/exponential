---
title: nginx-Microcache als Alternative zu Varnish
audience: admin, hosting
summary: Wann ein kurzlebiger Proxy-Cache von nginx (ein Microcache) statt Varnish genügt - die nginx-Konfiguration mit Umgehung bei Sitzung und is_logged_in, proxy_cache_use_stale und Aktualisierung im Hintergrund, Leeren mit dem nginx-Treiber von exp_proxy_purge (Mode=purge, refresh oder command) und was er im Vergleich zu Varnish mit xkey nicht kann.
keywords: nginx, Microcache, proxy_cache, proxy_cache_path, proxy_cache_key, proxy_cache_bypass, proxy_no_cache, proxy_cache_use_stale, proxy_cache_background_update, proxy_cache_lock, fastcgi_cache, ngx_cache_purge, proxy_cache_purge, exp_proxy_purge, Driver_nginx, Mode=purge, Mode=refresh, Mode=command, RefreshHeader, X-Exp-Refresh, PurgeLocation, is_logged_in, eZSESSID, microcache
type: guide
---
# nginx-Microcache statt Varnish

[Varnish-Anleitung](README.md) · Zurück: [Velocity und Varnish](velocity-und-varnish.md) · Weiter: [Cloudflare vor Varnish](cloudflare-vor-varnish.md)

Ein Microcache hält Seiten für Sekunden bis wenige Minuten in dem nginx, der TLS ohnehin terminiert. Er braucht keinen
weiteren Dienst und fängt Lastspitzen gut ab. Er verschlüsselt nur nach URL, kann also nicht nach Tag leeren.

## Inhalt

1. [Wann er genügt](#wann-er-genügt)
2. [Die Konfiguration](#die-konfiguration)
3. [Ihn leeren](#ihn-leeren)
4. [Grenzen](#grenzen)

## Wann er genügt

- Ein Server, nginx vor PHP-FPM oder Velocity, und Spitzen im anonymen Verkehr (ein Newsletter, ein Crawler).
- Lebensdauern von 30 bis 120 Sekunden sind vertretbar, oder Leerungen nach URL sind es.
- Ein gemeinsamer Cache über mehrere Rechner wird nicht gebraucht.

Wählen Sie Varnish, wenn Sie Tag-Leerungen, lange Lebensdauern mit genauen Leerungen, Grace bei Ausfällen oder einen
Cache für mehrere Webserver brauchen.

## Die Konfiguration

```nginx
proxy_cache_path /var/cache/nginx/microcache levels=1:2 keys_zone=microcache:50m max_size=1g inactive=10m use_temp_path=off;

map $http_cookie $exp_personal {
    default 0;
    "~*(^|;\s*)(eZSESSID[^=]*|PHPSESSID|is_logged_in)=[^;]" 1;
}
map $request_method $exp_not_get { default 1; GET 0; HEAD 0; }
map $request_uri $exp_module_view {
    default 0;
    "~^(/[a-z0-9_-]+)?/(user|shop|content/(edit|action|versionview|download)|notification|ezjscore/call)(/|\?|$)" 1;
}

server {
    listen 443 ssl;
    http2 on;
    server_name www.example.com;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;

        proxy_cache microcache;
        proxy_cache_key "$scheme://$host$request_uri";
        proxy_cache_bypass $exp_personal $exp_not_get $exp_module_view;
        proxy_no_cache     $exp_personal $exp_not_get $exp_module_view;
        proxy_cache_valid 200 60s;
        proxy_cache_use_stale updating error timeout http_500 http_502 http_503 http_504;
        proxy_cache_background_update on;
        proxy_cache_lock on;
        proxy_hide_header xkey;
        proxy_hide_header X-Exp-Cache;
        add_header X-Micro-Cache $upstream_cache_status always;
    }
}
```

- nginx beachtet das `Cache-Control` des Backends: `private`, `no-store` und `no-cache` werden nicht gespeichert, und
  Antworten mit `Set-Cookie` ebenfalls nicht. `proxy_cache_valid` gilt nur, wenn das Backend keine Lebensdauer sendet.
- `proxy_cache_use_stale updating` mit `proxy_cache_background_update on` ist die Grace von nginx: Eine abgelaufene
  Kopie wird ausgeliefert, während eine Anfrage sie erneuert.
- Mit PHP-FPM direkt (ohne Proxy) funktioniert dasselbe mit `fastcgi_cache`, `fastcgi_cache_key`,
  `fastcgi_cache_bypass` und `fastcgi_no_cache`.

## Ihn leeren

Der nginx-Treiber von `exp_proxy_purge` leert die geänderten URLs (Tags werden ignoriert):

| `Mode` | Braucht | Einstellung |
|---|---|---|
| `purge` | das Modul `ngx_cache_purge`, eine Purge-Location, die nur dem leerenden Host erlaubt ist | `PurgeMethod=GET`, `PurgeLocation=/purge` |
| `refresh` | Standard-nginx: `proxy_cache_bypass` auf einen Header von einer vertrauenswürdigen Adresse | `RefreshHeader=X-Exp-Refresh` |
| `command` | ein lokales Werkzeug, das Cache-Dateien entfernt (läuft im Cron-Teil, nie in einer Web-Anfrage) | `Command=...`, `AllCommand=...` |

Für `refresh` gehört dies in den `http`-Block, und `$exp_refresh` in `proxy_cache_bypass` der `location`:

```nginx
geo $exp_refresh_allowed { default 0; 127.0.0.1 1; }
map "$exp_refresh_allowed:$http_x_exp_refresh" $exp_refresh { default 0; "1:1" 1; }
```

```ini
[Driver_nginx]
Type=nginx
Mode=refresh
Servers[]
Servers[]=http://127.0.0.1
RefreshHeader=X-Exp-Refresh
```

Der Schlüssel in einer `proxy_cache_purge`-Location muss derselbe Ausdruck wie `proxy_cache_key` sein, sonst passt
nichts.

## Grenzen

- Keine Tags: Eine Änderung, die auf vielen Seiten erscheint (ein Menü, eine Liste), leert nur die URLs der geänderten
  Knoten; der Rest wartet auf die Lebensdauer. Halten Sie die Lebensdauern kurz.
- Eine Kopie je Schlüssel: Ein Schlüssel mit mehr als der URL (eine Geräteklasse) braucht eine Leerung je Variante.
- Jeder Server hat seinen eigenen Cache.

## Verwandte Seiten

- [nginx mit PHP-FPM (Hosting)](../../hilfe/hosting/server/nginx-mit-php-fpm.md)
- [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md)
- [Seiten-Caching mit LiteSpeed](../seiten-cache-mit-litespeed.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
