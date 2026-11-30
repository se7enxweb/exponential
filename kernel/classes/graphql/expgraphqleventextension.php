<?php
/**
 * A schema extension (expGraphQLSchemaExtension, graphql.ini SchemaExtensionList[]) that registers event kinds of its
 * package for the event journal of the GraphQL API (doc/eng-us/features/6.0/graphql.md, "Event kinds of packages").
 * Webhooks and subscriptions deliver an event of such a kind only to who asks for it by name or by its namespace; the
 * package notes its events with expGraphQLEventListener::packageEvent().
 *
 * The declaration, kind => definition:
 *
 *   'newsletter.subscription.confirmed' => array(
 *       'description' => 'A subscription to a newsletter list was confirmed.',
 *       'object' => true,                        // bound to a content object: who may read it hears it
 *       'policy' => array( 'newsletter', 'index' ),  // or null; with a policy only unlimited access to it hears it
 *       'fields' => array( 'listId' => 'int', 'status' => 'string' ),  // int, string, bool, int[], string[]
 *   )
 *
 * A kind has at least two dot-separated segments of lower-case letters and digits (the first by convention the
 * package), at most 64 characters; object, policy or both; at most 20 fields named like listId. A declaration that
 * breaks a rule, or a kind another extension declared first, is refused and listed by exp:graphql:status.
 *
 * The fields are the review point that keeps person data out of the journal and of every webhook: they carry ids and
 * states, never addresses, names or free text a person wrote. The kernel cannot judge a value; it keeps only what is
 * declared, of the declared type.
 *
 * @since 6.0.15
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expGraphQLEventExtension
{
    /**
     * @return array kind => array( description (string), object (bool), policy (array( module, function ) or null),
     *               fields (name => int|string|bool|int[]|string[]) )
     */
    public function eventKinds();
}

?>
