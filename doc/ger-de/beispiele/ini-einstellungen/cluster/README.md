---
title: cluster.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von cluster.ini.
keywords: Beispiele, Referenz, cluster.ini, examples, reference
type: generated
generated: exp:help:examples
---
# cluster.ini

Die ausgelieferten Einstellungen von `settings/cluster.ini`: 1 Blöcke, 8 Einstellungen.

> Exponential-Konfigurationsdatei.  
>
> HINWEIS: Es wird nicht empfohlen, diese Datei direkt zu bearbeiten; legen Sie stattdessen  
>       eine Datei in override an, um die Werte zu setzen,  
>       die Ihre Website braucht. Legen Sie entweder  
>       eine Datei settings/override/cluster.ini.append oder  
>       settings/override/cluster.ini.append.php an, für mehr Sicherheit  
>       im Modus ohne virtuellen Host (die .php-Datei ist eventuell schon vorhanden  
>       und kann dafür verwendet werden).  
>
> Die Hosts, die diese Installation bedienen, für die Konsolenbefehle, die  
> auf ihnen über ssh laufen: exp:host:run, exp:cluster:run, exp:cluster:cache,  
> exp:cluster:deploy, exp:cluster:status und exp:cluster:hosts  
> (doc/eng-us/features/6.0/cluster-host-commands.md).  
>
> Kein Geheimnis gehört hierher. Die Befehle rufen das ssh des Systems mit  
> BatchMode=yes auf: Die Schlüssel kommen aus dem ssh-Agenten oder ~/.ssh/config des Benutzers,  
> der den Befehl ausführt, und ein Host, der nach einem Passwort fragen würde, schlägt stattdessen fehl.  

| Block | Einstellungen |
|---|---|
| [ClusterSettings](ClusterSettings.md) | 8 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/cluster.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
