# Proposal

Feature set S17 of the headless program, the commerce part, second half (after `add-api-bulk-transfer`). Meant for
upstream (se7enxweb/exponential). Owner decision of 2026-12-05: baskets bound to a token and to the user, merge on
sign-in, expiry like session baskets; checkout through the shop's operations and the gateway hooks; a user-bound wish
list.

## Why

Headless shops need a basket and a checkout without a browser session, with the shop's own rules (add-to-basket and
checkout workflows, discounts, VAT, shipping, payment gateways), and a wish list.

## What Changes

- `expApiBasket`: API baskets owned by a signed basket token (anonymous, header `X-Exponential-Basket`) or by the
  user; their own session rows (user_hash `api-basket`, key derived with the secret `api_basket_signing`) so the
  shop treats them as any basket; merge of a token's basket into the user's on sign-in; `cleanupExpired()`, called by
  the basket cleanup cronjob.
- `eZBasket::setSessionKeyOverride()`: for one request the current basket is the API basket, so the add-to-basket
  and checkout operations and their workflows use it unchanged.
- The set `commerce` gains `basket.create|get|add|update|remove`, `checkout.start|confirm|cancel` (`shop/buy`) and
  `wishlist.get|add|remove` (signed-in users).

## Capabilities

### Modified Capabilities
- `api/commerce`: basket, checkout, wish list.

## Impact

Kernel: `kernel/classes/api/`, `eZBasket` (one request-scoped override), the basket cleanup cronjob, EN and DE
documentation, tests. Off with the set; the web basket is unchanged.
