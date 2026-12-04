# api/tron Specification

## Purpose

Lets agent frameworks and generated clients read tron's tool catalogue through the API contract and detect changes by
hash.

## Requirements

### Requirement: Only where tron is installed
The set `tron` SHALL be available only when the classes `tronRegistry`, `tronTool`, `tronFactory` and `tronKernel`
exist, and SHALL read the tools from tron's registry.

#### Scenario: No tron
- **WHEN** the tron extension is not installed
- **THEN** the set is not in the reference document and `exp:tron:catalogue:export` exits 1

### Requirement: Tools filtered by the requester's policies
`tron.tools`, `tron.tool` and `tron.catalogueHash` SHALL need `tron/use`, SHALL never be shown to a public request, and
SHALL list a tool only when the requester holds the tool's policy with `yes`, or `limited` where the tool declares
`limitedOk`.

#### Scenario: A tool the user may not run
- **WHEN** a user with `tron/use` but without `content/remove` asks for `content_node_remove`
- **THEN** the answer is 404 and the tool is not in that user's catalogue or hash

### Requirement: Recomputable hashes
Each tool SHALL carry the first 16 hexadecimal digits of the SHA-256 of its entry without the hash as canonical JSON
(keys sorted by byte, no white space, slashes and Unicode unescaped), and the catalogue SHALL carry the SHA-256 (16
digits) of the lines `<name> <hash>` of its tools sorted by name, joined by a line feed.

#### Scenario: A schema changes
- **WHEN** the input schema of one tool changes
- **THEN** that tool's hash and the catalogue hash change, and every other tool's hash stays the same
