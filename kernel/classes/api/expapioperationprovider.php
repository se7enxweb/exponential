<?php
/**
 * A provider of operations of the API contract (doc/eng-us/headless/feature-sets.md): what the kernel or an extension
 * adds to the one contract beside the content classes. Every operation it describes is served at
 * /api/content/v1/<set>/... (REST) and as the root field <set><Operation> of the GraphQL API, appears in the OpenAPI
 * document and in the SDL, counts in the schema hash and is checked by exp:api:contract:check, all from the same
 * descriptor, so the two formats cannot drift.
 *
 * Registered in rest.ini [ApiOperationSettings] ProviderList[]; its set is served only where
 * [ApiOperationSettings] EnabledSetList[] names it (none by default: every set is off until switched on).
 *
 * An operation descriptor (expApiOperation::normalise() checks it):
 *
 *   'id'         '<set>.<name>' (lower camel case parts: search.suggest, media.srcset)
 *   'kind'       'query' (reads; GET) or 'mutation' (changes; POST, PUT, PATCH or DELETE)
 *   'http'       array( method, path below the set: '/suggest', '/items/{id}' ); '{name}' takes an input property
 *   'summary'    one sentence
 *   'input'      JSON Schema (type object) of the arguments; '$ref' => '#/components/schemas/<Name>' may name a schema
 *                of schemas()
 *   'output'     JSON Schema of the answer, usually array( '$ref' => '#/components/schemas/<Name>' )
 *   'policy'     array( module, function ): who may see and call it; 'public' for everybody, 'user' for signed-in users
 *   'scope'      the API key scope it needs (rest.ini [ApiKeySettings] Scopes[]); default read for a query, edit for a
 *                mutation
 *   'handler'    a callable: function( array $input, expApiOperationCall $call ): array|scalar the answer
 *   'deprecated' null, or the reason (OpenAPI deprecated, GraphQL @deprecated; the contract check allows the removal)
 *   'internal'   true: never shown to a public request (anonymous or a public read key)
 *   'events'     the event kinds it can emit (documentation and the event registry)
 *   'access'     optional: function( eZUser $user ): bool, a check beside the policy (a limitation the policy alone
 *                cannot express, such as ezjscore/call with a FunctionList); false hides and refuses the operation
 *   'name'       optional: the GraphQL field and operationId when it is not <set><Name> (a set that took over fields
 *                defined before the catalogue: migration.list keeps migrations); it starts with the set
 *
 * A provider whose set emits events of its own kinds implements expApiOperationEventProvider.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expApiOperationProvider
{
    /**
     * @return string the set this provider serves: lower case letters, digits and dashes (search, media, health ...)
     */
    public function set();

    /**
     * @return string a one-line description of the set (the OpenAPI tag)
     */
    public function description();

    /**
     * @return string the version of the provider: a new one changes the schema hash
     */
    public function version();

    /**
     * @return bool the provider can answer here (its extension is active, its tables exist)
     */
    public function isAvailable();

    /**
     * @return array[] the operation descriptors
     */
    public function operations();

    /**
     * @return array component name (PascalCase, prefixed by the set: SearchSuggestion) => JSON Schema
     */
    public function schemas();
}

?>
