# Proposal

Feature set S17 of the headless program, the commerce part, first half (after `add-api-forms`). Meant for upstream
(se7enxweb/exponential).

## Why

Shop front ends need the product catalogue with prices as the shop computes them (VAT, discount rules, currencies),
the options a buyer chooses, and the customer's orders, typed and generated into the SDK instead of untyped ezjscore
calls.

## What Changes

- The set `commerce` (`expApiCommerceOperations`): `commerce.products`, `commerce.product` (public, as content/read
  reaches), `commerce.orders` and `commerce.order` (the requester's own completed orders).
- Not yet: basket, checkout and wish list. The kernel's basket belongs to a session and the API signs in without one;
  they need an API basket first (a later change of this set).

## Capabilities

### New Capabilities
- `api/commerce`: products and own orders on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
