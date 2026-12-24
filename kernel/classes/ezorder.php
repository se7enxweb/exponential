<?php
/**
 * File containing the eZOrder class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZOrder ezorder.php
  \brief eZOrder handles orders
  \ingroup eZKernel

  \sa eZProductCollection eZBasket
*/

class eZOrder extends eZPersistentObject implements expPersistentStoreHooks
{
    public $ProductCollectionID;
    public $IgnoreVAT;
    public $OrderNr;
    public $StatusID;
    public $StatusModified;
    public $StatusModifierID;
    public $AccountIdentifier;
    public $Siteaccess;

    /** @var bool|null whether ezorder has the column siteaccess; null until asked (hasSiteaccessColumn()) */
    protected static $siteaccessColumn = null;

    const SHOW_NORMAL = 0;
    const SHOW_ARCHIVED = 1;
    const SHOW_ALL = 2;

    /** @var int depth of the row writes in progress (expPersistentStoreHooks): stored values are answered meanwhile */
    public $ExpEncryptionStoring = 0;

    /**
     * The value of a field; the personal data of an order of a siteaccess with shop encryption (expEncryptionShop) is
     * decrypted for code that may see it, '' else, and answered as stored while the row is written. The e-mail column
     * then holds a keyed hash; its value is the account's e-mail address.
     *
     * @param string $attr
     * @param bool $noFunction
     * @return mixed
     */
    public function attribute( $attr, $noFunction = false )
    {
        $value = parent::attribute( $attr, $noFunction );
        if ( $this->ExpEncryptionStoring === 0 && is_string( $value ) && class_exists( 'expEncryptionShop' ) )
        {
            if ( ( $attr === 'data_text_1' || $attr === 'data_text_2' ) && strncmp( $value, '$expenc$', 8 ) === 0 )
                return expEncryptionShop::readField( $this, $attr, $value );
            if ( $attr === 'email' && expEncryptionContent::isBlindToken( $value ) )
                return expEncryptionShop::canDecryptOrder( $this ) ? (string)$this->accountEmail() : '';
        }
        return $value;
    }

    /**
     * The value of a field as stored, without decrypting.
     *
     * @param string $attr
     * @return mixed
     */
    public function rawAttribute( $attr )
    {
        return parent::attribute( $attr );
    }

    /** expPersistentStoreHooks: the personal fields of an order are written encrypted when its siteaccess says so. */
    public function beforePersistentStore( $fieldFilters = null )
    {
        $this->ExpEncryptionStoring++;
        if ( $this->ExpEncryptionStoring === 1 && class_exists( 'expEncryptionShop' ) )
        {
            try
            {
                expEncryptionShop::beforeStore( $this );
            }
            catch ( Throwable $e )
            {
                $this->ExpEncryptionStoring--;
                throw $e;
            }
        }
    }

    /** expPersistentStoreHooks: the row is written. */
    public function afterPersistentStore( $fieldFilters = null )
    {
        if ( $this->ExpEncryptionStoring > 0 )
            $this->ExpEncryptionStoring--;
    }

    public function __construct( $row )
    {
        parent::__construct( $row );
        $this->Status = null;
    }

    /**
     * Every column of ezorder, siteaccess included; definition() leaves out what the database does not have yet.
     */
    static function definitionWithAllColumns()
    {
        return array( "fields" => array( "id" => array( 'name' => 'ID',
                                                        'datatype' => 'integer',
                                                        'default' => 0,
                                                        'required' => true ),
                                         "order_nr" => array( 'name' => "OrderNr",
                                                              'datatype' => 'integer',
                                                              'default' => 0,
                                                              'required' => true ),
                                         "is_temporary" => array( 'name' => "IsTemporary",
                                                                  'datatype' => 'integer',
                                                                  'default' => 1,
                                                                  'required' => true ),
                                         "user_id" => array( 'name' => "UserID",
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true,
                                                             'foreign_class' => 'eZUser',
                                                             'foreign_attribute' => 'contentobject_id',
                                                             'multiplicity' => '1..*' ),
                                         "productcollection_id" => array( 'name' => "ProductCollectionID",
                                                                          'datatype' => 'integer',
                                                                          'default' => 0,
                                                                          'required' => true,
                                                                          'foreign_class' => 'eZProductCollection',
                                                                          'foreign_attribute' => 'id',
                                                                          'multiplicity' => '1..*' ),
                                         "data_text_1" => array( 'name' => "DataText1",
                                                                 'datatype' => 'text',
                                                                 'default' => '',
                                                                 'required' => true ),
                                         "data_text_2" => array( 'name' => "DataText2",
                                                                 'datatype' => 'text',
                                                                 'default' => '',
                                                                 'required' => true ),
                                         "account_identifier" => array( 'name' => "AccountIdentifier",
                                                                        'datatype' => 'string',
                                                                        'default' => 'default',
                                                                        'required' => true ),
                                         "created" => array( 'name' => "Created",
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true ),
                                         "ignore_vat" => array( 'name' => "IgnoreVAT",
                                                                'datatype' => 'integer',
                                                                'default' => 0,
                                                                'required' => true ),
                                         "email" => array( 'name' => "Email",
                                                           'datatype' => 'string',
                                                           'default' => '',
                                                           'required' => true ),
                                         "status_id" => array( 'name' => 'StatusID',
                                                               'datatype' => 'integer',
                                                               'default' => 0,
                                                               'required' => false,
                                                               'foreign_class' => 'eZOrderStatus',
                                                               'foreign_attribute' => 'id',
                                                               'multiplicity' => '1..*' ),
                                         "status_modified" => array( 'name' => "StatusModified",
                                                                     'datatype' => 'integer',
                                                                     'default' => 0,
                                                                     'required' => true ),
                                         "status_modifier_id" => array( 'name' => "StatusModifierID",
                                                                        'datatype' => 'integer',
                                                                        'default' => 0,
                                                                        'required' => true,
                                                                        'foreign_class' => 'eZUser',
                                                                        'foreign_attribute' => 'contentobject_id',
                                                                        'multiplicity' => '1..*' ),
                                         "is_archived" => array( 'name' => "IsArchived",
                                                                        'datatype' => 'integer',
                                                                        'default' => 0,
                                                                        'required' => true ),
                                         // the siteaccess (store or site) the order was placed in, '' when not known
                                         // (expOrderSiteaccess, doc/eng-us/features/6.0/order-siteaccess.md)
                                         "siteaccess" => array( 'name' => "Siteaccess",
                                                                'datatype' => 'string',
                                                                'default' => '',
                                                                'required' => false ) ),
                      'function_attributes' => array( 'status_name' => 'statusName',
                                                      'status' => 'statusObject',
                                                      'status_modification_list' => 'statusModificationList',
                                                      'product_items' => 'productItems',
                                                      'product_items_ordered' => 'productItemsOrdered',
                                                      'order_items' => 'orderItems',
                                                      'product_total_inc_vat' => 'productTotalIncVAT',
                                                      'product_total_ex_vat' => 'productTotalExVAT',
                                                      'total_inc_vat' => 'totalIncVAT',
                                                      'total_ex_vat' => 'totalExVAT',
                                                      'user' => 'user',
                                                      'account_view_template' => 'accountViewTemplate',
                                                      'account_information' => 'accountInformation',
                                                      'account_name' => 'accountName',
                                                      'account_email' => 'accountEmail',
                                                      'productcollection' => 'productCollection',
                                                      'order_info' => 'orderInfo',
                                                      'receipt_url' => 'receiptURL',
                                                      'link_url' => 'linkURL',
                                                      'siteaccess_name' => 'siteaccessName',
                                                      'store_name' => 'storeName',
                                                      'siteaccess_url' => 'siteaccessURL',
                                                      'siteaccess_product_urls' => 'siteaccessProductURLs' ),
                      "keys" => array( "id" ),
                      "increment_key" => "id",
                      "class_name" => "eZOrder",
                      "name" => "ezorder" );
    }

    /**
     * The definition of ezorder as the database has it: before the database update has added the column siteaccess
     * (update/database/<engine>/6.0/dbupdate-6.0.0-6.0.15.sql) the order is stored and read without it, so the shop
     * keeps working with the old table. The database is asked once a connection exists (hasSiteaccessColumn()).
     */
    static function definition()
    {
        $definition = self::definitionWithAllColumns();
        if ( self::$siteaccessColumn === null && eZDB::hasInstance() )
            self::hasSiteaccessColumn();
        if ( self::$siteaccessColumn === false )
            unset( $definition['fields']['siteaccess'] );
        return $definition;
    }

