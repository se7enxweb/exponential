# Commerce

**What this is.** The feature set `commerce` ([Feature sets](feature-sets.md)) puts the shop on the contract: the product catalogue, the customer's own orders, the basket, the checkout and the wish list.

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

## Basket

| Operation | REST (below `/api/content/v1/commerce`) | GraphQL | What |
|---|---|---|---|
| `commerce.basket.create` | `POST /basket` | `commerceBasketCreate` | an anonymous client: a new basket and its `token`; a signed-in user: their basket |
| `commerce.basket.get` | `GET /basket` | `commerceBasketGet` | lines, VAT per rate, shipping and totals |
| `commerce.basket.add` | `POST /basket/lines` | `commerceBasketAdd` | `{nodeId, quantity, options}`: options are attribute id => choice id |
| `commerce.basket.update` | `PATCH /basket/lines/{lineId}` | `commerceBasketUpdate` | `{quantity}` (0 removes the line) or `{options}` (the line is put in again with them) |
| `commerce.basket.remove` | `DELETE /basket/lines/{lineId}` | `commerceBasketRemove` | removes a line |

**Who owns a basket.** Exponential keeps a basket per session, and the API signs in without one. An API basket belongs
to a token or to a user:

- An **anonymous client** calls `commerce.basket.create` once and sends the `token` back in the header
  `X-Exponential-Basket` on every basket and checkout call. The token is signed (secret `api_basket_signing`): a
  forged one answers 401 `basket_token_invalid`, a basket call without one 401 `basket_token_required`, and the token
  of a basket that expired or was checked out 404 `basket_gone`.
- A **signed-in user** has one API basket, whatever key or token signs in. When a signed-in request also sends a
  basket token, the token's lines move into the user's basket and the token's basket goes away (shopping
  anonymously, then signing in).
- A **page of the site itself** (a server-rendered front end of the site's own design, say) works on the visitor's
  web session basket, the one the site's shop pages show, through the session end point `graphql/query` with the
  visitor's session cookie, signed in or not. Reading needs only the session: without one, or without a basket yet,
  the basket is empty and nothing is made. A change (add, update, remove, checkout) also needs the session's form
  token in the header `X-CSRF-Token`, as the shop's forms send it; without it the answer is 403 `form_token`.
  Basket tokens are not used there. The session end point needs the policy `graphql/query`.

The basket's prices come from the shop's own add-to-basket operation, with its workflows (`pre_addtobasket`,
`post_addtobasket`), discount rules, VAT rules and shipping handler (`shop.ini`), exactly as for the web basket. A
basket expires like a session basket: each use keeps it for `site.ini [Session] SessionTimeout`, then the basket
cleanup (`cronjobs/basket_cleanup.php`) removes it. The basket and checkout operations need the policy `shop/buy`
(anonymous users have it when the anonymous role grants it).

## Checkout

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `commerce.checkout.start` | `POST /checkout` | `commerceCheckoutStart` | the buyer's account and address (`firstName`, `lastName`, `email` required; `street1`, `street2`, `zip`, `city`, `state`, `country`, `phone`, `comment`): the temporary order of the basket, with the shop's confirm step (shipping, discounts). Nothing is charged: `status: review` |
| `commerce.checkout.confirm` | `POST /checkout/confirm` | `commerceCheckoutConfirm` | runs the shop's checkout: `placed`, or `payment` when a payment gateway takes over (`redirectUrl` when the gateway gives an https address; the order completes on the gateway's callback), or `cancelled` |
| `commerce.checkout.cancel` | `POST /checkout/cancel` | `commerceCheckoutCancel` | drops the temporary order: the basket is the buyer's again |

The account and address go into the order as the shop's account handler `ez` keeps them (one address, as the
`shop/userregister` form writes it). An anonymous buyer checks out when `shop.ini [ShopSettings] AllowGuestCheckout=true`,
a setting the kernel's `shop.ini` does not declare (off unless a site adds it to its override); otherwise 401
`sign_in_required`. While a checkout runs the basket answers 409 `checkout_running` to changes. Card
data never touches Exponential: the gateway extensions do the payment, their workflow events run in the checkout as
on the web. A gateway that renders its own page in the checkout (such as the Payment Element of
`sevenx_payment_stripe`) answers `payment` without a `redirectUrl`; a hosted Stripe Checkout with a callback is the
gateway's next step.

## Wish list

`commerce.wishlist.get` (`GET /wishlist`), `commerce.wishlist.add` (`POST /wishlist/items`, `{nodeId, options}`, once
per product), `commerce.wishlist.remove` (`DELETE /wishlist/items/{itemId}`): signed-in users only, the shop's wish
list of the user, each item with its count (since 6.0.15, the count field of the wish list page) and the product's
price now.

## Problems

Each operation names the problems it answers in its descriptor (`problem+json`, `Problem.code`), so the OpenAPI
document has a response per status with its codes and generated clients know every one. The basket operations that change
or check out a basket share the problems of the request's basket: 401 `basket_token_invalid` (a forged token), 401 `basket_token_required` (an
anonymous basket call without one), 403 `form_token` (a change to the web session's basket without its form token), 404 `basket_gone` (expired, checked out, or none yet), 503 `unavailable` (no secret
store for the tokens). `commerce.basket.get` answers neither 401 `basket_token_required` nor 404 `basket_gone`:
without a token, or for a signed-in user without a basket, it answers an empty basket. Every operation answers 422 `invalid` for an input that fails its schema, and 401 `unauthorized`
when its policy needs a signed-in user.

| Operation | Answers besides the shared ones |
|---|---|
| `commerce.products`, `commerce.product` | 404 `not_found` (no such node or product), 422 `invalid` |
| `commerce.orders` | 401 `unauthorized`, 422 `invalid` |
| `commerce.order` | 401 `unauthorized`, 404 `not_found` (not the requester's order, or still temporary), 422 `invalid` |
| `commerce.basket.create` | 401 `basket_token_invalid` (signed in with a forged token), 422, 503 |
| `commerce.basket.get` | 401 `basket_token_invalid`, 404 `basket_gone`, 422, 503 |
| `commerce.basket.add` | basket problems, 404 `not_found` (no product at the node), 409 `checkout_running`, 422 `invalid` (options, not a product, wrong type or currency), 500 `internal` (the shop's operation did not run) |
| `commerce.basket.update` | basket problems, 404 `not_found` (no such line), 409 `checkout_running` or `conflict` (the line's product is gone), 422, 500 |
| `commerce.basket.remove` | basket problems, 404 `not_found` (no such line), 409 `checkout_running`, 422 |
| `commerce.checkout.start` | basket problems, 401 `sign_in_required` (no guest checkout), 409 `basket_empty`, 422 |
| `commerce.checkout.confirm` | basket problems, 409 `no_checkout`, 500 `internal` |
| `commerce.checkout.cancel` | basket problems, 409 `no_checkout` |
| `commerce.wishlist.get` | 401 `unauthorized`, 422 |
| `commerce.wishlist.add`, `commerce.wishlist.remove` | 401 `unauthorized`, 404 `not_found` (no product, no such item), 422 `invalid` |

A test scans the set's code for every problem it throws and fails when an operation does not name it.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=commerce
```

Tests: `tests/tests/kernel/classes/api/expApiCommerceOperationsTest.php` (no database): the set, the policies, products
and prices in the contract's names, an order without personal or staff data, every problem the code throws named in
the contract.
