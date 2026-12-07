# api/commerce Specification

## Purpose

Lets shop front ends read products with prices and options, and customers read their own orders, through the API
contract.

## Requirements

### Requirement: Prices as the shop computes them
`commerce.products` and `commerce.product` SHALL answer the price of the product's price attribute with and without
VAT, its VAT percentage and discount, and with `currency` the amount in that currency by the currency table's rates.

#### Scenario: Another currency
- **WHEN** a client asks for a product priced in EUR with currency=USD and the table has both rates
- **THEN** the price carries inCurrency with currency USD and the converted amounts

### Requirement: Own orders only
`commerce.order` SHALL answer an order only to the customer who placed it and only when it is not temporary; any
other request SHALL answer 404.

#### Scenario: Another customer's order
- **WHEN** a signed-in user asks for an order of another user
- **THEN** the answer is 404

### Requirement: No personal or staff data
An order SHALL be answered without the e-mail address, the account name, the user id and the staff who changed its
status.

#### Scenario: An order with a status change by staff
- **WHEN** a customer reads an order whose status an administrator changed
- **THEN** the history names the status and the time, not the administrator

### Requirement: Every problem is named in the contract
Each operation of the set SHALL name the problems it answers (status and `Problem.code`) in its descriptor, so the
OpenAPI document has a response per status and generated clients know every code; a code the set's code throws that
no operation names SHALL fail the tests.

#### Scenario: An order that is not the requester's
- **WHEN** a client generated from the reference document reads `commerce.order` of another customer
- **THEN** the answer is 404 with `code` `not_found`, a response the document declares for that operation
