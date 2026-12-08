---
title: Wie eine React-Seite entsteht
audience: website-creator, admin, developer, editor
category: website-creation
order: 3
summary: Der Weg einer Anfrage auf einer React-Site - Webserver, SSR-Dienst, GraphQL-API, Seitencache, PHP-Fallback, Hydration - mit den Headern, die jeden Schritt zeigen.
keywords: Anfrage, SSR-Dienst, Node.js, GraphQL, View Resolve, Seitencache, X-Exp-Render, X-Exp-SSR, X-Accel-Redirect, Hydration, PHP-Fallback, react_media, pass, 501
type: help
---
# Wie eine React-Seite entsteht

## Der Weg einer Anfrage

1. **Der Webserver** (vcc, das Velocity-Modul node oder nginx) nimmt eine `GET`- oder `HEAD`-Anfrage unterhalb des
   Präfixes des React-Siteaccess an und gibt sie an den SSR-Dienst auf `127.0.0.1:7390` weiter. Jede andere Methode
   (ein Formular-`POST`), statische Dateien und Anfragen mit dem Header `X-Exp-SSR: off` gehen direkt an PHP.
2. **Der SSR-Dienst** sieht in seinem Seitencache nach. Eine frische Kopie geht sofort hinaus
   (`X-Exp-SSR-Cache: HIT`); eine ältere ebenfalls (`STALE`), während ein Rendervorgang sie im Hintergrund erneuert.
3. **Ohne Kopie** fragt der Dienst die GraphQL-API des Siteaccess nach der Seite: dem Knoten an der Adresse, seinem
   Layout und seinen Blöcken, den Menüs und den Site-Informationen. Der View Resolve des Kernels sagt ihm, welches
   Template das Media-Design verwenden würde, damit React die passende Komponente wählt.
4. **React rendert** die ganze Seite als HTML. Der Head (Titel, Beschreibung, kanonische Adresse, Open-Graph-Tags)
   wird so geschrieben wie im Seitenlayout von media, mit den Stylesheet-Links von media.
5. **Oder der Dienst lehnt ab**: Für eine Seite ohne Komponente, eine ausgeschaltete Seite oder eine Seite, die die
   Session des Besuchers braucht, antwortet er mit Status 501, `X-Exp-SSR: pass` und
   `X-Accel-Redirect: @exp_ssr_php`. Der Webserver liefert dann die PHP-Seite von media. Der Besucher sieht die 501
   nie.
6. **Im Browser** ist die Seite vollständig, bevor ein Skript läuft. Ein kleines Bundle unterhalb von
   `<Präfix>/_ssr/assets/` hydratisiert sie anschließend.

## Die Header, auf die Sie achten

| Header | Bedeutung |
|---|---|
| `X-Exp-Render: react-ssr` | React hat diese Seite gerendert |
| `X-Exp-Render: php-fallback` | PHP-media hat geantwortet (abgelehnt, Zeit überschritten oder Dienst nicht erreichbar) |
| `X-Exp-SSR-Cache` | `HIT`, `STALE`, `MISS` oder `BYPASS` für eine Seite, die für eine Session gezeichnet wurde |
| `X-Exponential-Cache-Tags` | die Cache-Tags von allem, was die Seite zeigt, zum Leeren |
| `X-Request-Id` | die Kennung der Anfrage im Protokoll des Dienstes |

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp'
```

## Woher die Daten kommen

Nur aus der öffentlichen API, anonymer Lesezugriff: Der Dienst liest nie die Datenbank und kennt nie die Identität
eines Besuchers. Darum zeigt jede React-Seite, was ein anonymer Besucher sehen darf, und darum kann sie gecacht und
geteilt werden.

## Verwandte Seiten

- [React oder PHP: wer hat geantwortet?](react-oder-php-wer-hat-geantwortet.md)
- [Der PHP-Fallback](der-php-fallback.md)
- [Caching im Überblick](caching-im-ueberblick.md)
