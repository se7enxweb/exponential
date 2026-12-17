---
title: usernotification.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von usernotification.ini.
keywords: Beispiele, Referenz, usernotification.ini, examples, reference
type: generated
generated: exp:help:examples
---
# usernotification.ini

Die ausgelieferten Einstellungen von `settings/usernotification.ini`: 5 Blöcke, 6 Einstellungen.

> Exponential-Konfigurationsdatei für Benutzerbenachrichtigungen.  
>
> Eine Benachrichtigung wird für einen Benutzer gespeichert und in der Glocke und der Listenseite der Administration gezeigt; jeder Typ kann außerdem per  
> E-Mail, als Browser-Hinweis oder über einen ausgehenden Kanal (Chat, SMS, Push) zugestellt werden, unten je Siteaccess gewählt.  
>
> HINWEIS: Es wird nicht empfohlen, diese Datei direkt zu bearbeiten; verwenden Sie stattdessen eine Datei in  
> settings/override oder settings/siteaccess/<name>. Eine Erweiterung  
> fügt ihre Benachrichtigungstypen in ihrer eigenen settings/usernotification.ini.append.php hinzu.  
> Geheimnisse (Transport-DSNs, die Telefonnummer des Teams) gehören in den Secrets-Override  
> der Installation und nie in eine versionierte Datei.  

| Block | Einstellungen |
|---|---|
| [Types](Types.md) | 1 |
| [Type_search.saved_matched](Type_search.saved_matched.md) | 2 |
| [Subscriptions](Subscriptions.md) | 1 |
| [Outward](Outward.md) | 2 |
| [Transports](Transports.md) | 0 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
