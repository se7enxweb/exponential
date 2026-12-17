---
title: httpcache.ini [HttpCacheSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [HttpCacheSettings] in httpcache.ini: Enabled, CachedSiteAccesses, Scope, MaxAge, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, TagHeader ..."
keywords: Einstellung, httpcache.ini, HttpCacheSettings, INI, setting, Enabled, CachedSiteAccesses, Scope, MaxAge, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, TagHeader, APCu, MaxBodySize, SharedStateDir, SharedStateCacheTime, QueryStringParameters, ContentChangePurges
type: generated
generated: exp:help:examples
---
# httpcache.ini [HttpCacheSettings]

Der Block `[HttpCacheSettings]` von `settings/httpcache.ini`, mit 14 Einstellung(en).

Bearbeiten Sie `settings/httpcache.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/httpcache.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/httpcache.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/httpcache.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> enabled oder disabled. Der frühe Ausstieg und Velocity liefern nur aus, was existiert, und  
> solange dies disabled ist, wird nichts gespeichert.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=disabled
*/ ?>
```

## CachedSiteAccesses

> Siteaccesses, deren Seiten gecacht werden. Erkannt über den Host, über die URI (URIMatchType  
> element oder map) oder über Host und URI (host\_uri); ein Siteaccess, der über eine andere  
> Regel gefunden wird (port, servervar, index, die Typen text und regexp), wird nie früh  
> ausgeliefert, weil sich das nicht wissen lässt, bevor der Kernel startet.  

Standard: eine Liste mit 1: `site`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
# ein leeres "CachedSiteAccesses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
CachedSiteAccesses[]
CachedSiteAccesses[]=site
*/ ?>
```

## Scope

> Wer im Cache gespeichert und aus ihm beantwortet wird.  
>   all       - jeder Besucher, jeder in seinem Berechtigungskontext: anonyme  
>               Besucher teilen eine Kopie einer Seite, angemeldete Benutzer mit  
>               denselben Rollen teilen eine andere (der Standard, das Verhalten vor  
>               dieser Einstellung)  
>   anonymous - nur Besucher, die nicht angemeldet sind. Ein angemeldeter Besucher (das  
>               Cookie is\_logged\_in oder eine Sitzung eines angemeldeten Benutzers) wird  
>               nie aus dem Cache beantwortet, und nichts, was für ihn gerendert wurde, wird  
>               gespeichert, unabhängig von cache\_ttl der Seite; solche Seiten gehen mit  
>               Cache-Control: private, no-store hinaus. Für Websites, deren Seiten  
>               die eigenen Daten des Mitglieds zeigen (ein Kopfbereich mit seinem Namen, Abstimmungsknöpfe),  
>               die Mitglieder einer Rolle sonst voneinander sehen würden.  
> Purges, Ablauf und das Vary: Accept-Encoding, Cookie einer Antwort sind in  
> beiden gleich.  

Standard: `all`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Scope=all
*/ ?>
```

## MaxAge

> Sekunden, die eine gecachte Seite höchstens ausgeliefert werden darf, auch wenn nichts sie gelöscht hat.  

Standard: `3600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
MaxAge=3600
*/ ?>
```

## StaleWhileRevalidate

> Sekunden, die eine abgelaufene (nicht gelöschte) Seite noch ausgeliefert werden darf, als STALE markiert, während  
> eine Anfrage sie neu rendert. 0 liefert nichts Abgelaufenes aus.  

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
StaleWhileRevalidate=60
*/ ?>
```

## ClientStaleWhileRevalidate

> Für den Browser und jeden Cache vor dem Server (ein CDN, ein Proxy, der  
> sie beachtet): Sekunden, die dem öffentlichen Cache-Control einer Antwort an einen  
> anonymen Besucher als stale-while-revalidate=<n> und stale-if-error=<n> hinzugefügt werden. Ein solcher  
> Cache darf sofort mit seiner abgelaufenen Kopie antworten, während er die neue im  
> Hintergrund holt oder während dieser Server ausfällt. Nie mit einer privaten Antwort gesendet  
> (angemeldete Besucher, Sitzungen) und nie über den eigenen Ablauf einer Seite hinaus  
> ({cache\_until()}). Ein Purge hier erreicht keine Kopie, die ein Browser oder CDN schon  
> hält, wie bei max-age. 0 sendet nichts (der Standard).  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
ClientStaleWhileRevalidate=0
*/ ?>
```

## ClientStaleIfError

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
ClientStaleIfError=0
*/ ?>
```

## TagHeader

> Die Purge-Tags jeder Seite (ihre Knoten, Objekte und Layouts) in einem Antwort-  
> Header, für einen purgenden Proxy davor, der sie liest, oder um sie beim  
> Debuggen zu sehen: xkey (Varnish-xkey-vmod), Surrogate-Key (Fastly), Cache-Tag  
> (Cloudflare, kommagetrennt, wie es verlangt; sonst Leerzeichen) oder ein anderer  
> Header-Name. disabled (der Standard) sendet keinen:  
> Die Tags nennen interne IDs, daher soll sie sonst kein Besucher sehen.  
> ProxyHeaders=enabled, die Einstellung vor dieser, bedeutet weiterhin xkey.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
TagHeader=disabled
*/ ?>
```

## APCu

> Häufig genutzte Einträge in APCu vor den Dateien halten (wenn APCu nutzbar ist).  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
APCu=enabled
*/ ?>
```

## MaxBodySize

> Größter Seiteninhalt in Bytes, der gespeichert wird.  

Standard: `2097152`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
MaxBodySize=2097152
*/ ?>
```

## SharedStateDir

> Mehrere Webserver (ein Cluster): Jeder Server behält seine eigenen gecachten Seiten, und  
> ein Purge muss alle erreichen. Jeder Purge wird dann auch in eine Zustands-  
> datei geschrieben, die alle Server sehen, und jeder Lookup liest sie ebenfalls.  
>   (empty) - mit dem DFS-Cluster-Dateihandler (file.ini \[ClusteringSettings\]  
>             FileHandler=eZDFSFileHandler) der Ordner exphttpcache auf seinem  
>             gemeinsamen Datenträger (\[eZDFSClusteringSettings\] MountPointPath); auf einem  
>             Server ändert sich nichts (der Standard)  
>   <path>  - dieser Ordner (absolut oder relativ zur Installation), auf einem  
>             Datenträger, den jeder Server einbindet  
>   disabled - nie: die Purges jedes Servers bleiben seine eigenen  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
SharedStateDir=
*/ ?>
```

## SharedStateCacheTime

> Sekunden, die jeder Server den gemeinsamen Zustand (SharedStateDir) in APCu behält, bevor  
> er die Datei erneut liest. Ein gemeinsamer Datenträger über das Netzwerk kostet jeden Lookup  
> einen Roundtrip, und ein langsamer oder hängender Datenträger hält jede Seite auf; mit einer Cache-  
> Zeit liest eine Anfrage je Server die Datei, wenn sie fällig ist, während die anderen  
> mit dem zuletzt gelesenen Zustand antworten. Ein auf einem anderen Server ausgeführter Purge erreicht diesen  
> innerhalb dieser Zeit; ein auf diesem Server ausgeführter Purge gilt hier sofort.  
> 0 liest die Datei bei jedem Lookup. Braucht APCu=enabled und APCu in PHP.  

Standard: `2`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
SharedStateCacheTime=2
*/ ?>
```

## QueryStringParameters

> Query-Parameter, die eine gecachte Seite tragen darf. Eine Anfrage mit einem anderen  
> Parameter wird nicht gecacht (jede zufällige Query-Zeichenkette würde einen Eintrag hinzufügen).  
> Exponential übergibt View-Parameter im Pfad, /(offset)/10.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
# ein leeres "QueryStringParameters[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
QueryStringParameters[]
*/ ?>
```

## ContentChangePurges

> Was eine Inhaltsänderung löscht. Eine ganze Seite enthält auch, was der View-Cache  
> nie enthielt (die Menüs des Pagelayouts, Layout-Blöcke, die Abfragen ausführen), und die  
> Tags einer Änderung können all das noch nicht benennen.  
>   all  - jede gecachte Seite (sicher; der Standard)  
>   tags - nur Seiten, die mit den geänderten Objekten, ihren Knoten und Elternknoten getaggt sind,  
>          und Seiten mit Layout-Blöcken, die Abfragen ausführen (ihre Einträge sind getaggt)  
> Änderungen im Layout-Editor löschen immer jede Seite.  

Standard: `all`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
ContentChangePurges=all
*/ ?>
```

## Siehe auch

- [Alle Blöcke von httpcache.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/httpcache.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
