# api/urlaliases Specification

## ADDED Requirements

### Requirement: The pages' own actions
The set `urlaliases` SHALL change aliases and wildcards only through the functions the URL alias pages use, so the
cleanup of the text, the caches cleared and the audit event `content.urlalias.change` are the same.

#### Scenario: An alias with special characters
- **WHEN** `urlaliases.node.add` is called with `Proof Alias Ünïcode`
- **THEN** the stored alias is the text the page would store, and `cleanedFrom` names the text asked for

### Requirement: Only the node's own aliases
`urlaliases.node.remove` SHALL remove only a custom alias of the node named in the request, and SHALL answer 404 for any
other key.

#### Scenario: A key of another node
- **WHEN** the key of a custom alias of node 61 is removed through node 60
- **THEN** the answer is 404 and nothing is removed

### Requirement: Administrators only, no bulk removal
Every operation SHALL need `content/urltranslator` and never be public; changes SHALL need the scope `edit`; the set
SHALL NOT remove every alias or every wildcard in one call.

#### Scenario: An editor without the URL translator
- **WHEN** an editor without `content/urltranslator` asks for the operation list
- **THEN** no operation of the set `urlaliases` is in it
