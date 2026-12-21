---
title: Caching und Leeren mit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Wie die Multi-Kernel Bridge aus vielen Kerneln einen Cache macht - Cache-Tags, gesammelt von jedem Upstream (Cache-Tag, Surrogate-Key, xkey, X-Cache-Tags) und je Instanz mit Namensraum versehen, ein einziges Leeren für den Plattform-Cache, Varnish, Velocity und Cloudflare mit exponential:kernel:cache:purge, signierte CloudEvents fremder Kernel, die ihre eigenen Seiten ungültig machen, der Tag-Index für URL-basierte Ebenen und die Grenzen.
keywords: Cache, Cache-Tags, Namensraum, leeren, ein Leeren, Antwort-Cache, Leeren nach Tag, Leeren nach URL, Tag-Index, cache, cache tags, Cache-Tag, Surrogate-Key, xkey, X-Cache-Tags, namespaced tags, <instance>.<tag>, purge, one purge, exponential:kernel:cache:purge, Varnish, xkey-purge, Velocity, response cache, Cloudflare, tag purge, URL purge, FOSHttpCache, purge client, CloudEvents, com.exponential.mkb.cache.invalidate, X-Exp-Mkb-Signature, HMAC-SHA256, webhook, /_exp_mkb/events, tag index, max_tags
type: guide
---
# Caching und Leeren

[MKB-Anleitung](README.md) · Zurück: [Identität](identitaet.md) · Weiter: [Sicherheit](sicherheit.md)

Eine Seite eines fremden Kernels wird wie eine Seite der Plattform gecacht: vom HTTP-Cache der Plattform, von Varnish,
vom Antwort-Cache von Velocity oder von Cloudflare. Die Bridge macht daraus einen Cache: Sie sammelt die Cache-Tags
jedes Kernels, hält sie je Instanz getrennt und leert jede Ebene auf einmal.

## Cache-Tags von jedem Kernel

Wenn eine Antwort den Proxy passiert, sammelt die Bridge die Cache-Tags, die der Upstream in einem der üblichen Header
gesendet hat (`Cache-Tag`, `Surrogate-Key`, `xkey`, `X-Cache-Tags`), und versieht jedes mit dem Instanznamen als
Namensraum: Das Tag `post-42` der Instanz `blog` wird zu `blog.post-42`. Tags zweier Kernel können nie kollidieren, und
ein Leeren für eine Instanz leert nie die Seiten einer anderen.

Die Tags werden an den Response-Tagger der Plattform (FOSHttpCache) übergeben, wenn er installiert ist, sonst in den
Header aus `cache.tag_header` (Standard `xkey`) geschrieben. `cache.max_tags` (Standard 100) und
`cache.max_header_bytes` (Standard 4096) halten den Header innerhalb dessen, was die vorgelagerten Caches annehmen.

## Ein einziges Leeren

```bash
bin/console exponential:kernel:cache:purge blog --tag=post-42
bin/console exponential:kernel:cache:purge shop --tag=product-7 --tag=category-3 --format=json
```

Ein Leeren geht an jede konfigurierte Ebene, mit einer Logzeile je Ebene und der Korrelations-ID. Ein Tag verlässt den
Tag-Index erst, wenn jede Ebene erfolgreich war.

```yaml
exponential_multi_kernel:
    purge:
        platform: true                       # der eigene Purge-Client der Plattform (oder FOSHttpCache), sofern vorhanden
        varnish:
            servers: ['http://127.0.0.1:6081']
            method: PURGE
            header: xkey-purge
        velocity:
            panel: 'http://127.0.0.1:8080'   # das Control Panel von Velocity
            password: '%env(EXP_MKB_VELOCITY_PANEL_PASSWORD)%'
        cloudflare:
            zone: '%env(EXP_MKB_CF_ZONE)%'
            token: '%env(EXP_MKB_CF_TOKEN)%'
            tag_purge: true                  # false: die URLs leeren, die der Tag-Index kennt (Tarife ohne Leeren nach Tag)
        index_ttl: 86400
```

| Ebene | Wie sie geleert wird |
|---|---|
| Plattform | Ihr eigener Purge-Client, derselbe, den die Plattform beim Veröffentlichen verwendet |
| Varnish | Nach xkey (Header `xkey-purge`) |
| Velocity | Nach URL, über die Purge-API des Control Panels; die Ebene meldet sich mit dem Passwort des Panels an, und erneut, wenn die Sitzung abläuft |
| Cloudflare | Nach Tag (`tag_purge: true`) oder nach URL, 30 URLs je Aufruf |

Für die Ebenen, die nach URL leeren, führt die Bridge einen Tag-Index: welche URLs welches Tag trugen, geschrieben,
während getaggte Upstream-Seiten durchlaufen, und für `index_ttl` Sekunden aufbewahrt.

## Ungültigmachen durch den fremden Kernel

Eine fremde Anwendung weiß am besten, wann sich ihre eigenen Seiten ändern. Sie kann die Plattform bitten, sie zu
leeren, indem sie ein signiertes CloudEvent (Spezifikation 1.0, Typ `com.exponential.mkb.cache.invalidate`) an
`/_exp_mkb/events/<instance>` sendet:

- signiert mit dem `webhook.secret` der Instanz (eine Umgebungsreferenz) im Header
  `X-Exp-Mkb-Signature: t=<unix time>,v1=<hex HMAC-SHA256 over "<time>.<body>">`;
- höchstens `webhooks.max_age` Sekunden alt (Standard 300);
- Event-IDs werden prozessübergreifend gemerkt, sodass eine Wiederholung zurückgewiesen wird.

Die Antworten: 401 bei fehlender oder falscher Signatur, 202, wenn das Leeren angenommen wurde, 409 bei einem
wiederholten Event. Die Tags im Event erhalten den Namensraum der Instanz, sodass ein Upstream nur seine eigenen Seiten
leeren kann. Derselbe Endpunkt nimmt die Events `com.exponential.mkb.summary.upsert` und `.delete` der gemeinsamen Ebene
an.

```yaml
exponential_multi_kernel:
    instances:
        blog:
            webhook:
                secret: '%env(EXP_MKB_WEBHOOK_BLOG)%'
```

## Was nachgewiesen wurde

Varnish 7.6 mit xkey: Ein Leeren eines Tags machte diese Seite zu einem MISS und ließ die anderen ein HIT. Ein
signiertes Event eines Upstreams: 202, Plattform- und Varnish-Ebene beide geleert; dasselbe Event noch einmal: 409.
Velocity: ein Leeren über den Dispatcher, die nächste Anfrage ein MISS mit neu gerenderter Seite, die darauf folgende
ein HIT. Die Aufrufe zum Leeren nach Tag und nach URL bei Cloudflare sind auf API-Ebene abgedeckt. Der eigene
Cache-Eintrag der Plattform-Ebene wurde nach dem Leeren zu einem MISS.

Siehe auch: [Exponential als Ziel](exponential-als-ziel.md#cache-tags-und-leeren) · [Antwort-Cache von Velocity](../../funktionen/6.0/velocity-antwort-cache.md) ·
[Cloudflare leeren](../cloudflare/leeren.md)
