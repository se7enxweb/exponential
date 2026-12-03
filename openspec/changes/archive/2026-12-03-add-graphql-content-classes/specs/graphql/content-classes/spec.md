# graphql/content-classes Specification

## Purpose

Describes the content classes of the GraphQL schema of a siteaccess for code generators: which type a class is, which
field an attribute is, and the facts of each attribute a typed client needs.

## Requirements

### Requirement: The content classes of the schema are listed
The API SHALL answer the content classes its schema shows, in the order of the schema, each with its identifier, the
name of its type, its name, description and container flag, and a field entry per attribute the schema shows, with
the attribute identifier, the field name, name, description, datatype, the GraphQL type of the field, whether the
datatype has a mapping of its own, whether the attribute is required, translatable and searchable, and the choices of
a selection.

#### Scenario: A generator reads the classes
- **WHEN** a signed-in request asks for `contentClasses`
- **THEN** every class of the schema is listed with its type name in the naming style of the siteaccess, and every
  attribute the schema shows with its field name and the type of that field

#### Scenario: Only some classes
- **WHEN** the request names `identifiers`
- **THEN** only those of them that the schema shows are listed; a class that is excluded or not defined is left out

#### Scenario: Hidden attributes stay hidden
- **WHEN** an attribute is hidden by `HiddenFieldList[]` or by its datatype in `HiddenDatatypeList[]`
- **THEN** it is not among the fields of its class

### Requirement: The classes are answered where introspection is allowed
The list SHALL be answered exactly where introspection is allowed for the request, and refused with the code
`INTROSPECTION_DISABLED` elsewhere.

#### Scenario: Anonymous request with the default setting
- **WHEN** an anonymous request asks for `contentClasses` and introspection is allowed for signed-in requests only
- **THEN** the answer is the error `INTROSPECTION_DISABLED`

#### Scenario: Introspection switched off
- **WHEN** introspection is disabled for the siteaccess
- **THEN** only the console gets the list
