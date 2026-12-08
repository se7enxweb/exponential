---
title: Menüs und Fußzeile auf einer React-Site
audience: website-creator, editor, admin
category: website-creation
order: 56
summary: Woher Hauptmenü, Fußzeilenmenü, Social-Links und Fußzeilenzeile einer React-Site kommen - menu.ini, das Site-Info-Objekt und der Ordner der Fußzeilen-Links - und der eine Befehl nach einer Menüänderung.
keywords: Menü, Hauptmenü, Fußzeilenmenü, Fußzeile, menu.ini, SiteInfo, Social-Links, Site-Info, Fußzeilen-Links, footerNotice, mainMenu, footerMenu, exp:react:config, Menüänderung
type: help
---
# Menüs und Fußzeile auf einer React-Site

| Teil | Kommt aus | Ändern in |
|---|---|---|
| Hauptmenü | `menu.ini [SiteInfo]` des Siteaccess, geschrieben nach `mainMenu` | `menu.ini.append.php` des Siteaccess |
| Fußzeilenmenü | `menu.ini [SiteInfo]`, geschrieben nach `footerMenu` | derselben Datei |
| Social-Links, Site-Informationen | dem Site-Info-Objekt (`siteInfoRemoteId`) | der Administration: dieses Objekt bearbeiten |
| Fußzeilen-Links | dem Ordner der Fußzeilen-Links (`footerLinksRemoteId`) | der Administration: seine Unterelemente |
| Fußzeilenzeile | dem übersetzten `footerNotice` | der Übersetzung der Erweiterung |

**Namen** und **Adressen** der Menüeinträge kommen aus den Inhalten: Benennen Sie eine Menüseite um oder ändern Sie
ihre Adresse in der Administration, zeigt sich das beim nächsten Rendern, wie jede Inhaltsänderung.

## Nachdem sich geändert hat, welche Seiten in einem Menü stehen

Die Knoten-IDs der Menüs stehen in `ssr/site.config.json`. Schreiben Sie sie nach einer Änderung an `menu.ini` neu:

```bash
./console exp:react:config --siteaccess=react
```

Der Dienst übernimmt die Datei von selbst. Bereits gecachte Seiten zeigen das alte Menü, bis sie neu gerendert sind;
leeren Sie alles, um sofort umzuschalten: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'` auf dem Server.

## Die Fußzeilenzeile

Die Fußzeilenzeile des React-Designs sagt, dass die Website mit Exponential, Exponential Layouts und React gebaut ist.
Sie ist pro Siteaccess übersetzt und wird von `exp:react:config` geschrieben.

## Verwandte Seiten

- [Site-Einstellungen schreiben: exp:react:config](site-einstellungen-schreiben-exp-react-config.md)
