# Parität: Seiten ohne JavaScript

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine React-Seite muss vollständig sein, bevor irgendein Skript läuft: Inhalt, Menüs, Links und einfache
Formularsendungen funktionieren ohne JavaScript, genau wie bei media. Das sehen auch Suchmaschinen und langsame
Telefone zuerst. Die Prüfung ohne JavaScript lädt beide Seiten in einem Browser mit abgeschalteten Skripten und
vergleicht, was bleibt.

## Warum sie findet, was andere Prüfungen übersehen

Mit JavaScript verändern die Hydration von React und die Skripte von media das DOM nach dem ersten Zeichnen. Ein
Unterschied im Server-HTML kann auf einer Seite von einem Skript verdeckt werden; ohne Skripte ist er sichtbar.
Typische Befunde:

- Laufzeitzustand im Server-HTML (Slider-Klassen wie `swiper-initialized`, `aria-label="1 / 8"`), den das Server-HTML
  von media nie trägt: Die React-Seite sieht dann bis zur Hydration anders aus;
- ein Menü oder Panel, das auf dem Server offen ist, während media es geschlossen hält;
- Inhalt, der erst nach einem Effekt erscheint, sodass die Seite ohne Skripte unvollständig ist.

## Die Prüfung

Für jede Seite und Breite wird ein Browserkontext mit `javaScriptEnabled: false` (Playwright) angelegt, einmal für
media (mit `X-Exp-SSR: off`) und einmal für React:

1. Die Seite laden und das DOM nehmen, das der Browser aus dem Server-HTML gebaut hat
   (`document.documentElement.outerHTML`).
2. Die beiden mit den normalisierten DOM-Tokens vergleichen, Body und Kopfbereich
   ([DOM-Vergleich](paritaet-dom-vergleich.md)).
3. Von beiden ein ganzseitiges Bildschirmfoto aufnehmen und die Pixel vergleichen
   ([Bildschirmfotos](paritaet-bildschirmfotos.md)).

Der Browser liest beide Seiten ein; Markup, das der HTML-Parser repariert (ein Element, das aus einem `<p>`
herausgezogen wird), wird also so verglichen, wie der Browser des Besuchers es sieht.

## Was ohne JavaScript funktionieren muss

| Teil | Ohne Skripte |
|---|---|
| Inhalt, Bilder, Rich Text | vollständig, Bilder mit ihrem `src` (lazy Loading ist ein Attribut, kein Skript) |
| Hauptmenü, Footer-Links | einfache Links |
| Suche | das Formular im Kopf sendet an `<prefix>/content/search` |
| Formulare (Passwort vergessen, Anmeldung, Kontakt) | einfaches Absenden an den Kernel |
| Seitennavigation der Kategorie | Links auf `(page)/N` |
| Load more | die eigene Adresse des Links |
| Cookie-Banner | auf beiden Seiten verborgen, bis ein Skript es zeigt |
| Farbmodus | das Schema, das Server und Wächter gewählt haben; der Umschalter braucht auf beiden Seiten Skripte |

## Von Hand ausführen

```bash
# the server HTML of both sides, as a browser without scripts gets it
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/fitness > media.html
curl -s https://www.example.com/react/fitness > react.html
grep -c 'swiper-initialized' media.html react.html     # 0 and 0 when the server markup is plain
```

Im Browser: Entwicklerwerkzeuge, Befehlsmenü, „JavaScript deaktivieren“, dann beide Adressen neu laden.

## Bestehensregel

Die DOM-Ähnlichkeit ohne JavaScript muss die DOM-Schwelle des Gates erreichen, und die Bildschirmfotos müssen
innerhalb der Toleranz liegen. Eine Seite, die mit Skripten gleich und ohne sie verschieden ist, fällt durch: Beheben
Sie das Rendern auf dem Server.

## Siehe auch

- [Das Paritäts-Gate](paritaets-gate.md)
- [Interaktive Teile nach der Hydration](interaktive-teile.md)
- [Parität: Hydration- und Konsolenprüfung](paritaet-hydration-pruefung.md)
- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
