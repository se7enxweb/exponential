# api/operations Specification (delta)

## ADDED Requirements

### Requirement: GraphQL type names kept by a component
A component schema with `x-graphql-name` SHALL be the GraphQL type of that name, as an argument and as an answer, and
SHALL NOT get the suffix `Input`. A name without the set prefix, or one taken by another component or name, SHALL leave
the provider out with the reason in the error log.

#### Scenario: An input type of an extension
- **WHEN** the set newsletter names the component NewsletterListChoice with x-graphql-name NewsletterListChoice
- **THEN** the argument lists of newsletterSubscribe is `[NewsletterListChoice!]!`

### Requirement: The GraphQL request in a handler
A call over GraphQL SHALL give its handler the `expGraphQLContext` of the request as `$call->context`; a call over
REST or in the console SHALL give `null`.

#### Scenario: A refusal with the code of the GraphQL API
- **WHEN** a handler throws `expApiProblem( 503, ..., 'disabled', array(), 'DISABLED' )` over GraphQL
- **THEN** the error has `extensions.code` DISABLED

### Requirement: The list of operations only beside a set
The catalogue of the settings SHALL serve the set `operations` only when another set is served, or when
`EnabledSetList[]` names `operations` itself.

#### Scenario: A set switched on by an extension, its own switch off
- **WHEN** EnabledSetList[] names newsletter and no newsletter list is public
- **THEN** the GraphQL schema and the REST API have no operation at all
