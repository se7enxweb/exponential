<?php
/**
 * The module graphql: the GraphQL API with the session of the web interface (doc/eng-us/features/6.0/graphql.md).
 *
 *   graphql/playground   Setup > GraphQL: the end points, the schema and a playground to run queries (policy
 *                        graphql/playground); the status per siteaccess, the limits, the response cache, the
 *                        persisted queries and the API keys, changed with the policy graphql/administrate
 *   graphql/query        the session end point: a query as the signed-in user, JSON (policy graphql/query); the
 *                        playground posts to it
 *   graphql/token        the form token of the session, JSON, GET only (policy graphql/query): a server that draws
 *                        a page for the session (react_media) reads it first, then posts to graphql/query with it
 *
 * Both answer 404 while the API is switched off in the siteaccess (graphql.ini [GraphQLSettings] Enabled).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'GraphQL',
                 'variable_params' => false );

$ViewList = array();

$ViewList['playground'] = array(
    'functions' => array( 'playground' ),
    'script' => 'playground.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );

$ViewList['query'] = array(
    'functions' => array( 'query' ),
    'script' => 'query.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );

$ViewList['token'] = array(
    'functions' => array( 'query' ),
    'script' => 'token.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );

$FunctionList = array();
// Open the playground of Setup > GraphQL
$FunctionList['playground'] = array();
// Run GraphQL queries with the session of the web interface (graphql/query)
$FunctionList['query'] = array();
// Switch the API and its mutations on and off per siteaccess, clear its response cache, remove persisted queries and
// see the API keys of every user in Setup > GraphQL
$FunctionList['administrate'] = array();

?>
