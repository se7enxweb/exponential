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
wandern dessen Positionen in den Warenkorb des Benutzers. Eine **Seite der Site selbst** (etwa ein serverseitig
gerendertes Frontend ihres eigenen Designs) arbeitet über den Sitzungs-Endpunkt `graphql/query` mit dem
Sitzungscookie des Besuchers auf dessen Web-Warenkorb, dem, den die Shop-Seiten der Site zeigen, angemeldet oder
nicht: Lesen braucht nur die Sitzung (ohne Sitzung oder Warenkorb ist er leer, und nichts wird angelegt); eine
Änderung braucht zusätzlich das Formular-Token der Sitzung im Header `X-CSRF-Token`, sonst 403 `form_token`. Tokens
werden dort nicht verwendet; der Endpunkt braucht die Richtlinie `graphql/query`. Preise, Rabatte, MwSt. und Versand kommen aus der
Warenkorb-Operation des Shops mit ihren Workflows, wie im Web. Ein Warenkorb verfällt wie ein Sitzungswarenkorb nach
`site.ini [Session] SessionTimeout` ohne Gebrauch; die Warenkorb-Bereinigung entfernt ihn. Richtlinie `shop/buy`.

## Checkout

`commerce.checkout.start` (`POST /checkout`, Konto und Adresse; die vorläufige Bestellung mit dem Bestätigungsschritt
des Shops, nichts wird belastet), `commerce.checkout.confirm` (`POST /checkout/confirm`: `placed`, `payment` mit
`redirectUrl`, wenn ein Zahlungs-Gateway übernimmt und die Bestellung auf seinen Rückruf abschließt, oder `cancelled`),
`commerce.checkout.cancel`. Anonyme Käufer nur mit `shop.ini [ShopSettings] AllowGuestCheckout=true`, einer Einstellung, die die `shop.ini` des
Kernels nicht deklariert (aus, solange eine Site sie nicht in ihrem Override ergänzt); sonst 401 `sign_in_required`.
Kartendaten
berühren Exponential nie.

## Wunschliste

`commerce.wishlist.get`, `.add`, `.remove`: nur angemeldete Benutzer, jeder Eintrag mit seiner Anzahl (seit 6.0.15, das
Mengenfeld der Wunschlistenseite) und dem aktuellen Preis des Produkts.

## Probleme

Jede Operation nennt in ihrem Deskriptor die Probleme, mit denen sie antwortet (`problem+json`, `Problem.code`); das
OpenAPI-Dokument hat für jeden Status eine Antwort mit ihren Codes, und generierte Clients kennen jeden. Die
Warenkorb-Operationen, die einen Warenkorb ändern oder auschecken, teilen die Probleme des Warenkorbs der Anfrage: 401 `basket_token_invalid` (ein gefälschtes Token),
401 `basket_token_required` (ein anonymer Aufruf ohne Token), 403 `form_token` (eine Änderung am Web-Warenkorb der
Sitzung ohne ihr Formular-Token), 404 `basket_gone` (abgelaufen, ausgecheckt oder noch
keiner), 503 `unavailable` (kein Geheimnisspeicher für die Tokens). `commerce.basket.get` antwortet weder mit 401
`basket_token_required` noch mit 404 `basket_gone`: Ohne Token, oder für einen angemeldeten Benutzer ohne Warenkorb,
antwortet es mit einem leeren Warenkorb. Jede Operation antwortet mit 422 `invalid` auf eine
Eingabe, die ihr Schema verletzt, und mit 401 `unauthorized`, wenn ihre Richtlinie einen angemeldeten Benutzer braucht.

| Operation | Antworten neben den gemeinsamen |
|---|---|
| `commerce.products`, `commerce.product` | 404 `not_found` (kein solcher Knoten oder kein Produkt), 422 `invalid` |
| `commerce.orders` | 401 `unauthorized`, 422 `invalid` |
| `commerce.order` | 401 `unauthorized`, 404 `not_found` (keine Bestellung des Anfragenden oder noch vorläufig), 422 `invalid` |
| `commerce.basket.create` | 401 `basket_token_invalid` (angemeldet mit gefälschtem Token), 422, 503 |
| `commerce.basket.get` | 401 `basket_token_invalid`, 404 `basket_gone`, 422, 503 |
| `commerce.basket.add` | Warenkorb-Probleme, 404 `not_found` (kein Produkt am Knoten), 409 `checkout_running`, 422 `invalid` (Optionen, kein Produkt, falscher Typ oder Währung), 500 `internal` (die Shop-Operation lief nicht) |
| `commerce.basket.update` | Warenkorb-Probleme, 404 `not_found` (keine solche Position), 409 `checkout_running` oder `conflict` (das Produkt der Position ist weg), 422, 500 |
| `commerce.basket.remove` | Warenkorb-Probleme, 404 `not_found` (keine solche Position), 409 `checkout_running`, 422 |
| `commerce.checkout.start` | Warenkorb-Probleme, 401 `sign_in_required` (kein Gast-Checkout), 409 `basket_empty`, 422 |
| `commerce.checkout.confirm` | Warenkorb-Probleme, 409 `no_checkout`, 500 `internal` |
| `commerce.checkout.cancel` | Warenkorb-Probleme, 409 `no_checkout` |
| `commerce.wishlist.get` | 401 `unauthorized`, 422 |
| `commerce.wishlist.add`, `commerce.wishlist.remove` | 401 `unauthorized`, 404 `not_found` (kein Produkt, kein solcher Eintrag), 422 `invalid` |

Ein Test durchsucht den Code des Bereichs nach jedem Problem, das er wirft, und schlägt fehl, wenn keine Operation es nennt.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=commerce
```
