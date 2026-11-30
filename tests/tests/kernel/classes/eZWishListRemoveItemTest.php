<?php
/**
 * File containing the eZWishListRemoveItemTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 * @group database
 */

require_once dirname( __DIR__, 4 ) . '/kernel/private/classes/runnable/moduleview.php';
require_once dirname( __DIR__, 4 ) . '/kernel/private/classes/views/shop/wishlist.php';

use Exponential\View\Kernel\Shop\Wishlist;

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZWishListRemoveItemTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    private $savedPost;
    private $savedUserID;

    protected function tearDown(): void
    {
        if ( $this->savedPost !== null )
            $_POST = $this->savedPost;
        if ( $this->savedUserID !== null )
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $this->savedUserID ), $this->savedUserID, eZUser::NO_SESSION_REGENERATE );
        $this->savedPost = $this->savedUserID = null;
        parent::tearDown();
    }

    /**
     * Runs the wish list view as user 14 with the given POST data.
     *
     * @return array redirect (the recorded redirect target or null) and warnings (messages of E_WARNING)
     */
    protected function runView( array $post )
    {
        if ( $this->savedPost === null )
        {
            $this->savedPost = $_POST;
            $this->savedUserID = (int)eZUser::currentUserID();
        }
        $_POST = $post;
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );

        $module = new class
        {
            public $redirect = null;

            public function redirectTo( $uri )
            {
                $this->redirect = $uri;
            }

            public function functionURI( $function )
            {
                return '/shop/' . $function;
            }
        };

        $warnings = array();
        set_error_handler( function ( $no, $message ) use ( &$warnings ) {
            $warnings[] = $message;
            return true;
        }, E_WARNING );
        try
        {
            Wishlist::create( '' )->run( array( 'Params' => array( 'Module' => $module, 'Offset' => 0 ), 'Module' => $module ) );
        }
        finally
        {
            restore_error_handler();
        }

        return array( 'redirect' => $module->redirect, 'warnings' => $warnings );
    }

    /**
     * Creates a wish list of user 14 and one item in each of four product
     * collections: that wish list, another user's wish list, a basket and an order.
     *
     * @return array wishlist (eZWishList) and the item ids own, otherWishList, basket, order
     */
    protected function fixture()
    {
        $collectionIDs = array();
        for ( $i = 0; $i < 4; $i++ )
        {
            $collection = eZProductCollection::create();
            $collection->store();
            $collectionIDs[] = (int)$collection->attribute( 'id' );
        }

        $wishList = new eZWishList( array( 'user_id' => 14, 'productcollection_id' => $collectionIDs[0] ) );
        $wishList->store();
        $otherWishList = new eZWishList( array( 'user_id' => 10, 'productcollection_id' => $collectionIDs[1] ) );
        $otherWishList->store();
        $basket = new eZBasket( array( 'session_id' => 'wishlist-test', 'productcollection_id' => $collectionIDs[2], 'order_id' => 0 ) );
        $basket->store();
        $order = new eZOrder( array( 'user_id' => 10, 'productcollection_id' => $collectionIDs[3], 'is_temporary' => 0, 'created' => time() ) );
        $order->store();

        $itemIDs = array();
        foreach ( $collectionIDs as $collectionID )
        {
            $item = new eZProductCollectionItem( array(
                'productcollection_id' => $collectionID,
                'contentobject_id' => 1,
                'item_count' => 1,
                'price' => 50,
                'is_vat_inc' => 1,
                'vat_value' => 19.6,
                'discount' => 0,
                'name' => __CLASS__ ) );
            $item->store();
            $itemIDs[] = (int)$item->attribute( 'id' );
        }

        return array(
            'wishlist' => $wishList,
            'own' => $itemIDs[0],
            'otherWishList' => $itemIDs[1],
            'basket' => $itemIDs[2],
            'order' => $itemIDs[3] );
    }

    public function testRemoveItemLeavesItemsOfOtherCollections()
    {
        $f = $this->fixture();
        foreach ( array( 'otherWishList', 'basket', 'order' ) as $key )
        {
            $this->assertFalse( $f['wishlist']->removeItem( $f[$key] ), $key );
            $this->assertInstanceOf( 'eZProductCollectionItem', eZProductCollectionItem::fetch( $f[$key] ), $key );
        }
    }

    public function testRemoveItemRemovesAnOwnItem()
    {
        $f = $this->fixture();
        $this->assertTrue( $f['wishlist']->removeItem( $f['own'] ) );
        $this->assertNull( eZProductCollectionItem::fetch( $f['own'] ) );
    }

    public function testRemoveItemOfAnUnknownIdReturnsFalse()
    {
        $f = $this->fixture();
        $unknown = max( $f['own'], $f['otherWishList'], $f['basket'], $f['order'] ) + 1000;
        $this->assertFalse( $f['wishlist']->removeItem( $unknown ) );
    }

    public function testTheAddActionDoesNotTakeAnItemWithAnotherOptionAsTheSame()
    {
        eZPersistentObject::removeObject( eZWishList::definition(), array( 'user_id' => 14 ) );
        $f = $this->fixture();
        $itemID = $f['own'];
        $option = new eZProductCollectionItemOption( array(
            'item_id' => $itemID, 'option_item_id' => 1, 'name' => 'Size', 'value' => 'L', 'price' => 0, 'object_attribute_id' => 77 ) );
        $option->store();
        $collectionID = (int)$f['wishlist']->attribute( 'productcollection_id' );

        // an option field that carries a single value instead of a list of options per attribute
        $r = $this->runView( array( 'ActionAddToWishList' => '1', 'ContentObjectID' => '1', 'eZOption' => 'x' ) );
        $this->assertNotNull( $r['redirect'] );
        $this->assertSame( array(), $r['warnings'] );
        $collection = eZProductCollection::fetch( $collectionID );
        $this->assertCount( 2, $collection->itemList( false ), 'added as an item without options' );
        $this->assertCount( 1, eZProductCollectionItemOption::fetchList( $itemID, false ), 'the existing item is left alone' );
    }

    public function testTheRemoveActionOfTheViewSurvivesBadInput()
    {
        // the view works on the first wish list of the user: leave only the one of the fixture
        eZPersistentObject::removeObject( eZWishList::definition(), array( 'user_id' => 14 ) );
        $f = $this->fixture();
        $max = max( $f['own'], $f['otherWishList'], $f['basket'], $f['order'] );
        $r = $this->runView( array( 'RemoveProductItemButton' => '1', 'RemoveProductItemDeleteList' => array(
            (string)$f['own'], (string)$f['basket'], (string)( $max + 1000 ), array( '1' ), $f['own'] . 'abc' ) ) );
        $this->assertNotNull( $r['redirect'] );
        $this->assertSame( array(), $r['warnings'] );
        $this->assertNull( eZProductCollectionItem::fetch( $f['own'] ) );
        $this->assertInstanceOf( 'eZProductCollectionItem', eZProductCollectionItem::fetch( $f['basket'] ) );

        $r = $this->runView( array( 'RemoveProductItemButton' => '1', 'RemoveProductItemDeleteList' => 'x' ) );
        $this->assertNotNull( $r['redirect'] );
        $this->assertSame( array(), $r['warnings'] );
        $this->assertInstanceOf( 'eZProductCollectionItem', eZProductCollectionItem::fetch( $f['otherWishList'] ) );
    }
}
