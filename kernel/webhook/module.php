<?php
/**
 * The module webhook: the policy functions of the webhooks of the installation (graphql.ini [GraphQLWebhooks],
 * expGraphQLWebhooks). It has no views; the webhooks are managed in Setup > GraphQL (section Webhooks), by the feature
 * set webhooks of the API (doc/eng-us/headless/webhooks-api.md) and by ./console exp:graphql:webhooks.
 *
 *   webhook/read     see the end points (address without its query and user part), their state, the delivery log and
 *                    the event kinds
 *   webhook/manage   add, change and remove end points, give one a new signing secret, send a test, send deliveries
 *                    again; includes webhook/read
 *
 * Upgrade path: a role with graphql/administrate keeps both (expGraphQLWebhooks::mayRead(), mayManage()), so nobody
 * loses access when these functions appear; grant webhook/read or webhook/manage to give the webhooks without the
 * rest of graphql/administrate.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'Webhooks',
                 'variable_params' => false );

$ViewList = array();

$FunctionList = array();
// See the webhook end points, their state, the delivery log and the event kinds
$FunctionList['read'] = array();
// Add, change and remove webhook end points, rotate their signing secrets, send tests and send deliveries again
$FunctionList['manage'] = array();

?>
