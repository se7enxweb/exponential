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