    /**
     * Whether ezorder has the column siteaccess, which the database update adds. Asked of the database's own
     * catalogue, never by a query that could fail (a failed query inside a transaction stops the request). Once the
     * column is there the answer is kept for the rest of the process; while it is missing it is asked again on the
     * next call with $refresh, so the update takes effect without a restart.
     *
     * @param bool $refresh ask again even when an answer is kept
     * @return bool
     */
    public static function hasSiteaccessColumn( $refresh = false )
    {
        if ( self::$siteaccessColumn !== null && !$refresh )
            return self::$siteaccessColumn;
        $found = true;
        try
        {
            $db = eZDB::instance();
            $rows = null;
            switch ( $db->databaseName() )
            {
                case 'mysql':
                    $rows = $db->arrayQuery( "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() "
                                           . "AND TABLE_NAME = 'ezorder' AND COLUMN_NAME = 'siteaccess'" );
                    break;
                case 'postgresql':
                    $rows = $db->arrayQuery( "SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema = current_schema() "
                                           . "AND table_name = 'ezorder' AND column_name = 'siteaccess'" );
                    break;
                case 'oracle':
                    $rows = $db->arrayQuery( "SELECT COUNT(*) AS c FROM user_tab_columns WHERE table_name = 'EZORDER' AND column_name = 'SITEACCESS'" );
                    break;
                case 'sqlite':
                    $names = array();
                    foreach ( (array)$db->arrayQuery( 'PRAGMA table_info(ezorder)' ) as $column )
                        $names[] = isset( $column['name'] ) ? $column['name'] : '';
                    $rows = array( array( 'c' => in_array( 'siteaccess', $names, true ) ? 1 : 0 ) );
                    break;
                case 'mongo':
                    // a collection has no columns: only a schema that declares the table without it says no
                    $declared = is_callable( array( $db, 'declaredColumns' ) ) ? (array)$db->declaredColumns( 'ezorder' ) : array();
                    $rows = array( array( 'c' => ( !$declared || isset( $declared['siteaccess'] ) ) ? 1 : 0 ) );
                    break;
                // any other engine is taken to have it
            }
            if ( is_array( $rows ) )
                $found = isset( $rows[0] ) && (int)reset( $rows[0] ) === 1;
        }
        catch ( \Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
        }
        self::$siteaccessColumn = $found;
        return $found;
    }

    /**
     * The name the customer knows the store the order was placed in by (expOrderSiteaccess::storeName()), '' when
     * the order has no siteaccess recorded.
     *
     * @return string
     */
    function storeName()
    {
        return expOrderSiteaccess::storeName( $this->siteaccessName() );
    }

    /**
     * The siteaccess the order was placed in, '' when not known: also before the database update has added the
     * column, so a template can always ask for it.
     *
     * @return string
     */
    function siteaccessName()
    {
        // the property, not attribute(): asking attribute() for a field the definition left out logs an error
        return expOrderSiteaccess::normalize( $this->Siteaccess );
    }

    /**
     * The address the front page of the siteaccess the order was placed in is served at
     * (expOrderSiteaccess::frontURL()), '' when the order has no siteaccess or it is no longer configured.
     *
     * @return string
     */
    function siteaccessURL()
    {
        $url = expOrderSiteaccess::frontURL( $this->siteaccessName() );
        return $url === false ? '' : $url;
    }

    /**
     * Where each product of the order is served on the siteaccess the order was placed in, as the customer saw it
     * (expOrderSiteaccess::productURLs()): contentobject id => URL; a product without one is left out.
     *
     * @return array
     */
    function siteaccessProductURLs()
    {
        return expOrderSiteaccess::productURLs( $this->siteaccessName(), $this->productItems() );
    }

    /*!
     Makes a copy of the product collection it currently points to
     and sets the copied collection as the current collection.
     \note This will store the order with the new product collection.
     \return the new collection or \c false if something failed.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function detachProductCollection()
    {
        $collection = $this->productCollection();
        if ( !$collection )
        {
            $retValue = false;
            return $retValue;
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            $newCollection = $collection->copy();
            if ( !$newCollection )
            {
                $db->commit();
                $retValue = false;
                return $retValue;
            }
            $this->setAttribute( 'productcollection_id', $newCollection->attribute( 'id' ) );
            $this->store();

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        return $newCollection;
    }

    /*!
     \return the product collection which this order uses.
    */
    function productCollection()
    {
        return eZProductCollection::fetch( $this->attribute( 'productcollection_id' ) );
    }

    static function fetch( $id, $asObject = true )
    {
        return eZPersistentObject::fetchObject( eZOrder::definition(),
                                                null,
                                                array( "id" => $id ),
                                                $asObject );
    }

    static function fetchList( $asObject = true )
    {
        return eZPersistentObject::fetchObjectList( eZOrder::definition(),
                                                    null, null,
                                                    array( "created" => "desc" ), null,
                                                    $asObject );
    }

    static function activeByUserID( $userID, $asObject = true )
    {
        return eZPersistentObject::fetchObjectList( eZOrder::definition(),
                                                    null,
                                                    array( "user_id" => $userID,
                                                           'is_temporary' => 0 ),
                                                    array( "created" => "desc" ), null,
                                                    $asObject );
    }

    /**
     * A customer's own orders, newest first: the completed orders (not temporary) of one user, archived ones too
     * (archiving tidies the shop's lists, the order is still the customer's). shop/myorders lists these.
     *
     * @param int $userID the customer's content object id
     * @param int $offset
     * @param int|null $limit null: all
     * @param bool $asObject
     * @return eZOrder[]|array[]
     */
    static function fetchListByUserID( $userID, $offset = 0, $limit = null, $asObject = true )
    {
        $limits = $limit === null ? null : array( 'offset' => max( 0, (int)$offset ), 'length' => max( 1, (int)$limit ) );
        return eZPersistentObject::fetchObjectList( eZOrder::definition(),
                                                    null,
                                                    array( 'user_id' => (int)$userID, 'is_temporary' => 0 ),
                                                    array( 'created' => 'desc', 'id' => 'desc' ), $limits,
                                                    $asObject );
    }

    /**
     * The number of a customer's own orders, as fetchListByUserID() lists them.
     *
     * @param int $userID
     * @return int
     */
    static function countByUserID( $userID )
    {
        return (int)eZPersistentObject::count( eZOrder::definition(),
                                               array( 'user_id' => (int)$userID, 'is_temporary' => 0 ) );
    }

    static function getShowOrdersQuery( $show, $table = null )
    {
        $table = ( $table === null ? '' : $table . '.' );

        switch( $show )
        {
            case eZOrder::SHOW_NORMAL   : return $table."is_archived = '0'"; break;
            case eZOrder::SHOW_ARCHIVED : return $table."is_archived = '1'"; break;
            case eZOrder::SHOW_ALL      :
            default                   : return $table."is_archived IN (0, 1)"; break;
        }
    }


    /*!
     \return the active orders
    */
    static function active( $asObject = true, $offset = 0, $limit = 100000, $sortField = "created", $sortOrder = "asc", $show = eZOrder::SHOW_NORMAL, $siteaccess = null )
    {
        // $siteaccess: null for every order, '' for those without a siteaccess, else its name (expOrderSiteaccess)
        if ( !eZOrder::hasSiteaccessColumn() )
            $siteaccess = null;
        if ( $sortField == "user_name" )
        {
            $db = eZDB::instance();

            $db_params = array();
            $db_params["offset"] =(int) $offset;
            $db_params["limit"] =(int) $limit;
            // a direction, never text of its own
            $sortOrder = strtolower( (string)$sortOrder ) === 'desc' ? 'DESC' : 'ASC';

            $query = "SELECT ezorder.*
                      FROM
                            ezorder,
                            ezcontentobject
                      WHERE
                            ".eZOrder::getShowOrdersQuery( $show, "ezorder" )." AND
                            ezorder.is_temporary = '0' AND
                            ezcontentobject.id = ezorder.user_id" .
                            expOrderSiteaccess::sqlCondition( $siteaccess, $db, 'ezorder.siteaccess' ) . "
                      ORDER BY ezcontentobject.name $sortOrder";
            if ( $db->databaseName() === 'mongo' )
            {
                // Sort by user name: fetch orders then sort by looking up contentobject names
                $isArchivedFilter = [];
                if ( $show == eZOrder::SHOW_NORMAL )
                    $isArchivedFilter = [ 'is_archived' => 0 ];
                elseif ( $show == eZOrder::SHOW_ARCHIVED )
                    $isArchivedFilter = [ 'is_archived' => 1 ];

                $pipeline = [
                    [ '$match' => array_merge( [ 'is_temporary' => 0 ], $isArchivedFilter, expOrderSiteaccess::conditions( $siteaccess ) ) ],
                    [ '$lookup' => [
                        'from'         => 'ezcontentobject',
                        'localField'   => 'user_id',
                        'foreignField' => 'id',
                        'as'           => '_user',
                    ] ],
                    [ '$addFields' => [ '_user_name' => [ '$ifNull' => [ [ '$arrayElemAt' => [ '$_user.name', 0 ] ], '' ] ] ] ],
                    [ '$sort'   => [ '_user_name' => ( strtolower( $sortOrder ) === 'desc' ? -1 : 1 ) ] ],
                    [ '$skip'   => (int)$offset ],
                    [ '$limit'  => (int)$limit ],
                    [ '$project' => [ '_user' => 0, '_user_name' => 0 ] ],
                ];
                $orderArray = $db->aggregate( 'ezorder', $pipeline );
            }
            else
                $orderArray = $db->arrayQuery( $query, $db_params );
            if ( $asObject )
            {
                $retOrders = array();
                foreach ( $orderArray as $order )
                {
                    $order = new eZOrder( $order );
                    $retOrders[] = $order;
                }
                return $retOrders;
            }
            else
            {
                return $orderArray;
            }
        }
        else
        {
            $where['is_temporary'] = 0;
            if ( $show != eZOrder::SHOW_ALL )
            {
                $where['is_archived'] = $show;
            }
            // the document store matches the field; SQL gets the condition that also finds Oracle's NULL
            $customConds = null;
            $db = eZDB::instance();
            if ( $db->databaseName() === 'mongo' )
                $where = array_merge( $where, expOrderSiteaccess::conditions( $siteaccess ) );
            else if ( $siteaccess !== null )
                $customConds = expOrderSiteaccess::sqlCondition( $siteaccess, $db );

            return eZPersistentObject::fetchObjectList( eZOrder::definition(),
                                                        null,
                                                        $where ,
                                                        array( $sortField => $sortOrder ),
                                                        array( 'offset' => $offset,
                                                               'length' => $limit ), $asObject,
                                                        false, null, null, $customConds );
        }
    }

