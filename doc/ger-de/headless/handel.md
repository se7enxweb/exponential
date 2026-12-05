# Handel

**Worum es geht.** Der Bereich `commerce` ([Funktionsbereiche](funktionsbereiche.md)) bringt den Shop in den Vertrag;
dieser erste Teil enthält den Produktkatalog und die eigenen Bestellungen des Kunden. Ein Shop-Frontend listet und zeigt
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

**Probleme.** Jede Operation nennt die Probleme, mit denen sie antwortet (`problem+json`, `Problem.code`), und das
OpenAPI-Dokument hat für jeden Status eine Antwort:

| Operation | Antworten |
|---|---|
| `commerce.products` | 404 `not_found` (kein solcher Elternknoten), 422 `invalid` (die Eingabe) |
| `commerce.product` | 404 `not_found` (kein Produkt am Knoten oder nicht lesbar), 422 `invalid` |
| `commerce.orders` | 401 `unauthorized` (nicht angemeldet), 422 `invalid` |
| `commerce.order` | 401 `unauthorized`, 404 `not_found` (keine Bestellung des Anfragenden oder noch vorläufig), 422 `invalid` |

**Später in diesem Bereich.** Warenkorb, Checkout über ein Zahlungs-Gateway (Kartendaten berühren Exponential nie) und
Wunschliste. Exponential führt den Warenkorb in der Sitzung, die API meldet sich ohne an; dafür braucht es zuerst einen
eigenen Warenkorb. Bis dahin bedienen die ezjscore-Funktionen `expbasket::*` sitzungsbasierte Frontends.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=commerce
```
