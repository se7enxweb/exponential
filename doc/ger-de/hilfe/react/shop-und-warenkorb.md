---
title: Shop und Warenkorb
audience: user, editor, website-creator, admin
category: e-commerce
order: 10
summary: Wie sich der Warenkorb auf einer React-Site verhält - der Warenkorb-Link im Kopfbereich, der leere Warenkorb für neue Besucher, Ihr eigener Warenkorb nur für Ihre Session gezeichnet, die Schaltflächen, die an den Kernel senden, und die Bestell- und Zahlungsschritte, die bei PHP bleiben.
keywords: Shop, Warenkorb, basket, cart, shop/cart, shop/basket, basketViewName, Wunschliste, Bestellung, Zahlung, in den Warenkorb, entfernen, aktualisieren, weiter einkaufen, Session, private, no-store, E-Commerce
type: help
---
# Shop und Warenkorb

## Der Warenkorb-Link

Der Kopfbereich verlinkt den Warenkorb unter `/shop/<Name>`; der Name kommt aus `shop.ini [BasketSettings]` und steht
als `basketViewName` in `ssr/site.config.json` (`cart` auf der Demo: `/react/shop/cart`).

## Was Sie sehen

| Sie sind | Die Warenkorbseite |
|---|---|
| Ein neuer Besucher ohne Session | der leere Warenkorb von media, von React gezeichnet (für alle gleich, daher gecacht) |
| Ein Besucher mit Artikeln im Warenkorb | Ihr eigener Warenkorb, von React **nur für Ihre Session** gezeichnet, nie gecacht und nie geteilt |
| Angemeldet | Ihr Warenkorb mit dem Kopfbereich und Formular-Token Ihres Kontos, ebenfalls nur für Sie |

Die Warenkorbseite gehört React, wenn `shop/cart` (oder `shop/basket`, je nach Ansichtsname) in `enabledModules`
steht; ab 0.0.1.6 ist sie in der mitgelieferten Datei eingeschaltet.

## Die Schaltflächen

**In den Warenkorb**, **Aktualisieren**, **Entfernen**, **Weiter einkaufen** und **Zur Kasse** sind normale
Formularsendungen an den Kernel, genau wie im Media-Design. Der Kernel antwortet, dann landen Sie wieder im Warenkorb
(`/shop/cart`). **Weiter einkaufen** bringt Sie zum Produkt zurück, von dem Sie kamen. (Die Beschriftungen folgen der
Sprache der Website.)

## Was bei PHP bleibt

- Die Bestellschritte nach dem Warenkorb und jeder Zahlungsschritt: Sie bleiben auf den Seiten des Kernels.
- Ein Warenkorb mit einer **Versandzeile**: Ihr Link steht nicht in der API, also zeichnet PHP diesen Warenkorb.
- Die Wunschliste (`shop/wishlist`) eines nicht angemeldeten Besuchers, und die Wunschliste überhaupt, solange
  `shop/wishlist` nicht eingeschaltet ist.

## Datenschutz

Ein Warenkorb für eine Session trägt `Cache-Control: private, no-store`: Kein gemeinsamer Cache, Proxy oder CDN
bewahrt ihn auf. Der Dienst liest ihn mit Ihrem eigenen Session-Cookie und gibt die Cookie-Änderungen des Kernels an
Ihren Browser weiter.

## Verwandte Seiten

- [Sessions und angemeldete Besucher](sessions-und-angemeldete-besucher.md)
- [Modulseiten ein- und ausschalten](modulseiten-ein-und-ausschalten.md)
