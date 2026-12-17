---
title: cluster.ini [ClusterSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ClusterSettings] in cluster.ini: HostList, DefaultPhp, ConnectTimeout, Timeout, Mode, AllowRootUser, SshOptions, LogFile"
keywords: Einstellung, cluster.ini, ClusterSettings, INI, setting, HostList, DefaultPhp, ConnectTimeout, Timeout, Mode, AllowRootUser, SshOptions, LogFile
type: generated
generated: exp:help:examples
---
# cluster.ini [ClusterSettings]

Der Block `[ClusterSettings]` von `settings/cluster.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/cluster.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/cluster.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/cluster.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/cluster.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## HostList

> Die Hosts, in der Reihenfolge, in der die Befehle sie aufsuchen. Jeder hat unten einen Block  
> \[Host\_<name>\]. Ein Name besteht aus Buchstaben, Ziffern, Punkt, Bindestrich und Unterstrich.  
>
> HostList\[\]  
> HostList\[\]=web  
> HostList\[\]=cluster  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
# ein leeres "HostList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
HostList[]
*/ ?>
```

## DefaultPhp

> Das PHP-Binary auf einem Host, dessen Block keines nennt (Php=).  

Standard: `php`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
DefaultPhp=php
*/ ?>
```

## ConnectTimeout

> Sekunden, die ssh auf die Antwort eines Hosts wartet (ssh -o ConnectTimeout).  

Standard: `20`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
ConnectTimeout=20
*/ ?>
```

## Timeout

> Sekunden, die ein Host für alles brauchen darf, worum er gebeten wird; ein Host, der  
> länger braucht, wird gestoppt und zählt als fehlgeschlagen.  

Standard: `1800`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
Timeout=1800
*/ ?>
```

## Mode

> Auf den Hosts nacheinander ausführen (sequential, der Standard) oder alle gleichzeitig  
> (parallel). --parallel und --sequential auf der Befehlszeile haben Vorrang.  

Standard: `sequential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
Mode=sequential
*/ ?>
```

## AllowRootUser

> --allow-root-user an jeden Konsolenbefehl anhängen, damit ein Host, auf dem die ssh-  
> Anmeldung (oder User=) root ist, ihn ausführt. Ein Benutzer, der nicht root ist, ignoriert die Option.  
> Ein Host-Block kann sein eigenes AllowRootUser=enabled|disabled setzen.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
AllowRootUser=enabled
*/ ?>
```

## SshOptions

> Weitere ssh-Optionen für jeden Host, jede so, wie ssh -o sie annimmt.  
> SshOptions\[\]=StrictHostKeyChecking=accept-new  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
# ein leeres "SshOptions[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SshOptions[]
*/ ?>
```

## LogFile

> Das Protokoll in var/log, in das jeder Lauf geschrieben wird, eine Zeile je Host  
> (zusätzlich zum Audit-Ereignis system.cluster.run).  

Standard: `cluster.log`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cluster.ini.append.php
[ClusterSettings]
LogFile=cluster.log
*/ ?>
```

## Siehe auch

- [Alle Blöcke von cluster.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/cluster.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