    /**
     * The columns the order lists can be sorted by, as the address names them
     * ((sort)/<key>), and what each sorts on.
     *
     * @return array key => description
     */
    static function sortColumnsForList()
    {
        return array( 'id'            => 'order number',
                      'customer'      => 'customer name',
                      'total_ex_vat'  => 'total excluding VAT',
                      'total_inc_vat' => 'total including VAT',
                      'created'       => 'time the order was placed',
                      'status'        => 'status name',
                      'siteaccess'    => 'siteaccess the order was placed in' );
    }

    /**
     * Orders of a list page sorted by one of sortColumnsForList(), by the
     * database, so the order holds across every page and not only within the
     * one shown. Ties are broken by the order id, so paging never shows an
     * order twice or skips one.
     *
     * The totals are worked out in the query with the arithmetic of
     * eZOrder::productItems() and eZOrderItem: an item's price with or without
     * its VAT (none when the order ignores VAT), times its count, less its
     * discount, plus the order's extra lines (shipping and the like).
     *
     * @param int $offset
     * @param int $limit
     * @param string $sortField a key of sortColumnsForList(); anything else sorts by time
     * @param string $sortOrder 'asc' or 'desc'
     * @param int $show eZOrder::SHOW_NORMAL, SHOW_ARCHIVED or SHOW_ALL
     * @param string|null $siteaccess null for every order, '' for those without a siteaccess, else its name
     * @return eZOrder[]
     */
    static function activeSorted( $offset = 0, $limit = 100000, $sortField = 'created', $sortOrder = 'asc', $show = eZOrder::SHOW_NORMAL, $siteaccess = null )
    {
        $direction = strtolower( (string)$sortOrder ) === 'desc' ? 'DESC' : 'ASC';
        $columns = eZOrder::sortColumnsForList();
        if ( !isset( $columns[$sortField] ) )
            $sortField = 'created';
        // before the database update there is no siteaccess to sort or filter by
        if ( !eZOrder::hasSiteaccessColumn() )
        {
            $siteaccess = null;
            if ( $sortField === 'siteaccess' )
                $sortField = 'created';
        }

        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            // The document store has no joins for the computed columns: time and
            // customer as before, everything else by time.
            return eZOrder::active( true, $offset, $limit,
                                    $sortField === 'customer' ? 'user_name' : ( $sortField === 'id' ? 'order_nr' : ( $sortField === 'siteaccess' ? 'siteaccess' : 'created' ) ),
                                    strtolower( $direction ), $show, $siteaccess );
        }

        $vat = "CASE WHEN o.ignore_vat = 1 THEN 0 ELSE i.vat_value END";
        $itemEx = "i.item_count * ( CASE WHEN i.is_vat_inc = 1 THEN i.price * 100 / ( 100 + $vat ) ELSE i.price END ) * ( 100 - i.discount ) / 100";
        $itemInc = "i.item_count * ( CASE WHEN i.is_vat_inc = 1 THEN i.price ELSE i.price * ( 100 + $vat ) / 100 END ) * ( 100 - i.discount ) / 100";
        $extraEx = "CASE WHEN oi.is_vat_inc = 1 THEN oi.price * 100 / ( 100 + oi.vat_value ) ELSE oi.price END";
        $extraInc = "CASE WHEN oi.is_vat_inc = 1 THEN oi.price ELSE oi.price * ( 100 + oi.vat_value ) / 100 END";
        $total = function( $item, $extra )
        {
            return "( COALESCE( ( SELECT SUM( $item ) FROM ezproductcollection_item i WHERE i.productcollection_id = o.productcollection_id ), 0 )" .
                   " + COALESCE( ( SELECT SUM( $extra ) FROM ezorder_item oi WHERE oi.order_id = o.id ), 0 ) )";
        };
        $expressions = array( 'id'            => 'o.order_nr',
                              'customer'      => '( SELECT c.name FROM ezcontentobject c WHERE c.id = o.user_id )',
                              'total_ex_vat'  => $total( $itemEx, $extraEx ),
                              'total_inc_vat' => $total( $itemInc, $extraInc ),
                              'created'       => 'o.created',
                              'status'        => '( SELECT s.name FROM ezorder_status s WHERE s.status_id = o.status_id )',
                              'siteaccess'    => 'o.siteaccess' );

