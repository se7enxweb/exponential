---
title: Der öffentliche Leseschlüssel für den SSR-Dienst
audience: admin, hosting
category: hosting
order: 83
summary: Dem SSR-Dienst mit einem öffentlichen Leseschlüssel ein eigenes Ratenlimit geben - exp:graphql:public-key mit Probelauf, Anwenden, Auflisten und Widerrufen - ihn in EXP_SSR_API_KEY eintragen, und ihn gegen den API-Antwortcache abwägen, den er umgeht.
keywords: öffentlicher Leseschlüssel, exp:graphql:public-key, EXP_SSR_API_KEY, Ratenlimit, RateLimitPublicKey, graphql.ini, nur lesend, expk_, --apply, --list, --revoke, --new, --days, bypassed, API-Antwortcache
type: help
---
# Der öffentliche Leseschlüssel für den SSR-Dienst

Die API begrenzt anonyme Anfragen pro IP-Adresse. Alle Anfragen des Dienstes kommen vom Server selbst; eine gut
besuchte Site kann dieses Limit erreichen. Ein **öffentlicher Leseschlüssel** gibt dem Dienst ein eigenes Limit
(`RateLimitPublicKey` in `graphql.ini`).

## Den Schlüssel anlegen

```bash
./console exp:graphql:public-key --siteaccess=react                 # was angelegt würde
./console exp:graphql:public-key --siteaccess=react --apply         # anlegen; das Token wird einmal gezeigt
./console exp:graphql:public-key --list
./console exp:graphql:public-key --revoke=expk_4f2a9c1d7e3b --apply
```

Der Befehl legt eine nur lesende Rolle, Gruppe und einen Benutzer an, beschränkt auf die genannten Siteaccesses.
`--new` legt einen zweiten Schlüssel an, obwohl schon einer existiert, `--days` setzt seine Laufzeit.

## Dem Dienst übergeben

```bash
# /etc/exp-react-ssr/<Site-Benutzer>.env, oder die Dienstumgebung in vcc
EXP_SSR_API_KEY=expk_...
```

Starten Sie den Dienst neu. Halten Sie das Token aus Repositories heraus und legen Sie es nie in das Browser-Bundle.

## Vorher abwägen

Anfragen mit Schlüssel werden **nicht** aus dem API-Antwortcache bedient (sie erscheinen als `bypassed` in
`/_ssr/health`). Mit Webhook und Valkey hält der Antwortcache allein den Dienst meist weit unter dem anonymen Limit.
Sehen Sie sich die Zähler an, bevor Sie einen Schlüssel hinzufügen.

## Verwandte Seiten

- [Der API-Antwortcache und Valkey](der-api-antwortcache-und-valkey.md)
- [Sicherheit des SSR-Dienstes](sicherheit-des-ssr-dienstes.md)
