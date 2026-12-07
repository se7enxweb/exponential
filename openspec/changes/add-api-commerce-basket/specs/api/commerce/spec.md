# api/commerce Specification (delta)

## ADDED Requirements

### Requirement: Baskets belong to a token or a user
An anonymous client's basket SHALL be reachable only with its signed token; a signed-in user's API basket SHALL be
theirs whatever key signs in; a signed-in request that sends a token SHALL take the token basket's lines into the
user's basket.

#### Scenario: Signing in after shopping
- **WHEN** a client adds a product with a basket token, then calls commerce.basket.get signed in with the same token
- **THEN** the user's basket has the line and the token answers 404 basket_gone

### Requirement: The shop's own rules
Adding, the checkout and its confirmation SHALL run the shop's add-to-basket and checkout operations with their
workflows, on the request's API basket.

#### Scenario: A guest checkout
- **WHEN** an anonymous buyer with guest checkout allowed starts and confirms a checkout without a payment workflow
- **THEN** the order is placed and the basket's token answers 404 afterwards

### Requirement: Expiry
An API basket SHALL expire SessionTimeout seconds after its last use and be removed by the basket cleanup.

#### Scenario: An idle basket
- **WHEN** the session row of an API basket expired and the basket cleanup runs
- **THEN** the basket and its row are gone

### Requirement: The basket names its problems in the contract
Every operation of the basket, the checkout and the wish list SHALL name the problems it answers: the basket's own
(401 `basket_token_invalid`, `basket_token_required`, 404 `basket_gone`, 503 `unavailable`) and those of the
operation (409 `checkout_running`, `basket_empty`, `no_checkout`, `conflict`; 401 `sign_in_required`; 404 `not_found`;
422 `invalid`; 500 `internal`).

#### Scenario: A change while a checkout runs
- **WHEN** a client adds a product to a basket whose checkout is running
- **THEN** the answer is 409 `checkout_running`, a response the OpenAPI document declares for `commerce.basket.add`