        $where = 'o.is_temporary = 0';
        if ( $show != eZOrder::SHOW_ALL )
            $where .= ' AND o.is_archived = ' . (int)$show;
        $where .= expOrderSiteaccess::sqlCondition( $siteaccess, $db, 'o.siteaccess' );
        $rows = $db->arrayQuery( "SELECT o.* FROM ezorder o WHERE $where" .
                                 " ORDER BY " . $expressions[$sortField] . " $direction, o.id $direction",
                                 array( 'offset' => (int)$offset, 'limit' => (int)$limit ) );
        $orders = array();
        foreach ( (array)$rows as $row )
            $orders[] = new eZOrder( $row );
        return $orders;
    }

    /*!
     \return the number of active orders
    */
    static function activeCount( $show = eZOrder::SHOW_NORMAL, $siteaccess = null )
    {
        $db = eZDB::instance();
        if ( !eZOrder::hasSiteaccessColumn() )
            $siteaccess = null;

        $query = 'SELECT count( * ) AS count FROM ezorder WHERE ' . eZOrder::getShowOrdersQuery( $show ) . ' AND is_temporary=\'0\'' .
                 expOrderSiteaccess::sqlCondition( $siteaccess, $db );
        $countArray = $db->arrayQuery( $query );
        return isset( $countArray[0]['count'] ) ? $countArray[0]['count'] : 0;
    }

    /*!
     \static
     \return the number of active orders
    */
    static function orderStatistics( $year = false, $month = false )
    {
        if ( $year == false )
        {
            $startDate = 0;
            $stopDate = mktime( 0, 0, 0, 12, 31, 2037 );
        }
        else if ( $year != false and $month == false )
        {
            $startDate = mktime( 0, 0, 0, 1, 1, $year );
            $stopDate = mktime( 0, 0, 0, 1, 1, $year + 1 );
        }
        else if ( $year != false and $month != false )
        {
            $startDate = mktime( 0, 0, 0, $month, 1, $year );
            $stopDate = mktime( 23, 59, 59, $month + 1, 0, $year );
        }

        $db = eZDB::instance();
        $productArray = $db->arrayQuery(  "SELECT ezproductcollection_item.*,  ignore_vat, ezorder.created, currency_code FROM ezorder, ezproductcollection_item, ezproductcollection
                                                WHERE ezproductcollection.id=ezproductcollection_item.productcollection_id
                                                  AND ezproductcollection_item.productcollection_id=ezorder.productcollection_id
                                                  AND is_temporary='0'
                                                  AND ezorder.created >= '$startDate' AND ezorder.created < '$stopDate'
                                             ORDER BY contentobject_id, currency_code" );
        $currentContentObjectID = 0;
        $productItemArray = array();
        $itemCount = 0;
        $name = false;
        $productInfo = array();
        $totalSumInfo = array();
        $firstPass = true;
        // Hash of ContentObject ID, the value will be replaced by the correct object once all IDs are known.
        $contentObjectIDHash = array();
        foreach( $productArray as $productItem )
        {
            $itemCount++;
            $contentObjectID = $productItem['contentobject_id'];

            if ( $firstPass )
            {
                $contentObjectIDHash[$currentContentObjectID] = true;
                $currentContentObjectID = $contentObjectID;
                $firstPass = false;
            }

            if ( $currentContentObjectID != $contentObjectID && $itemCount != 1 )
            {
                $productItemArray[] = array(
                    'name' => $name,
                    // Reference to the entry that will contain the ContentObject at the end
                    'product' => &$contentObjectIDHash[$currentContentObjectID],
                    'product_info' => $productInfo
                );
                $productInfo = array();
                $name = $productItem['name'];
                $currentContentObjectID = $contentObjectID;
                $contentObjectIDHash[$currentContentObjectID] = true;
            }

            $currencyCode = $productItem['currency_code'];
            if ( $currencyCode == '' )
            {
                $currencyCode = eZOrder::fetchLocaleCurrencyCode();
            }

            if ( !isset( $productInfo[$currencyCode] ) )
            {
                $productInfo[$currencyCode] = array( 'sum_count' => 0,
                                                     'sum_ex_vat' => 0,
                                                     'sum_inc_vat' => 0 );
            }
            if ( !isset( $totalSumInfo[$currencyCode] ) )
            {
                $totalSumInfo[$currencyCode] = array( 'sum_ex_vat' => 0,
                                                      'sum_inc_vat' => 0 );
            }

            if ( $productItem['ignore_vat']== true )
            {
                $vatValue = 0;
            }
            else
            {
                $vatValue = $productItem['vat_value'];
            }

            $price = $productItem['price'];

            if ( $productItem['is_vat_inc'] )
            {
                $priceExVAT = $price / ( 100 + $vatValue ) * 100;
                $priceIncVAT = $price;

            }
            else
            {
                $priceExVAT = $price;
                $priceIncVAT = $price * ( 100 + $vatValue ) / 100;
            }

            $count = $productItem['item_count'];
            $realPricePercent = ( 100 - $productItem['discount'] ) / 100;
            $totalPriceExVAT = round( $count * $priceExVAT * $realPricePercent, 2 );
            $totalPriceIncVAT = round( $count * $priceIncVAT * $realPricePercent, 2 );
            $totalSumInfo[$currencyCode]['sum_ex_vat'] += $totalPriceExVAT;
            $totalSumInfo[$currencyCode]['sum_inc_vat'] += $totalPriceIncVAT;

            $productInfo[$currencyCode]['sum_count'] += $count;
            $productInfo[$currencyCode]['sum_ex_vat'] += $totalPriceExVAT;
            $productInfo[$currencyCode]['sum_inc_vat'] += $totalPriceIncVAT;
        }

        // add last product info
        if ( !empty( $productArray ) )
        {
            $productItemArray[] = array(
                'name' => $name,
                // Reference to the entry that will contain the ContentObject at the end
                'product' => &$contentObjectIDHash[$currentContentObjectID],
                'product_info' => $productInfo
            );

            // Fetching all ContentObject ids in one query, filling the hash with the corresponding ContentObject
            foreach ( eZContentObject::fetchList( true, array( "id" => array( array_keys( $contentObjectIDHash ) ) ) ) as $contentObject )
            {
                $contentObjectIDHash[$contentObject->ID] = $contentObject;
            }
        }

        return array(
            array(
                'product_list' => $productItemArray,
                'total_sum_info' => $totalSumInfo
            )
        );
    }

    /*!
     \return list of products for a custom
    */
    static function orderList( $CustomID, $Email )
    {
        $db = eZDB::instance();
        $CustomID =(int) $CustomID;
        // the address itself and, for the shop siteaccesses that encrypt orders, its keyed hash (expEncryptionShop)
        $EmailIn = class_exists( 'expEncryptionShop' ) ? expEncryptionShop::emailCondition( (string)$Email ) : "'" . $db->escapeString( $Email ) . "'";
        $Email = $db->escapeString( $Email );
        if ( $Email == false )
        {
            $orderArray = $db->arrayQuery( "SELECT ezorder.* FROM ezorder
                                            WHERE user_id='$CustomID'
                                              AND is_archived='0'
                                              AND is_temporary='0'
                                         ORDER BY order_nr" );
        }
        else
        {
            $orderArray = $db->arrayQuery( "SELECT ezorder.* FROM ezorder
                                            WHERE user_id='$CustomID'
                                              AND is_archived='0'
                                              AND is_temporary='0'
                                              AND email IN ( $EmailIn )
                                         ORDER BY order_nr" );
        }
        $retOrders = array();
        foreach( $orderArray as $orderRows )
        {
            $retOrders[] = new eZOrder( $orderRows );
        }
        return $retOrders;
    }

    /*!
     \return list of products for a custom
    */
    static function productList( $CustomID, $Email )
    {
        $db = eZDB::instance();
        $CustomID =(int) $CustomID;
        // the address itself and, for the shop siteaccesses that encrypt orders, its keyed hash (expEncryptionShop)
        $EmailIn = class_exists( 'expEncryptionShop' ) ? expEncryptionShop::emailCondition( (string)$Email ) : "'" . $db->escapeString( $Email ) . "'";
        $Email = $db->escapeString( $Email );
        if ( $Email == false )
        {
            $productArray = $db->arrayQuery(  "SELECT ezproductcollection_item.*, ignore_vat, currency_code FROM ezorder, ezproductcollection_item, ezproductcollection
                                                WHERE ezproductcollection.id=ezproductcollection_item.productcollection_id
                                                  AND ezproductcollection_item.productcollection_id=ezorder.productcollection_id
                                                  AND user_id='$CustomID'
                                                  AND is_archived='0'
                                                  AND is_temporary='0'
                                             ORDER BY contentobject_id, currency_code" );
        }
        else
        {
            $productArray = $db->arrayQuery(  "SELECT ezproductcollection_item.*, ignore_vat, currency_code FROM ezorder, ezproductcollection_item, ezproductcollection
                                                WHERE ezproductcollection.id=ezproductcollection_item.productcollection_id
                                                  AND ezproductcollection_item.productcollection_id=ezorder.productcollection_id
                                                  AND user_id='$CustomID'
                                                  AND is_archived='0'
                                                  AND is_temporary='0'
                                                  AND email IN ( $EmailIn )
                                             ORDER BY contentobject_id, currency_code" );
        }
        $currentContentObjectID = 0;
        $productItemArray = array();
        $productObject = null;
        $itemCount = 0;
        $name = false;
        $productInfo = array();

        foreach( $productArray as $productItem )
        {
            $itemCount++;
            $contentObjectID = $productItem['contentobject_id'];
            if ( $productObject == null )
            {
                if ( $contentObjectID != 0 )
                {
                    $productObject = eZContentObject::fetch( $contentObjectID );
                }
                else
                {
                    $productObject = null;
                    $name = $productItem['name'];
                }
                $currentContentObjectID = $contentObjectID;
            }
            if ( $currentContentObjectID != $contentObjectID && $itemCount != 1 )
            {
                $productItemArray[] = array( 'name' => $name,
                                             'product' => $productObject,
                                             'product_info' => $productInfo );
                unset( $productObject );
                $productInfo = array();
                $name = $productItem['name'];
                $currentContentObjectID = $contentObjectID;
                if ( $contentObjectID != 0 )
                {
                    $productObject = eZContentObject::fetch( $currentContentObjectID );
                }
                else
                {
                    $productObject = null;
                }
            }

            $currencyCode = $productItem['currency_code'];
            if ( $currencyCode == '' )
            {
                $currencyCode = eZOrder::fetchLocaleCurrencyCode();
            }

            if ( !isset( $productInfo[$currencyCode] ) )
            {
                $productInfo[$currencyCode] = array( 'sum_count' => 0,
                                                     'sum_ex_vat' => 0,
                                                     'sum_inc_vat' => 0 );
            }

            if ( $productItem['ignore_vat'] == true )
            {
                $vatValue = 0;
            }
            else
            {
                $vatValue = $productItem['vat_value'];
            }

            $price = $productItem['price'];

            if ( $productItem['is_vat_inc'] )
            {
                $priceExVAT = $price / ( 100 + $vatValue ) * 100;
                $priceIncVAT = $price;
            }
            else
            {
                $priceExVAT = $price;
                $priceIncVAT = $price * ( 100 + $vatValue ) / 100;
            }

            $count = $productItem['item_count'];
            $realPricePercent = ( 100 - $productItem['discount'] ) / 100;

            $productInfo[$currencyCode]['sum_count'] += $count;
            $productInfo[$currencyCode]['sum_ex_vat'] += round( $count * $priceExVAT * $realPricePercent, 2 );
            $productInfo[$currencyCode]['sum_inc_vat'] += round( $count * $priceIncVAT * $realPricePercent, 2 );
        }
        if ( count( $productArray ) != 0 )
        {
            $productItemArray[] = array( 'name' => $name,
                                         'product' => $productObject,
                                         'product_info' => $productInfo );
        }
        return $productItemArray;
    }

    /*!
     \returns number of customers.
    */
    static function customerCount( )
    {
        $db = eZDB::instance();
        $countArray = $db->arrayQuery(  "SELECT count( DISTINCT email) AS count FROM ezorder WHERE is_temporary='0'" );
        return $countArray[0]['count'];
    }

    /*!
     \return the list customers.
    */
    static function customerList( $offset, $limit )
    {
        $db = eZDB::instance();

        $db_params = array();
        $db_params["offset"] =(int) $offset;
        $db_params["limit"] =(int) $limit;

        $customEmailResult = $db->arrayQuery( "SELECT DISTINCT email FROM ezorder WHERE is_temporary='0' ORDER BY email", $db_params );
        $customEmailArray = array();

        foreach( $customEmailResult as $customEmailRow )
        {
            $customEmail = $customEmailRow['email'];
            $customEmailArray[] = "'" . $customEmail . "'";
        }

        $emailString = implode( ", ", $customEmailArray );
        if ( !strlen( $emailString ) )
        {
            $emailString = "''";
        }

        $productItemArray = $db->arrayQuery(  "SELECT ezorder.id as order_id, user_id, email, ignore_vat, currency_code, ezproductcollection_item.*
                                                 FROM ezorder, ezproductcollection_item, ezproductcollection
                                                WHERE ezproductcollection_item.productcollection_id=ezorder.productcollection_id
                                                  AND is_temporary='0'
                                                  AND ezproductcollection_item.productcollection_id=ezproductcollection.id
                                                  AND email in ( $emailString )
                                             ORDER BY user_id, email, order_id" );


        $siteIni = eZINI::instance();
        $anonymousUserID = $siteIni->variable( 'UserSettings', 'AnonymousUserID' );

        $currentUserID = 0;
        $currentOrderID = 0;
        $currentUserEmail = "";
        $customArray = array();
        $accountName = null;
        $itemCount = 0;
        $hash = 0;
        $currencyCode = '';
        $ordersInfo = array();

        foreach( $productItemArray as $productItem )
        {
            $itemCount++;
            $currencyCode = $productItem['currency_code'];
            if ( $currencyCode == '' )
            {
                $currencyCode = eZOrder::fetchLocaleCurrencyCode();
            }

            $userID = $productItem['user_id'];
            $orderID = $productItem['order_id'];
            $order = eZOrder::fetch( $orderID );

            if ( $currentUserID != $userID && $itemCount != 1 )
            {
                $customArray[] = array( 'account_name' => $accountName,
                                        'orders_info' => $ordersInfo,
                                        'user_id' => $currentUserID,
                                        'email' => urlencode( $currentUserEmail ) );

                $ordersInfo = array();
                $accountName = $order->attribute( 'account_name' );
                $accountEmail = $order->attribute( 'account_email' );
            }

            $currentUserID = $userID;

            // If the custom is anoymous user
            if ( $currentUserID == $anonymousUserID )
            {
                $accountEmail = $order->attribute( 'email' );
                if ( $currentUserEmail == "" )
                {
                    $accountName = $order->attribute( 'account_name' );
                    $currentUserEmail = $accountEmail;
                }

                if ( $currentUserEmail != $accountEmail )
                {
                    $customArray[] = array( 'account_name' => $accountName,
                                            'orders_info' => $ordersInfo,
                                            'user_id' => $currentUserID,
                                            'email' => urlencode( $currentUserEmail ) );

                    $ordersInfo = array();
                    $accountName = $order->attribute( 'account_name' );
                    $accountEmail = $order->attribute( 'account_email' );
                    $currentUserEmail = $accountEmail;
                }
                $currentUserEmail = $accountEmail;
            }
            else
            {
                $currentUserEmail = 0;
            }

            $accountName = $order->attribute( 'account_name' );

            if ( !isset( $ordersInfo[$currencyCode] ) )
            {
                $ordersInfo[$currencyCode] = array( 'order_count' => 0,
                                                    'sum_ex_vat' => 0,
                                                    'sum_inc_vat' => 0 );
            }

            if (  $currentOrderID != $orderID )
            {
                $ordersInfo[$currencyCode]['order_count']++;
            }
            $currentOrderID = $orderID;

            if ( $productItem['ignore_vat'] == true )
            {
                $vatValue = 0;
            }
            else
            {
                $vatValue = $productItem['vat_value'];
            }

            $price = $productItem['price'];

            if ( $productItem['is_vat_inc'] )
            {
                $priceExVAT = $price / ( 100 + $vatValue ) * 100;
                $priceIncVAT = $price;
            }
            else
            {
                $priceExVAT = $price;
                $priceIncVAT = $price * ( 100 + $vatValue ) / 100;
            }

            $count = $productItem['item_count'];
            $realPricePercent = ( 100 - $productItem['discount'] ) / 100;
            $ordersInfo[$currencyCode]['sum_ex_vat'] += round( $count * $priceExVAT * $realPricePercent, 2 );
            $ordersInfo[$currencyCode]['sum_inc_vat'] += round( $count * $priceIncVAT * $realPricePercent, 2 );
        }
        if ( count( $productItemArray ) != 0 )
            $customArray[] = array( 'account_name' => $accountName,
                                    'orders_info' => $ordersInfo,
                                    'user_id' => $currentUserID,
                                    'email' => urlencode( $currentUserEmail ) );
        return $customArray;
    }

    /*!
     \returns the discountrules for a user
    */
    static function discount( $userID, $object )
    {
        return eZDiscount::discountPercent(
            eZUser::fetch( $userID ),
            array(
                'contentclass_id' => $object->attribute( 'contentclass_id'),
                'contentobject_id' => $object->attribute( 'id' ),
                'section_id' => $object->attribute( 'section_id')
            )
        );
    }

    /**
     * Fetch product items that bellongs ot the order
     *
     * @param bool $asObject
     * @param array|null $sorts Array with sort data sent directly to {@link eZPersistentObject::fetchObjectList()}
     */
    function productItems( $asObject = true, ?array $sorts = null )
    {
        $productItems = eZPersistentObject::fetchObjectList( eZProductCollectionItem::definition(),
                                                       null,
                                                       array( 'productcollection_id' => $this->ProductCollectionID ),
                                                       $sorts,
                                                       null,
                                                       $asObject );

        $addedProducts = array();
        foreach ( $productItems as  $productItem )
        {
            $contentObject = $productItem->attribute( 'contentobject' );

            if ( $this->IgnoreVAT == true )
            {
                $vatValue = 0;
            }
            else
            {
                $vatValue = $productItem->attribute( 'vat_value' );
            }
            if ( $contentObject )
            {
                $nodeID = $contentObject->attribute( 'main_node_id' );
                $objectName = $contentObject->attribute( 'name' );
            }
            else
            {
                $nodeID = false;
                $objectName = $productItem->attribute( 'name' );
            }

            $price = $productItem->attribute( 'price' );

            if ( $productItem->attribute( 'is_vat_inc' ) )
            {
                $priceExVAT = $price / ( 100 + $vatValue ) * 100;
                $priceIncVAT = $price;
            }
            else
            {
                $priceExVAT = $price;
                $priceIncVAT = $price * ( 100 + $vatValue ) / 100;
            }

            $count = $productItem->attribute( 'item_count' );
            $discountPercent = $productItem->attribute( 'discount' );
            $realPricePercent = ( 100 - $discountPercent ) / 100;
            $addedProducts[] = array( "id" => $productItem->attribute( 'id' ),
                                   "vat_value" => $vatValue,
                                   "item_count" => $count,
                                   "node_id" => $nodeID,
                                   "object_name" => $objectName,
                                   "price_ex_vat" => $priceExVAT,
                                   "price_inc_vat" => $priceIncVAT,
                                   "discount_percent" => $discountPercent,
                                   "total_price_ex_vat" => round( $count * $priceExVAT * $realPricePercent, 2 ),
                                   "total_price_inc_vat" => round( $count * $priceIncVAT * $realPricePercent, 2 ),
                                   'item_object' => $productItem );
        }
        return $addedProducts;
    }

    /**
     * Fetch product items ordered by id ( the order they where added to order )
     *
     * @param bool $asObject
     * @param bool $order True (default) for ascending[0->9] and false for decending[9->0]
     */
    function productItemsOrdered( $asObject = true, $order = true )
    {
        return $this->productItems( $asObject, array( 'id' => ( $order ? 'asc' : 'desc' )) );
    }

    function productTotalIncVAT()
    {
        $items = $this->productItems();

        $total = 0.0;
        foreach ( $items as $item )
        {
            $total += $item['total_price_inc_vat'];
        }
        return round( $total, 2 );
    }

    function productTotalExVAT()
    {
        $items = $this->productItems();

        $total = 0.0;
        foreach ( $items as $item )
        {
            $total += $item['total_price_ex_vat'];
        }
        return round( $total, 2 );
    }

    function orderTotalIncVAT()
    {
        $items = $this->orderItems();

        $total = 0.0;
        if ( count( $items ) > 0 )
        {
            foreach ( $items as $item )
            {
                $total += $item->attribute( 'price_inc_vat' );
            }
        }
        return round( $total, 2 );
    }

    function orderTotalExVAT()
    {
        $items = $this->orderItems();

        $total = 0.0;
        if ( count( $items ) > 0 )
        {
            foreach ( $items as $item )
            {
                $total += $item->attribute( 'price_ex_vat' );
            }
        }
        return round( $total, 2 );
    }

    function totalIncVAT()
    {
        return $this->productTotalIncVAT() + $this->orderTotalIncVAT();
    }

    function totalExVAT()
    {
        return $this->productTotalExVAT() + $this->orderTotalExVAT();
    }

    /*!
     Removes the order.

     shop/confirmorder calls this method passing $removeCollection set to \c false
     to purge the order if the user doesn't confirm it.
     Removing the product collection in this case would cause fatal error.

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     \param $removeCollection (bool) specifies if we should remove product collection the order uses.
    */
    function purge( $removeCollection = true )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            if ( $removeCollection )
                $this->removeCollection();
            $this->removeHistory();
            $this->removeOrderItems();
            $this->remove();
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /*!
     Removes the product collection this order uses.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function removeCollection()
    {
        $collection = eZProductCollection::fetch( $this->attribute( 'productcollection_id' ) );
        $collection->remove();
    }

    /*!
     Removes the order status history for this order.
     \note transaction unsafe
    */
    function removeHistory()
    {
        $db = eZDB::instance();
        $orderID = (int)$this->OrderNr;
        $db->query( "DELETE FROM ezorder_status_history WHERE order_id=$orderID" );
    }

    function removeOrderItems()
    {
        $db = eZDB::instance();
        $orderID = (int) $this->ID;
        $db->query( "DELETE FROM ezorder_item WHERE order_id=$orderID" );
    }

    /*!
     Removes the product collection item \a $itemID.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function removeItem( $itemID )
    {
        $item = eZProductCollectionItem::fetch( $itemID );
        $auditData = null;
        if ( $item && class_exists( 'expAuditHook' ) && expAuditHook::on( 'commerce.order.item.remove' ) )
        {
            $orders = eZPersistentObject::fetchObjectList( eZOrder::definition(), null,
                                                           array( 'productcollection_id' => (int)$item->attribute( 'productcollection_id' ) ), null, 1, false );
            $auditData = array( 'object' => array( 'type' => 'order_item', 'id' => (int)$itemID ),
                                'target' => $orders ? array( 'type' => 'order', 'id' => (int)$orders[0]['id'], 'order_nr' => (int)$orders[0]['order_nr'] ) : null,
                                'before' => array( 'product' => (int)$item->attribute( 'contentobject_id' ), 'name' => (string)$item->attribute( 'name' ),
                                                   'count' => (int)$item->attribute( 'item_count' ) ) );
        }
        $item->remove();
        // Audit (doc/eng-us/bc/6.0/audit.md, commerce.order.item.remove)
        if ( $auditData !== null )
            expAuditHook::emit( 'commerce.order.item.remove', $auditData );
    }

    /*!
     \return the total VAT value of the order
    */
    function totalVAT()
    {
        return false;
    }

    function orderItems()
    {
        $id = $this->attribute( 'id' );
        return eZOrderItem::fetchList( $id );
    }

    /*!
    \param $type Order item type
    */
    function orderItemsByType( $itemType )
    {
        return eZOrderItem::fetchListByType( $this->ID, $itemType );
    }

    /*!
     \return the user who has created the order.
    */
    function user()
    {
        return eZUser::fetch( $this->UserID );
    }

    /*!
     \return the account information
     The shop account handler decides what is returned here
    */
    function accountInformation()
    {
        // Fetch the shop account handler
        $accountHandler = eZShopAccountHandler::instance();
        return $accountHandler->accountInformation( $this );
    }


    /*!
     \return the custom name
     The shop account handler decides what is returned here
    */
    function accountName()
    {
        // Fetch the shop account handler
        $accountHandler = eZShopAccountHandler::instance();

        return $accountHandler->accountName( $this );
    }

    /*!
     \return the account email
     The shop account handler decides what is returned here
    */
    function accountEmail()
    {
        // Fetch the shop account handler
        $accountHandler = eZShopAccountHandler::instance();

        return $accountHandler->email( $this );
    }

    /*!
     \return The status object if \a $asObject is \c true, otherwise the status ID.
    */
    function status( $asObject = false )
    {
        if ( $asObject )
            return eZOrderStatus::fetch( $this->StatusID );
        else
            return $this->StatusID;
    }

    /*!
      \return \c true if the user \a $user can modify the status to $statusID
    */
    function canModifyStatus( $statusID, $user = false )
    {
        if ( $user === false )
            $user = eZUser::currentUser();
        else if ( is_numeric( $user ) )
            $user = eZUser::fetch( $user );

        if ( !is_object( $user ) )
        {
            eZDebug::writeError( "Cannot check status access without a user", __METHOD__ );
            return false;
        }

        $accessResult = $user->hasAccessTo( 'shop' , 'setstatus' );
        $accessWord = $accessResult['accessWord'];
        $access = false;

        $currentStatusID = $this->attribute( "status_id" );

        if ( $accessWord == 'yes' )
            $access = true;

        if ( $accessWord == 'limited' )
        {
            $limitationList = $accessResult['policies'];
            $access = true;
            foreach ( $limitationList as $pid => $limit )
            {
                $access = true;
                foreach ( $limit as $name => $value )
                {
                    if ( $name == 'FromStatus' )
                    {
                        if ( !in_array( $currentStatusID, $value )  )
                            $access = false;
                    }
                    if ( $name == 'ToStatus' )
                    {
                        if ( !in_array( $statusID, $value ) )
                            $access = false;
                    }
                    if ( !$access )
                        break;
                }
                if ( $access )
                    break;
            }
        }
        return $access;
    }

    /*!
     \return A list of status items that the current user can set this order to.
     \note If the user doesn't have any access at all for this order it will
           return an empty array.
    */
    function statusModificationList( $user = false )
    {
        if ( $user === false )
            $user = eZUser::currentUser();
        else if ( is_numeric( $user ) )
            $user = eZUser::fetch( $user );

        if ( !is_object( $user ) )
        {
            eZDebug::writeError( "Cannot calculate status access list without a user", __METHOD__ );
            return false;
        }

        $accessResult = $user->hasAccessTo( 'shop' , 'setstatus' );
        $accessWord = $accessResult['accessWord'];
        $access = false;

        $currentStatusID = $this->attribute( "status_id" );

        $statusList = array();
        if ( $accessWord == 'yes' )
        {
            // We have full access so we return all of them
            $statusList = eZOrderStatus::fetchOrderedList( true, false );
            return $statusList;
        }

        if ( $accessWord == 'limited' )
        {
            $limitationList = $accessResult['policies'];
            $access = true;
            // All 'to' statues will be appended to this array
            $accessList = array();
            foreach ( $limitationList as $pid => $limit )
            {
                $access = true;
                foreach ( $limit as $name => $value )
                {
                    if ( $name == 'FromStatus' )
                    {
                        if ( !in_array( $currentStatusID, $value )  )
                            $access = false;
                    }
                    if ( !$access )
                        break;
                }
                if ( $access )
                {
                    if ( isset( $limit['ToStatus'] ) )
                    {
                        $accessList = array_merge( $accessList, $limit['ToStatus'] );
                    }
                    else
                    {
                        // We have full access for the current status so we return all of them
                        $statusList = eZOrderStatus::fetchOrderedList( true, false );
                        return $statusList;
                    }
                }
            }
            if ( count( $accessList ) > 0 )
            {
                $accessList = array_unique( array_merge( $accessList, array( $currentStatusID ) ) );
                $statuses = eZOrderStatus::fetchOrderedList( true, false );
                foreach ( $statuses as $status )
                {
                    if ( in_array( $status->attribute( 'status_id' ), $accessList ) )
                        $statusList[] = $status;
                }
            }
        }
        return $statusList;
    }

    /*!
     Modifies the status on the order to $statusID.
     It will store the previous status in the history list using \a $userID.
     \param $statusID The ID of the status that is to be set, this must be the global ID not the DB ID.
     \param $userID The ID of the user that did the change, if \c false it will fetch the current user ID.

     \note transaction safe
     \note If you only want to change the status ID use the setStatus() function instead.
    */
    function modifyStatus( $statusID, $userID = false )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {

            $time = time();
            if ( $userID === false )
                $userID = eZUser::currentUserID();

            $history = eZOrderStatusHistory::create( $this->OrderNr, $statusID, $userID, $time );
            $history->store();

            $auditOld = $this->StatusID;
            $this->StatusID = $statusID;
            $this->StatusModified = $time;
            $this->StatusModifierID = $userID;

            $this->store();

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        // Audit (doc/eng-us/bc/6.0/audit.md, commerce.order.status)
        if ( class_exists( 'expAuditHook' ) && $auditOld != $statusID )
            expAuditHook::emit( 'commerce.order.status', array( 'object' => array( 'type' => 'order', 'id' => (int)$this->ID, 'order_nr' => (int)$this->OrderNr ),
                'before' => array( 'status' => (int)$auditOld ), 'after' => array( 'status' => (int)$statusID ) ) );
    }

    /*!
     Creates a status history element from the the current status information
     and stores it in the database.
     \return The new history element that was stored in the database.
     \note This is usually only needed the first time an order is created.
     \note transaction unsafe
    */
    function createStatusHistory()
    {
        $history = eZOrderStatusHistory::create( $this->OrderNr, // Note: Use the order nr, not id
                                                 $this->StatusID,
                                                 $this->StatusModifierID,
                                                 $this->StatusModified );
        $history->store();
        return $history;
    }

    /*!
     Sets the status ID to \a $status and updates the status modification timestamp.
     \note This does not create a status history element, use modifyStatus() instead.
    */
    function setStatus( $status )
    {
        if ( $status instanceof eZOrderStatus )
            $this->StatusID = $status->attribute( 'id' );
        else
            $this->StatusID = $status;
        $this->setStatusModified( time() );
    }

    /*!
     Sets the modification time of the status change to \a $timestamp.
    */
    function setStatusModified( $timestamp )
    {
        $this->StatusModified = $timestamp;
    }

    /*!
     \return The name of the current status.
     \note It will cache the current status object in the $Status member variable
           to make multiple calls to this function fast.
    */
    function statusName()
    {
        if ( $this->Status === null )
        {
            $this->Status = eZOrderStatus::fetchByStatus( $this->StatusID );
        }
        return $this->Status->attribute( 'name' );
    }

    /*!
     \return The current status object.
     \note It will cache the current status object in the $Status member variable
           to make multiple calls to this function fast.
    */
    function statusObject()
    {
        if ( $this->Status === null )
        {
            $this->Status = eZOrderStatus::fetchByStatus( $this->StatusID );
        }
        return $this->Status;
    }

    /*!
     Creates a real order from the temporary state.

     The ezorder has an internal (id) and an external (order_nr) ID.
     The ID will be set as soon as a customer (who buys a product), approves the account information.
     A row is added to the ezorder table (the ID (auto_increment) is generated).
     This ID is needed for extensions, such as PaynetTerminal (The ID is given.)

     The active (confirmed and paid) orders have an order_nr.
     This order_nr is generated as soon as the order is processed.

     We use order_nr instead of the id to (externally) rever to an order:
     - We don't have gaps in the order_nr's.
     - The lowest order_nr goes to the order which is accepted first. (Not started first.)


     Another solution would be to use an temporary_order table, instead of adding two IDs.
     I think (rb) this is a cleaner solution.

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function activate()
    {
        if( $this->attribute( 'is_temporary' ) )
        {
            $this->setAttribute( 'is_temporary', 0 );

            $nextID = $this->getNewID();
            $this->setAttribute( 'order_nr', $nextID );
            // an order created before the siteaccess was recorded (a basket from before the update) gets the one it
            // is completed in; one created through eZBasket::createOrder() has it already
            if ( $this->hasAttribute( 'siteaccess' ) && (string)$this->attribute( 'siteaccess' ) === '' )
                $this->setAttribute( 'siteaccess', expOrderSiteaccess::current() );
            $this->store();

            // Create an order status history element that matches the current status
            $this->createStatusHistory();

            // Audit (doc/eng-us/bc/6.0/audit.md, commerce.order.create): never the customer's address
            if ( class_exists( 'expAuditHook' ) )
            {
                $order = $this;
                expAuditHook::emit( 'commerce.order.create', function () use ( $order ) {
                    $currency = expAuditHook::safe( function () use ( $order ) { return $order->currencyCode(); } );
                    return array( 'object' => array( 'type' => 'order', 'id' => (int)$order->attribute( 'id' ), 'order_nr' => (int)$order->attribute( 'order_nr' ) ),
                                  'after' => array( 'order_nr' => (int)$order->attribute( 'order_nr' ),
                                                    'total' => (string)expAuditHook::safe( function () use ( $order ) { return $order->attribute( 'total_inc_vat' ); } ),
                                                    'currency' => $currency !== null ? (string)$currency : null ) );
                } );
            }
        }
    }

    /**
     * Get a new auto_increment id from a separate table ezorder_nr_incr.
     *
     * @return int the inserted id
     */
    function getNewID()
    {
        $db = eZDB::instance();
        if( $db->supportsDefaultValuesInsertion() )
        {
            $db->query( 'INSERT INTO ezorder_nr_incr DEFAULT VALUES' );
        }
        else
        {
            $db->query( 'INSERT INTO ezorder_nr_incr(id) VALUES(DEFAULT)' );
        }

        return $db->lastSerialID( 'ezorder_nr_incr', 'id' );
    }

    /*!
     \return the template to use for account view
    */
    function accountViewTemplate()
    {
        return $this->AccountIdentifier;
    }

    /*!
     \static
     Removes an order and its related data from the database.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function cleanupOrder( $orderID )
    {
        $db = eZDB::instance();
        $orderID =(int) $orderID;
        $rows = $db->arrayQuery( "SELECT productcollection_id, order_nr FROM ezorder WHERE id='$orderID'" );
        if ( count( $rows ) > 0 )
        {
            // Who deletes which order (doc/eng-us/bc/6.0/audit.md, commerce.order.delete): never customer address fields
            $auditData = null;
            if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'commerce.order.delete' ) )
            {
                $order = eZOrder::fetch( $orderID );
                $auditData = array( 'object' => array( 'type' => 'order', 'id' => $orderID, 'order_nr' => (int)$rows[0]['order_nr'] ),
                                    'before' => array( 'order_nr' => (int)$rows[0]['order_nr'],
                                                       'status' => $order ? (int)$order->attribute( 'status_id' ) : null,
                                                       'total' => $order ? (string)expAuditHook::safe( function () use ( $order ) { return $order->attribute( 'total_inc_vat' ); } ) : null ) );
            }

            $productCollectionID = $rows[0]['productcollection_id'];
            $orderNr = (int)$rows[0]['order_nr'];
            $db = eZDB::instance();
            $db->begin();
            try
            {
                $db->query( "DELETE FROM ezorder where id='$orderID'" );
                $db->query( "DELETE FROM ezproductcollection where id='$productCollectionID'" );
                $db->query( "DELETE FROM ezproductcollection_item where productcollection_id='$productCollectionID'" );
                $db->query( "DELETE FROM ezorder_status_history WHERE order_id=$orderNr" );
            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
            if ( $auditData !== null )
                expAuditHook::emit( 'commerce.order.delete', $auditData );
        }
    }

    /*!
     \static
     Archive an order.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function archiveOrder( $orderID )
    {
        $db = eZDB::instance();
        $orderID =(int) $orderID;
        $db->query( "UPDATE ezorder SET is_archived='1' WHERE id='$orderID' " );
        // Audit (doc/eng-us/bc/6.0/audit.md, commerce.order.archive)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'commerce.order.archive', array( 'object' => array( 'type' => 'order', 'id' => $orderID ),
                'before' => array( 'archived' => false ), 'after' => array( 'archived' => true ) ) );
    }

    /*!
     \static
     Unarchive an order, make it 'normal' again.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function unArchiveOrder( $orderID )
    {
        $db = eZDB::instance();
        $orderID =(int) $orderID;
        $db->query( "UPDATE ezorder SET is_archived='0' WHERE id='$orderID' " );
        // Audit (doc/eng-us/bc/6.0/audit.md, commerce.order.unarchive)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'commerce.order.unarchive', array( 'object' => array( 'type' => 'order', 'id' => $orderID ),
                'before' => array( 'archived' => true ), 'after' => array( 'archived' => false ) ) );
    }

    /*!
     \static
     Removes all orders from the database.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function cleanup()
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT productcollection_id FROM ezorder" );

        $db = eZDB::instance();
        $db->begin();
        try
        {
            if ( count( $rows ) > 0 )
            {
                $productCollectionIDList = array();
                foreach ( $rows as $row )
                {
                    $productCollectionIDList[] = $row['productcollection_id'];
                }
                eZProductCollection::cleanupList( $productCollectionIDList );
            }
            // Who removes all orders (doc/eng-us/bc/6.0/audit.md, commerce.order.purge)
            if ( class_exists( 'expAuditHook' ) )
                expAuditHook::emit( 'commerce.order.purge', array( 'object' => array( 'type' => 'orders', 'id' => 'all' ),
                    'before' => array( 'count' => count( $rows ) ) ) );

            eZOrderItem::cleanup();
            $db->query( "DELETE FROM ezorder_status_history" );
            $db->query( "DELETE FROM ezorder" );
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /**
     * The internal address of this order's permanent receipt
     * (shop/orderreceipt/<token>); pass it through ezurl before printing.
     *
     * @return string
     */
    function receiptURL()
    {
        return eZShopReceipt::receiptURL( $this );
    }

    /**
     * The internal address the system links this order to: the receipt or
     * the order view, as shop.ini [OrderViewSettings] OrderLinkView says.
     *
     * @return string
     */
    function linkURL()
    {
        return eZShopReceipt::linkURL( $this );
    }

    function orderInfo()
    {
        $returnArray = array();

        $items = $this->productItems();
        foreach ( $items as $item )
        {
            $totalPriceExVat = $item['total_price_ex_vat'];
            $totalPriceIncVat = $item['total_price_inc_vat'];
            $totalPriceVat = $totalPriceIncVat - $totalPriceExVat;
            $vatValue = $item['vat_value'];
            if ( !isset( $returnArray['price_info']['items'][$vatValue]['total_price_ex_vat'] ) )
            {
                $returnArray['price_info']['items'][$vatValue]['total_price_ex_vat'] = $totalPriceExVat;
                $returnArray['price_info']['items'][$vatValue]['total_price_inc_vat'] = $totalPriceIncVat;
                $returnArray['price_info']['items'][$vatValue]['total_price_vat'] = $totalPriceVat;
            }
            else
            {
                $returnArray['price_info']['items'][$vatValue]['total_price_ex_vat'] += $totalPriceExVat;
                $returnArray['price_info']['items'][$vatValue]['total_price_inc_vat'] += $totalPriceIncVat;
                $returnArray['price_info']['items'][$vatValue]['total_price_vat'] += $totalPriceVat;
            }

            if ( !isset( $returnArray['total_price_info']['total_price_ex_vat']  ) )
            {
                $returnArray['total_price_info']['total_price_ex_vat'] = $totalPriceExVat;
                $returnArray['total_price_info']['total_price_inc_vat'] = $totalPriceIncVat;
                $returnArray['total_price_info']['total_price_vat'] = $totalPriceVat;
            }
            else
            {
                $returnArray['total_price_info']['total_price_ex_vat'] += $totalPriceExVat;
                $returnArray['total_price_info']['total_price_inc_vat'] += $totalPriceIncVat;
                $returnArray['total_price_info']['total_price_vat'] += $totalPriceVat;
            }
        }

        $orderItems = $this->orderItems();
        if ( count( $orderItems ) > 0 )
        {
            foreach ( $orderItems as $orderItem )
            {
                $totalPriceExVat  = $orderItem->attribute( 'price_ex_vat' );
                $totalPriceIncVat = $orderItem->attribute( 'price_inc_vat' );
                $totalPriceVat    = $totalPriceIncVat - $totalPriceExVat;
                $vatValue         = $orderItem->attribute( 'vat_value' );
                $type             = $orderItem->attribute( 'type' );

                if ( !isset( $returnArray['price_info']['items'][$vatValue]['total_price_ex_vat'] ) )
                {
                    $returnArray['price_info']['items'][$vatValue]['total_price_ex_vat'] = $totalPriceExVat;
                    $returnArray['price_info']['items'][$vatValue]['total_price_inc_vat'] = $totalPriceIncVat;
                    $returnArray['price_info']['items'][$vatValue]['total_price_vat'] = $totalPriceVat;
                }
                else
                {
                    $returnArray['price_info']['items'][$vatValue]['total_price_ex_vat'] += $totalPriceExVat;
                    $returnArray['price_info']['items'][$vatValue]['total_price_inc_vat'] += $totalPriceIncVat;
                    $returnArray['price_info']['items'][$vatValue]['total_price_vat'] += $totalPriceVat;
                }

                if ( !isset( $returnArray['total_price_info']['total_price_ex_vat']  ) )
                {
                    $returnArray['total_price_info']['total_price_ex_vat'] = $totalPriceExVat;
                    $returnArray['total_price_info']['total_price_inc_vat'] = $totalPriceIncVat;
                    $returnArray['total_price_info']['total_price_vat'] = $totalPriceVat;
                }
                else
                {
                    $returnArray['total_price_info']['total_price_ex_vat'] += $totalPriceExVat;
                    $returnArray['total_price_info']['total_price_inc_vat'] += $totalPriceIncVat;
                    $returnArray['total_price_info']['total_price_vat'] += $totalPriceVat;
                }

                if ( !isset( $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_ex_vat'] ) )
                {
                    $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_ex_vat'] = $totalPriceExVat;
                    $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_inc_vat'] = $totalPriceIncVat;
                    $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_vat'] = $totalPriceVat;
                }
                else
                {
                    $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_ex_vat'] += $totalPriceExVat;
                    $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_inc_vat'] += $totalPriceIncVat;
                    $returnArray['additional_info'][$type]['items'][$vatValue]['total_price_vat'] += $totalPriceVat;
                }

                if ( !isset( $returnArray['additional_info'][$type]['total']['total_price_ex_vat'] ) )
                {
                    $returnArray['additional_info'][$type]['total']['total_price_ex_vat'] = $totalPriceExVat;
                    $returnArray['additional_info'][$type]['total']['total_price_inc_vat'] = $totalPriceIncVat;
                    $returnArray['additional_info'][$type]['total']['total_price_vat'] = $totalPriceVat;
                }
                else
                {
                    $returnArray['additional_info'][$type]['total']['total_price_ex_vat'] += $totalPriceExVat;
                    $returnArray['additional_info'][$type]['total']['total_price_inc_vat'] += $totalPriceIncVat;
                    $returnArray['additional_info'][$type]['total']['total_price_vat'] += $totalPriceVat;
                }

            }

            // sort the array based on VAT.
            foreach ( array_keys( $returnArray['additional_info'] ) as $type )
            {
                ksort( $returnArray['additional_info'][$type]['items'] );
            }
        }
        else
        {
            $returnArray['additional_info'] = array();
        }

        ksort( $returnArray['price_info']['items'] );

        return $returnArray;
    }

    /*!
     \return the used currency code for the order. Will return the locale currency if
             only a emty string is found from the order.
     \param $collection may contain:
            - A string with the currency code.
            - An object of the class eZProductCollection.
            - false, to fetch the current productCollection from the order.
    */
    function currencyCode( $collection = false )
    {
        if ( is_string( $collection ) and $collection != '' )
        {
            $currencyCode = $collection;
        }
        else
        {
            if ( ( $collection instanceof eZProductCollection ) === false )
            {
                $collection = eZProductCollection::fetch( $this->attribute( 'productcollection_id' ) );
            }
            $currencyCode = $collection->attribute( 'currency_code' );
        }

         // Backwards compability for orders done with the price datatype.
        if ( $currencyCode == '' )
        {
            $currencyCode = eZOrder::fetchLocaleCurrencyCode();
        }
        return $currencyCode;
    }

    /*!
      \static
      \returns the local currency code, used by the price datatype.
    */
    static function fetchLocaleCurrencyCode()
    {
        $locale = eZLocale::instance();
        $currencyCode = $locale->currencyShortName();
        return $currencyCode;
    }

    /// \privatesection
    /// The cached status object or \c null if not cached yet.
    public $Status;

}

?>
