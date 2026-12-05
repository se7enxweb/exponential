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
