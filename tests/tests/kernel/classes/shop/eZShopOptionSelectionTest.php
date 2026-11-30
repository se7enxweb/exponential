<?php
/**
 * Option handling of the shop's basket and wish list: which ids a form may name.
 *
 * No database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 * @group shop
 */

require_once dirname( __DIR__, 5 ) . '/kernel/private/classes/runnable/moduleview.php';
require_once dirname( __DIR__, 5 ) . '/kernel/private/classes/views/shop/wishlist.php';

use Exponential\View\Kernel\Shop\Wishlist;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('shop')]
class eZShopOptionSelectionTest extends PHPUnit\Framework\TestCase
{
    public static function postedItemIDsProvider()
    {
        return array(
            'null' => array( null, array() ),
            'a string' => array( '5', array() ),
            'empty list' => array( array(), array() ),
            'mixed list' => array( array( '5', 7, '5abc', '', '-1', array( '3' ), '0' ), array( 5, 7 ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('postedItemIDsProvider')]
    public function testPostedItemIDs( $posted, array $expected )
    {
        $this->assertSame( $expected, Wishlist::postedItemIDs( $posted ) );
    }

    public static function sameOptionSelectionProvider()
    {
        $item = array(
            array( 'object_attribute_id' => 5, 'option_item_id' => '1' ),
            array( 'object_attribute_id' => 6, 'option_item_id' => '2' ),
        );
        return array(
            'single ids' => array( $item, array( 5 => '1', 6 => '2' ), true ),
            'lists' => array( $item, array( 5 => array( '1' ), 6 => array( '2' ) ), true ),
            'other single id' => array( $item, array( 5 => '1', 6 => '3' ), false ),
            'other id in a list' => array( $item, array( 5 => array( '1' ), 6 => array( '3' ) ), false ),
            'other attribute' => array( $item, array( 5 => '1', 7 => '2' ), false ),
            'attribute missing' => array( $item, array( 5 => array( '1', '2' ) ), false ),
            'nothing posted' => array( $item, array(), false ),
            'no options at all' => array( array(), array(), true ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('sameOptionSelectionProvider')]
    public function testIsSameOptionSelection( array $itemOptions, array $optionList, bool $same )
    {
        $this->assertSame( $same, eZShopFunctions::isSameOptionSelection( $itemOptions, $optionList ) );
    }

    protected function tearDown(): void
    {
        unset( $GLOBALS['eZContentObjectContentObjectCache'][990101] );
    }

    public static function missingOptionProvider()
    {
        return array(
            'empty list' => array( array() ),
            'not a list' => array( 'x' ),
            'another attribute' => array( array( 'size' => '3' ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('missingOptionProvider')]
    public function testAValidatedAttributeWithoutOptionGetsNull( $optionList )
    {
        $expected = dirname( __DIR__, 5 ) . '/kernel/shop/ezshopoperationcollection.php';
        $actual = ( new ReflectionClass( 'eZShopOperationCollection' ) )->getFileName();
        if ( realpath( $actual ) !== realpath( $expected ) )
            $this->markTestSkipped( 'eZShopOperationCollection is loaded from ' . $actual );

        $priceType = $this->createStub( eZDataType::class );
        $priceType->method( 'isA' )->willReturn( 'ezprice' );
        $price = $this->createStub( eZPrice::class );
        $price->method( 'attribute' )->willReturnCallback( static fn( $name ) => $name === 'price' ? 10.0 : 'EUR' );
        $priceAttribute = $this->createStub( eZContentObjectAttribute::class );
        $priceAttribute->method( 'dataType' )->willReturn( $priceType );
        $priceAttribute->method( 'content' )->willReturn( $price );

        $recorded = array();
        $optionType = $this->createStub( eZDataType::class );
        $optionType->method( 'isA' )->willReturn( 'ezoption' );
        $optionType->method( 'isAddToBasketValidationRequired' )->willReturn( true );
        $classAttribute = $this->createStub( eZContentClassAttribute::class );
        $classAttribute->method( 'attribute' )->willReturn( 'Size' );
        $optionAttribute = $this->createStub( eZContentObjectAttribute::class );
        $optionAttribute->method( 'dataType' )->willReturn( $optionType );
        $optionAttribute->method( 'attribute' )->willReturn( 77 );
        $optionAttribute->method( 'contentClassAttribute' )->willReturn( $classAttribute );
        $optionAttribute->method( 'validateAddToBasket' )->willReturnCallback(
            function ( $data, &$errors ) use ( &$recorded )
            {
                $recorded[] = $data;
                return eZInputValidator::STATE_INVALID;
            } );

        $object = $this->createStub( eZContentObject::class );
        $object->method( 'attribute' )->willReturn( 1 );
        $object->method( 'contentObjectAttributes' )->willReturn( array( $priceAttribute, $optionAttribute ) );
        $GLOBALS['eZContentObjectContentObjectCache'][990101] = $object;

        $warnings = array();
        set_error_handler( function ( $no, $message ) use ( &$warnings ) {
            $warnings[] = $message;
            return true;
        }, E_WARNING );
        try
        {
            $result = ( new eZShopOperationCollection() )->addToBasket( 990101, $optionList, 1 );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertSame( eZModuleOperationInfo::STATUS_CANCELLED, $result['status'] );
        $this->assertSame( 'validation', $result['reason'] );
        $this->assertSame( array( null ), $recorded );
        $this->assertSame( array(), $warnings );
    }
}
