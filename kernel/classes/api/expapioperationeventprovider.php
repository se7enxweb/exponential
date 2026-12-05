<?php
/**
 * A provider of operations (expApiOperationProvider) whose set also emits events of its own kinds into the event
 * journal (doc/eng-us/headless/events.md). The kinds are declared as a package's kinds are
 * (expGraphQLEventExtension: description, object, policy, fields), registered while the set is served, so webhooks,
 * subscriptions and the feed of the set events offer them with no new plumbing. The set notes an event with
 * expGraphQLEventListener::packageEvent().
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expApiOperationEventProvider extends expApiOperationProvider
{
    /**
     * @return array kind => array( description (string), object (bool), policy (array( module, function ) or null),
     *               fields (name => int|string|bool|int[]|string[]) ), as expGraphQLEventExtension::eventKinds()
     */
    public function eventKinds();
}

?>
