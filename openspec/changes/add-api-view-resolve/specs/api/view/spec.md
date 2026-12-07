# api/view Specification

## Purpose

Lets front ends that copy a design learn what the site's design renders for an address through the API contract.

## Requirements

### Requirement: The kernel's own override matching
`view.resolve` SHALL report the override of `node/view/<viewMode>.tpl` that `content/view` would render, matched with
the design keys of `eZNodeviewfunctions::nodeViewKeys()` by `eZTemplateDesignResource::matchingOverride()` against
`eZTemplateDesignResource::overrideArray()` of the request's siteaccess.

#### Scenario: A frontpage
- **WHEN** override.ini of the siteaccess has a block full_frontpage with Source node/view/full.tpl and
  Match[class_identifier]=frontpage, and the address is the alias of a frontpage
- **THEN** the answer is kind content with override.block full_frontpage and override.conditions
  {"class_identifier":"frontpage"}

#### Scenario: No override
- **WHEN** no block matches the location
- **THEN** override is null and template names node/view/<viewMode>.tpl of the first design that has it

### Requirement: View parameters
`view.resolve` SHALL read the view parameters of the path as the web kernel does and answer the path without them.

#### Scenario: An offset
- **WHEN** the path is /Some/Page/(offset)/10
- **THEN** path is /Some/Page and viewParameters is {"offset":10}

### Requirement: Nothing hidden leaks
`view.resolve` SHALL answer kind notFound with status 404 and no node for a location the requester may not read, of a
class the contract does not show, or hidden where the siteaccess does not show hidden locations.

#### Scenario: A hidden location, anonymously
- **WHEN** an anonymous request resolves the address of a hidden location in a siteaccess with ShowHiddenNodes=false
- **THEN** the answer is notFound
