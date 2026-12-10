<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * A condition is `when: { all: [ test, … ] }`, every test must hold. Pure: structure checks and evaluation over
 * prepared facts, never a query. D:add-workflow-condition-transitions/2
 */
class expWorkflowCondition
{
    const MAX_TESTS = 20;

    const TESTS = array( 'filled', 'alt_text', 'relation', 'related' );

    /** Test => datatypes it makes sense on (`filled` fits any). */
    const DATATYPES = array(
        'alt_text' => array( 'ezimage' ),
        'relation' => array( 'ezobjectrelation', 'ezobjectrelationlist' ),
    );

    /**
     * Structure findings only.
     * @param mixed $when
     * @return array[] Each array( 'key' => string, 'params' => array )
     */
    public static function findings( $when )
    {
        $all = self::allOf( $when );
        if ( $all === null || count( $all ) === 0 )
            return array( array( 'key' => 'condition_missing', 'params' => array() ) );

        $findings = array();
        if ( count( $all ) > self::MAX_TESTS )
            $findings[] = array( 'key' => 'condition_too_many', 'params' => array( 'count' => count( $all ), 'max' => self::MAX_TESTS ) );

        foreach ( $all as $i => $test )
        {
            if ( !is_array( $test ) || !isset( $test['test'] ) || !is_string( $test['test'] ) )
                $findings[] = array( 'key' => 'condition_test_invalid', 'params' => array( 'index' => $i + 1 ) );
            elseif ( !in_array( $test['test'], self::TESTS, true ) )
                $findings[] = array( 'key' => 'condition_unknown_test', 'params' => array( 'test' => $test['test'] ) );
            elseif ( !self::isWellFormed( $test ) )
                $findings[] = array( 'key' => 'condition_test_invalid', 'params' => array( 'index' => $i + 1 ) );
        }
        return $findings;
    }

    /** @return array[] The tests, or array() when the condition has any finding. */
    public static function tests( $when )
    {
        if ( count( self::findings( $when ) ) > 0 )
            return array();
        return self::allOf( $when );
    }

    /** @param array $facts See D3: array( 'attributes' => array( id => … ), 'related' => array( class, … ) ) */
    public static function holds( $when, array $facts )
    {
        $tests = self::tests( $when );
        return count( $tests ) > 0 && count( self::unmet( $when, $facts ) ) === 0;
    }

    /** @return array[] The tests that do not hold, in order. */
    public static function unmet( $when, array $facts )
    {
        $unmet = array();
        foreach ( self::tests( $when ) as $test )
        {
            if ( !self::testHolds( $test, $facts ) )
                $unmet[] = $test;
        }
        return $unmet;
    }

    /** @return array[]|null The `all` list when it is a list, else null. */
    private static function allOf( $when )
    {
        if ( !is_array( $when ) || !isset( $when['all'] ) || !is_array( $when['all'] ) )
            return null;
        $all = $when['all'];
        return array_keys( $all ) === range( 0, count( $all ) - 1 ) || count( $all ) === 0 ? $all : null;
    }

    private static function isWellFormed( array $test )
    {
        $keys = array_keys( $test );
        sort( $keys );
        if ( $test['test'] === 'related' )
        {
            if ( $keys !== array( 'test' ) && $keys !== array( 'class', 'test' ) )
                return false;
            return !array_key_exists( 'class', $test ) || is_string( $test['class'] );
        }
        return $keys === array( 'attribute', 'test' ) && is_string( $test['attribute'] ) && $test['attribute'] !== '';
    }

    private static function testHolds( array $test, array $facts )
    {
        if ( $test['test'] === 'related' )
        {
            $related = isset( $facts['related'] ) && is_array( $facts['related'] ) ? $facts['related'] : array();
            $class = $test['class'] ?? '';
            return $class === '' ? count( $related ) > 0 : in_array( $class, $related, true );
        }

        $attribute = $facts['attributes'][$test['attribute']] ?? null;
        if ( !is_array( $attribute ) )
            return false;
        switch ( $test['test'] )
        {
            case 'filled':
                return !empty( $attribute['filled'] );
            case 'alt_text':
                return !empty( $attribute['alt_text'] );
            default:
                return (int) ( $attribute['relations'] ?? 0 ) > 0;
        }
    }
}
