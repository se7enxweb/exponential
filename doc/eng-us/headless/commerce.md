# Commerce

**What this is.** The feature set `commerce` ([Feature sets](feature-sets.md)) puts the shop on the contract. This
first part has the product catalogue and the customer's own orders. A shop front end lists and shows products with
their prices (VAT, discounts, another currency) and options, and an account page shows the customer's orders.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `commerce.products` | `GET /api/content/v1/commerce/products[?parentNodeId=&q=&sort=&currency=&limit=&offset=]` | `commerceProducts` | everybody, as content/read reaches | products (objects of the product classes: a price attribute) below a node, by name or newest first, or by words in name, product number and descriptions |
| `commerce.product` | `GET /api/content/v1/commerce/products/{nodeId}[?currency=]` | `commerceProduct` | everybody, as content/read reaches | one product: price, product number, text fields as plain text, options (ezoption, ezmultioption) with their choices and additional prices |
| `commerce.orders` | `GET /api/content/v1/commerce/orders[?limit=&offset=]` | `commerceOrders` | signed-in users | the requester's orders, newest first, archived ones too |
| `commerce.order` | `GET /api/content/v1/commerce/orders/{orderId}` | `commerceOrder` | signed-in users | one of them: lines with options, extra items (shipping, discounts), status history |

**Prices.** `price` is the product's price attribute (ezprice, ezmultiprice): the entered price, with and without VAT,
the VAT percentage, the discount of the discount rules, and with `currency=` the amount in that currency by the
currency table's rates (`inCurrency`, null when a rate is missing). A product of a class without a price value has
`price: null`.

```bash
curl -s 'https://www.example.com/api/content/v1/commerce/products?parentNodeId=60&currency=USD&limit=12'
curl -s -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/commerce/orders/1007
```

**Orders.** Only the requester's own, completed orders: a temporary order of a checkout that is still running, or
another customer's order, answers 404. An order is answered without the e-mail address, the account name and the
staff who changed its status (the status history has the status and the time).

**Later in this set.** The basket, the checkout through a payment gateway (a payment intent of the gateway extension;
card data never touches Exponential) and the wish list. Exponential keeps the basket in the session, and the API
signs in without one, so these need a basket of their own first. Until then the ezjscore functions `expbasket::*`
serve session-based front ends. Events `order.created`, `order.paid` and `order.status` come with the checkout.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=commerce
```

Tests: `tests/tests/kernel/classes/api/expApiCommerceOperationsTest.php` (no database): the set, the policies, products
and prices in the contract's names, an order without personal or staff data.
