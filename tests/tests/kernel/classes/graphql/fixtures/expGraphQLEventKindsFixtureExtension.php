<?php
/**
 * A schema extension that declares event kinds, for the tests of package event kinds: test.thing.happened (bound to
 * a content object) and test.account.changed (bound to the policy user/selfedit). The declaration can be replaced to
 * test what the registry refuses; isAvailable() can be switched off.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expGraphQLEventKindsFixtureExtension implements expGraphQLSchemaExtension, expGraphQLEventExtension
{
    /** @var array|null the declaration (null: the two kinds above) */
    public $kinds;

    /** @var bool */
    public $available = true;

    /** @var string */
    public $name = 'test/events';

    /**
     * @param array|null $kinds
     * @param string $name
     */
    public function __construct( ?array $kinds = null, $name = 'test/events' )
    {
        $this->kinds = $kinds;
        $this->name = $name;
    }

    public static function defaultKinds()
    {
        return array(
            'test.thing.happened' => array( 'description' => 'A thing happened to the content.', 'object' => true, 'policy' => null,
                                            'fields' => array( 'listId' => 'int', 'state' => 'string', 'confirmed' => 'bool',
                                                               'tagIds' => 'int[]', 'labels' => 'string[]' ) ),
            'test.account.changed' => array( 'description' => 'An account changed.', 'object' => false, 'policy' => array( 'user', 'selfedit' ),
                                             'fields' => array( 'accountId' => 'int' ) ),
        );
    }

    public function isAvailable() { return $this->available; }
    public function name() { return $this->name; }
    public function queryFields( expGraphQLTypes $types ) { return array(); }
    public function locationFields( expGraphQLTypes $types ) { return array(); }
    public function datatypes() { return array(); }
    public function fieldMapping( array $attribute, expGraphQLTypes $types ) { return null; }

    public function eventKinds()
    {
        return $this->kinds === null ? self::defaultKinds() : $this->kinds;
    }
}

?>
