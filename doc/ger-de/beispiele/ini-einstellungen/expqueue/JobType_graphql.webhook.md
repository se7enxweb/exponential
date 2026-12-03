---
title: expqueue.ini [JobType_graphql.webhook]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [JobType_graphql.webhook] in expqueue.ini: Handler, Class, Timeout, Description"
keywords: Einstellung, expqueue.ini, JobType_graphql.webhook, INI, setting, Handler, Class, Timeout, Description
type: generated
generated: exp:help:examples
---
# expqueue.ini [JobType_graphql.webhook]

Der Block `[JobType_graphql.webhook]` von `settings/expqueue.ini`, mit 4 Einstellung(en).

> GraphQL-Webhooks (graphql.ini \[GraphQLWebhook\_<name>\] Delivery=queue): ein Job je Zustellung eines Ereignisses an  
> einen Endpunkt, gesendet und signiert wie über den Postausgang; die Warteschlange versucht ihn frühestens nach dem  
> Backoff des Endpunkts erneut, höchstens MaxAttempts-mal (graphql.ini \[GraphQLWebhooks\]), dann kommt der Job in den  
> Dead Letter.  

Bearbeiten Sie `settings/expqueue.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/expqueue.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/expqueue.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/expqueue.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Handler

Standard: `expGraphQLWebhookQueueHandler`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_graphql.webhook]
Handler=expGraphQLWebhookQueueHandler
*/ ?>
```

## Class

Standard: `editorial`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_graphql.webhook]
Class=editorial
*/ ?>
```

## Timeout

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_graphql.webhook]
Timeout=60
*/ ?>
```

## Description

Standard: `Delivers an event of the GraphQL API to a webhook end point`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_graphql.webhook]
Description=Delivers an event of the GraphQL API to a webhook end point
*/ ?>
```

## Siehe auch

- [Alle Blöcke von expqueue.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/expqueue.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
