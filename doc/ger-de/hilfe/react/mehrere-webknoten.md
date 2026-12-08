---
title: React auf mehreren Webknoten
audience: admin, hosting
category: hosting
order: 88
summary: Exponential React hinter einem Load Balancer betreiben - ein SSR-Dienst pro Knoten, überall dasselbe ssr/dist und dieselbe site.config.json, Valkey zum Teilen der API-Antworten, ein Webhook-Endpunkt pro Knoten für die Seitencaches, und wie Sie sehen, welcher Knoten geantwortet hat.
keywords: mehrere Knoten, Cluster, Load Balancer, HAProxy, Webknoten, Valkey, gemeinsamer Cache, Webhook pro Knoten, EXP_SSR_ALLOW_PUBLIC, privates Netz, X-Exp-Node, Auslieferung, ssr/dist
type: help
---
# React auf mehreren Webknoten

## Ein Dienst pro Knoten

Jeder Webknoten betreibt seinen eigenen SSR-Dienst auf seiner eigenen Loopback-Adresse, mit demselben Build und
denselben Einstellungen:

- dasselbe `extension/sevenx_themes_react/ssr/dist` (auf jeden Knoten ausliefern, dann jeden Dienst neu starten);
- dieselbe `site.config.json` (oder dieselbe Datei, die `EXP_SSR_SITE_CONFIG` nennt);
- dieselbe Umgebung, abgesehen von knotenspezifischen Werten.

Läuft der Dienst eines Knotens nicht, liefert dieser Knoten PHP; die anderen Knoten sind nicht betroffen.

## Die API-Antworten teilen

Lassen Sie jeden Dienst auf dasselbe Valkey mit demselben Präfix zeigen (`EXP_SSR_VALKEY_URL`,
`EXP_SSR_VALKEY_PREFIX`). Eine Antwort, die ein Knoten geholt hat, ist dann auf allen ein Treffer, und ein Leeren
verwirft sie überall.

## Jeden Seitencache leeren

Der Seitencache jedes Knotens ist sein eigener. Entweder:

- registrieren Sie einen Webhook-Endpunkt pro Knoten, unter einer Adresse, die der Host mit dem Cronjob-Teil
  erreichen kann: Der Dienst lauscht dann auf der privaten Adresse des Knotens (`EXP_SSR_LISTEN`) mit
  `EXP_SSR_ALLOW_PUBLIC=1`, und diese Adresse ist nach außen geschlossen; oder
- leeren Sie die anderen Knoten vom ersten aus mit `POST /_ssr/purge`.

## Welcher Knoten hat geantwortet

Lassen Sie die Vorderseite einen Header hinzufügen, der den Knoten nennt (zum Beispiel `X-Exp-Node`), und lesen Sie ihn
neben `X-Exp-Render`.

## Verwandte Seiten

- [Leeren mit dem Webhook](leeren-mit-dem-webhook.md)
- [Der API-Antwortcache und Valkey](der-api-antwortcache-und-valkey.md)
