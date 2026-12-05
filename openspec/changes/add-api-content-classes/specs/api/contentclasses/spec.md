# api/contentclasses Specification

## ADDED Requirements

### Requirement: Definitions, never content
The set `contentclasses` SHALL answer class and attribute definitions only, and SHALL NOT answer a default value, a
datatype setting or a field value of any object.

#### Scenario: An attribute with a default text
- **WHEN** `contentclasses.get` answers a class whose ezstring attribute has a default text
- **THEN** the attribute carries its identifier, datatype, names, placement, category and flags, and no default text

### Requirement: A read never writes
The set SHALL answer the stored remote id of a class, and null when there is none, without storing a new one.

#### Scenario: Classes read twice
- **WHEN** every class is read through `contentclasses.list`
- **THEN** the number of classes without a remote id is the same before and after

### Requirement: A fixed path before a parameter
The REST routes of the operation catalogue SHALL try a path with a literal segment before a path with a parameter at
the same position.

#### Scenario: The class groups
- **WHEN** `GET /api/content/v1/contentclasses/groups` is requested
- **THEN** `contentclasses.groups` answers, not `contentclasses.get` with the id `groups`

### Requirement: Bridged functions deprecated, not removed
A bridged function named in `[EzjscoreBridgeSettings] SupersededFunctionList[]` SHALL stay an operation of the set
`services` and SHALL be marked deprecated with the operation to use instead.

#### Scenario: services.expclass.get
- **WHEN** the set `services` is listed with `expclass::get` allowlisted and superseded by `contentclasses.get`
- **THEN** `services.expclass.get` is there, deprecated with "Use the operation contentclasses.get instead."

### Requirement: Administrators only
Every operation SHALL need `class/*` and never be public.

#### Scenario: An editor without the class module
- **WHEN** an editor with `content/read` and `content/edit` but no `class/*` asks for the operation list
- **THEN** no operation of the set `contentclasses` is in it
