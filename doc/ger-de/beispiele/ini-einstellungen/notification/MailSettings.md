---
title: notification.ini [MailSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MailSettings] in notification.ini: EmailSender, HTMLLayout, RecipientHeader"
keywords: Einstellung, notification.ini, MailSettings, INI, setting, EmailSender, HTMLLayout, RecipientHeader
type: generated
generated: exp:help:examples
---
# notification.ini [MailSettings]

Der Block `[MailSettings]` von `settings/notification.ini`, mit 3 Einstellung(en).

Bearbeiten Sie `settings/notification.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/notification.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/notification.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/notification.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## EmailSender

> Welche E-Mail-Adresse beim Senden von Benachrichtigungsmails verwendet wird  
> Wenn leer, wird site.ini/MailSettings/AdminEmail verwendet.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/notification.ini.append.php
[MailSettings]
EmailSender=
*/ ?>
```

## HTMLLayout

> enabled: eine als Text geschriebene Benachrichtigung (die Templates von  
> notification/handler/\*/view/) wird als Text und als HTML im Mail-Layout  
> (design:mail/layout.tpl) gesendet, die erste Adresse in einer eigenen Zeile als  
> Button. disabled: nur als Text. Ein Template, das content\_type setzt, wird in jedem Fall  
> so gesendet, wie es sagt.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/notification.ini.append.php
[MailSettings]
HTMLLayout=enabled
*/ ?>
```

## RecipientHeader

> Der Header, der die Empfänger einer Benachrichtigungs-Mail trägt:  
>   bcc  eine Mail mit allen Empfängern in Bcc (der Standard, wie bisher)  
>   to   eine Mail je Empfänger, an diesen Empfänger allein im To gerichtet; kein  
>        Empfänger sieht einen anderen, und ein Mailserver oder Spamfilter, der  
>        Mails mit leerem oder verborgenem To misstraut, nimmt sie an. Kostet eine  
>        Nachricht je Empfänger; jede Kopie erhält ihre eigene Message-ID.  
> Jeder andere Wert gilt als bcc.  

Standard: `bcc`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/notification.ini.append.php
[MailSettings]
RecipientHeader=bcc
*/ ?>
```

## Siehe auch

- [Alle Blöcke von notification.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/notification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
