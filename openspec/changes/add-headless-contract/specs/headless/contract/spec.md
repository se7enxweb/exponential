# headless/contract Specification (delta)

## ADDED Requirements

### Requirement: The headless APIs are on in a default installation
A new installation and an upgraded one SHALL answer the GraphQL API and the content REST API of every siteaccess
without a setting, and SHALL stop answering them (404) when the site switches the API off.

#### Scenario: Default installation
- **WHEN** a request asks a default installation for `/api/content/v1/version`
- **THEN** the answer is 200 with the API version and both schema hashes

#### Scenario: Switched off
- **WHEN** the site has switched the GraphQL API off for a siteaccess
- **THEN** `/api/graphql`, `/api/content/v1/*` and `/api/openapi.json` answer 404 in that siteaccess

### Requirement: Anonymous requests read the public contract
The OpenAPI document, the SDL and the class list SHALL be answered to an anonymous request, with only the classes
and fields the anonymous user may read, and never the user accounts, the user groups or the settings classes.

#### Scenario: Anonymous OpenAPI document
- **WHEN** an anonymous request asks for `/api/openapi.json`
- **THEN** the document lists the classes the anonymous role may read and none of the internal classes

#### Scenario: Same rule in both formats
- **WHEN** the same requester reads the OpenAPI document and the SDL
- **THEN** both show the same classes, fields and nullability

### Requirement: A removed field stays deprecated for one version
When an attribute is removed from a class the contract shows, the field SHALL stay in both formats as deprecated, with
its type, reading null (or the empty value of a type without null), until the installation runs a later release; the
class edit SHALL warn before the removal.

#### Scenario: Attribute removed
- **WHEN** an administrator removes the attribute `short_title` of the class `article` and stores the class
- **THEN** the class edit warned that the field leaves the API contract, and the contract still has
  `article.short_title`, deprecated, with its type, its value null

#### Scenario: Next release
- **WHEN** the installation is upgraded to the next release
- **THEN** the field is no longer in the contract, and the contract check against the previous contract passes

### Requirement: A breaking contract change fails the check
The contract check SHALL exit with a failure for a removed class or path, a field removed without deprecation, or a
field whose type or nullability changed, and CI SHALL fail on it.

#### Scenario: Pull request removes a field
- **WHEN** a pull request changes the core contract so that a field disappears that was not deprecated
- **THEN** the contract job of CI fails and names the field

### Requirement: A key can be narrowed to classes and sections
A personal API key SHALL be limited to the classes and sections its owner chose, in every API and in the contract
documents it reads.

#### Scenario: Key for one class
- **WHEN** a key limited to the class `article` reads `/api/openapi.json` and `/api/content/v1/classes/folder/items`
- **THEN** the document lists only `article`, and the folder items are refused as for a class the key may not read

### Requirement: The default installation needs no Node.js
The installation, its upgrade and the contract tests SHALL run where no node, npm, npx, yarn, pnpm or bun exists.

#### Scenario: Container without Node
- **WHEN** CI installs Exponential in a container without those binaries and runs the contract tests
- **THEN** the installation succeeds and every contract test passes

### Requirement: Clients are generated from the contract
For each supported language a client SHALL be generated from the contract and released by CI, never written by hand.

#### Scenario: New kernel contract
- **WHEN** the core contract of a kernel release changes
- **THEN** each client repository's CI regenerates the client from it, builds and tests it, and releases a new version
