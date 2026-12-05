# Handel

**Worum es geht.** Der Bereich `commerce` ([Funktionsbereiche](funktionsbereiche.md)) bringt den Shop in den Vertrag;
mit Produktkatalog, eigenen Bestellungen, Warenkorb, Checkout und Wunschliste. Ein Shop-Frontend listet und zeigt
Produkte mit Preisen (MwSt., Rabatte, andere Währung) und Optionen, eine Kontoseite zeigt die Bestellungen.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `commerce.products` | `GET /api/content/v1/commerce/products[?parentNodeId=&q=&sort=&currency=&limit=&offset=]` | `commerceProducts` | alle, soweit content/read reicht | Produkte unter einem Knoten, nach Name oder neueste zuerst, oder nach Wörtern in Name, Produktnummer und Beschreibungen |
| `commerce.product` | `GET /api/content/v1/commerce/products/{nodeId}[?currency=]` | `commerceProduct` | alle, soweit content/read reicht | ein Produkt: Preis, Produktnummer, Textfelder als reiner Text, Optionen mit Auswahl und Aufpreisen |
| `commerce.orders` | `GET /api/content/v1/commerce/orders[?limit=&offset=]` | `commerceOrders` | angemeldete Benutzer | die eigenen Bestellungen, neueste zuerst, archivierte eingeschlossen |
| `commerce.order` | `GET /api/content/v1/commerce/orders/{orderId}` | `commerceOrder` | angemeldete Benutzer | eine davon: Positionen mit Optionen, Zusatzposten (Versand, Rabatte), Statusverlauf |

**Preise.** `price` ist das Preisattribut des Produkts: eingegebener Preis, mit und ohne MwSt., MwSt.-Satz, Rabatt der
Rabattregeln, mit `currency=` der Betrag in dieser Währung nach den Kursen der Währungstabelle (`inCurrency`, null ohne
Kurs). Ein Produkt ohne Preiswert hat `price: null`.

**Bestellungen.** Nur die eigenen, abgeschlossenen Bestellungen: eine vorläufige Bestellung eines laufenden Checkouts
oder die Bestellung eines anderen Kunden ergibt 404. Ohne E-Mail-Adresse, Kontoname und die Mitarbeiter, die den Status
änderten.

## Warenkorb

| Operation | REST (unter `/api/content/v1/commerce`) | GraphQL | Was |
|---|---|---|---|
| `commerce.basket.create` | `POST /basket` | `commerceBasketCreate` | ein anonymer Client: ein neuer Warenkorb und sein `token`; ein angemeldeter Benutzer: sein Warenkorb |
| `commerce.basket.get` | `GET /basket` | `commerceBasketGet` | Positionen, MwSt. je Satz, Versand und Summen |
| `commerce.basket.add` | `POST /basket/lines` | `commerceBasketAdd` | `{nodeId, quantity, options}` |
| `commerce.basket.update` | `PATCH /basket/lines/{lineId}` | `commerceBasketUpdate` | `{quantity}` (0 entfernt) oder `{options}` |
| `commerce.basket.remove` | `DELETE /basket/lines/{lineId}` | `commerceBasketRemove` | entfernt eine Position |

**Wem ein Warenkorb gehört.** Ein **anonymer Client** ruft einmal `commerce.basket.create` auf und sendet das `token`
im Header `X-Exponential-Basket` mit (signiert mit dem Secret `api_basket_signing`; ein gefälschtes ergibt 401
`basket_token_invalid`, ein fehlendes 401 `basket_token_required`, ein abgelaufener oder ausgecheckter Warenkorb 404
`basket_gone`). Ein **angemeldeter Benutzer** hat einen API-Warenkorb; sendet eine angemeldete Anfrage auch ein Token,
wandern dessen Positionen in den Warenkorb des Benutzers. Preise, Rabatte, MwSt. und Versand kommen aus der
Warenkorb-Operation des Shops mit ihren Workflows, wie im Web. Ein Warenkorb verfällt wie ein Sitzungswarenkorb nach
`site.ini [Session] SessionTimeout` ohne Gebrauch; die Warenkorb-Bereinigung entfernt ihn. Richtlinie `shop/buy`.

## Checkout

`commerce.checkout.start` (`POST /checkout`, Konto und Adresse; die vorläufige Bestellung mit dem Bestätigungsschritt
des Shops, nichts wird belastet), `commerce.checkout.confirm` (`POST /checkout/confirm`: `placed`, `payment` mit
`redirectUrl`, wenn ein Zahlungs-Gateway übernimmt und die Bestellung auf seinen Rückruf abschließt, oder `cancelled`),
`commerce.checkout.cancel`. Anonyme Käufer nur mit `shop.ini [ShopSettings] AllowGuestCheckout=true`. Kartendaten
berühren Exponential nie.

## Wunschliste

`commerce.wishlist.get`, `.add`, `.remove`: nur angemeldete Benutzer, mit dem aktuellen Preis jedes Produkts.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=commerce
```
