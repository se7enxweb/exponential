<?php
/**
 * File containing the eZURLAlias class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZURLAliasML ezurlaliasml.php
  \brief Handles URL aliases in eZ Publish

  URL aliases are different names for existing URLs in eZ Publish.
  Using URL aliases allows for having better looking urls on the webpage
  as well as having fixed URLs pointing to various locations.

  This class handles storing, fetching, moving and subtree updates on
  eZ Publish URL aliases, this performed using methods from eZPersistentObject.

  The table used to store path information is designed to keep each element in
  the path (separated by /) in one row, ie. not the entire path.
  Each row uses the *parent* field to say which element is the parent of the current one,
  a value of 0 means a top-level path element.
  The system also supports path elemens in multiple languages, each language
  is stored in separate rows but with the same path element ID, the exception is
  when the text of multiple languages are the same then they will simply share the
  same row.

  Instead of manipulating path elements directly it is recommended to use one
  the higher level methods for fetching or storing a path.

  For objects the methods getChildren() and getPath() can be used to fetch the child elements and path string.

  Typically you will not have a path element object and should use on of these static functions:

  - storePath() - Stores a given path with specified action, all parent are created if they don't exist.
  - fetchByPath() - Fetch path elements by path string, some wildcard support is also available.
  - translate() - Translate requested path string into the internal path.

  For more detailed path element handling these static methods are available:

  - fetchByAction() - Fetch a path element based on the action.
  - fetchByParentID() - Fetch path elements based on parent ID.
  - fetchPathByActionList() - Fetch path string based on action values, this is more optimized than getPath().

  - setLangMaskAlwaysAvailable() - Updates language mask for path elements based on actions.

  Most of these methods have some common arguments, they can be:
  - $maskLanguages - If true then only elements which matches the currently prioritized languaes is processed.
  - $onlyPrioritized - If true then only the top prioritized language of the elements is considered. Requires $maskLanguages to be set to true.
  - $includeRedirections - If true then elements which redirects to this is also processed.

*/

class eZURLAliasML extends eZPersistentObject
{
    // Return values from storePath()
    const LINK_ID_NOT_FOUND = 1;
    const LINK_ID_WRONG_ACTION = 2;
    const LINK_ALREADY_TAKEN = 3;
    const ACTION_INVALID = 51;
    const DB_ERROR = 101;

    /**
     * Optionally computed path string for this element, used for caching purposes.
     *
     * @var string
     */
    public $Path;

    /**
     * @var int
     */
    public $ID;

    /**
     * @var int
     */
    public $Parent;

    /**
     * @var int
     */
    public $Link;

    /**
     * @var string
     */
    public $Text;

    /**
     * @var string
     */
    public $TextMD5;

    /**
     * @var int
     */
    public $LangMask;

    /**
     * @var string
     */
    public $Action;

    /**
     * @var string
     */
    public $ActionType;

    /**
     * @var int
     */
    public $AliasRedirects;

    /**
     * @var int
     */
    public $IsAlias;

    /**
     * @var bool
     */
    public $IsOriginal;

    /**
     * @var string|null
     */
    private static $charset = null;

    /**
     * Per-request cache of MongoDB URL alias segment lookups, used by translate().
     * A static property (not a function static) so a persistent worker starts
     * each request empty: new, renamed and moved aliases are seen, and the
     * cache cannot grow for the life of the worker.
     *
     * @var array
     */
    private static $mongoSegmentCache = array();

    public function __construct( $row )
    {
        parent::__construct( $row );
        $this->Path = null;
        if ( isset( $row['path'] ) )
        {
            $this->Path = $row['path'];
        }
    }

    static public function definition()
    {
        static $definition = array( "fields" => array( "id" => array( 'name' => 'ID',
                                                        'datatype' => 'integer',
                                                        'default' => 0,
                                                        'required' => true ),
                                         "parent" => array( 'name' => 'Parent',
                                                            'datatype' => 'integer',
                                                            'default' => 0,
                                                            'required' => true ),
                                         "lang_mask" => array( 'name' => 'LangMask',
                                                               'datatype' => 'integer',
                                                               'default' => 0,
                                                               'required' => true ),
                                         "text" => array( 'name' => 'Text',
                                                          'datatype' => 'string',
                                                          'default' => '',
                                                          'required' => true ),
                                         "text_md5" => array( 'name' => 'TextMD5',
                                                              'datatype' => 'string',
                                                              'default' => '',
                                                              'required' => true ),
                                         "action" => array( 'name' => 'Action',
                                                            'datatype' => 'string',
                                                            'default' => '',
                                                            'required' => true ),
                                         "action_type" => array( 'name' => 'ActionType',
                                                                 'datatype' => 'string',
                                                                 'default' => '',
                                                                 'required' => true ),
                                         "link" => array( 'name' => 'Link',
                                                          'datatype' => 'integer',
                                                          'default' => 0,
                                                          'required' => true ),
                                         "is_alias" => array( 'name' => 'IsAlias',
                                                                 'datatype' => 'integer',
                                                                 'default' => 0,
                                                                 'required' => true ),
                                         "is_original" => array( 'name' => 'IsOriginal',
                                                                 'datatype' => 'integer',
                                                                 'default' => 0,
                                                                 'required' => true ),
                                         "alias_redirects" => array( 'name' => 'AliasRedirects',
                                                                     'datatype' => 'integer',
                                                                     'default' => 1,
                                                                     'required' => true ) ),
                      "keys" => array( "parent", "text_md5" ),
                      "function_attributes" => array( "children" => "getChildren",
                                                      "path" => "getPath" ),
                      "class_name" => "eZURLAliasML",
                      "name" => "ezurlalias_ml" );
        return $definition;
    }

    /*!
     Unicode-aware strtolower, performs the conversion by using eZCharTransform
     */
    static function strtolower( $text )
    {
        //We need to detect our internal charset
        if ( self::$charset === null )
        {
            self::$charset = eZTextCodec::internalCharset();
        }

        //First try to use mbstring
        if ( extension_loaded( 'mbstring' ) )
        {
            return mb_strtolower( $text, self::$charset );
        }
        else
        {
            // Fall back if mbstring is not available
            $char = eZCharTransform::instance();
            return $char->transformByGroup( $text, 'lowercase' );
        }
    }

    /*!
     Converts the action property into a real url which responds to the
     module/view on the site.
     */
    function actionURL()
    {
        return eZURLAliasML::actionToUrl( $this->Action );
    }

    /*!
     Creates a new path element with given arguments, MD5 sum is automatically created.

     \param $element The text string for the path element.
     \param $action  Action string.
     \param $parentID ID of parent path element.
     \param $language ID or mask of languages
     \param $languageName Name of language(s), comma separated
     */
    static function create( $element, $action, $parentID, $language )
    {
        $row = array( 'text'      => $element,
                      'text_md5'  => md5( eZURLAliasML::strtolower( $element ) ),
                      'parent'    => $parentID,
                      'lang_mask' => $language,
                      'action'    => $action );
        return new eZURLAliasML( $row );
    }

    /*!
     Overrides the default behaviour to automatically update TextMD5.
     */
    function setAttribute( $name, $value )
    {
        parent::setAttribute( $name, $value );
        if ( $name == 'text' )
        {
            $this->TextMD5 = md5( eZURLAliasML::strtolower( $value ) );
        }
        else if ( $name == 'action' )
        {
            $this->ActionType = null;
        }
    }

    /*!
     Generates the md5 for the alias and stores the values.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function store( $fieldFilters = null )
    {
        // Any change to the alias rows makes the memo stale.
        self::$PathByActionListCache = array();
        self::$mongoSegmentCache = array();

        if ( $this->ID === null )
        {
            $this->ID = self::getNewID();
        }
        if ( $this->Link === null )
        {
            $this->Link = $this->ID;
        }
        if ( $this->TextMD5 === null )
        {
            $this->TextMD5 = md5( eZURLAliasML::strtolower( $this->Text ) );
        }
        $this->IsOriginal = ($this->ID == $this->Link) ? 1 : 0;
        if ( $this->IsAlias )
            $this->IsOriginal = true;
        if ( $this->Action == "nop:" ) // nop entries can always be replaced
            $this->IsOriginal = false;
        if ( strlen( (string)$this->ActionType ) == 0 )
        {
            if ( preg_match( "#^(.+):#", $this->Action, $matches ) )
                $this->ActionType = $matches[1];
            else
                $this->ActionType = 'nop';
        }

        parent::store( $fieldFilters );
    }

    /*!
     \static
     Removes all path elements which matches the action name $actionName and value $actionValue.
     */
    static public function removeByAction( $actionName, $actionValue )
    {
        // If this is an original element we must get rid of all elements which points to it.
        $db = eZDB::instance();
        $action = $actionName . ':' . $actionValue;
        $actionStr = $db->escapeString( $action );
        // First the extra languages: on a server without transactions a failure must not leave their
        // addresses without the one of the main language.
        expExtraLanguageURLAlias::removeAction( $action );
        if ( $db->databaseName() === 'mongo' )
        {
            $db->deleteWhere( 'ezurlalias_ml', [ 'action' => $action ] );
            return;
        }
        $query = "DELETE FROM ezurlalias_ml WHERE action = '{$actionStr}'";
        $db->query( $query );
    }

    /*!
     \static
     Removes a URL-Alias which has parent $parentID, MD5 text $textMD5 and language $language.
     If the entry has only the specified language and there are existing children the entry will be disabled instead of removed.
     If the entry has other languages other than the one which was specified the language bit is removed.

     \param $parentID ID of the parent element
     \param $textMD5  MD5 of the lowercase version of the text, see eZURLAliasML::strtolower().
     \param $language The language entry to remove, can be a string with the locale or a language object (eZContentLanguage).
     \return false when no entry matched or the language does not exist
     */
    public static function removeSingleEntry( $parentID, $textMD5, $language )
    {
        self::$PathByActionListCache = array();
        self::$mongoSegmentCache = array();

        $parentID = (int)$parentID;
        if ( !is_object( $language ) )
            $language = eZContentLanguage::fetchByLocale( $language );
        // A locale the site does not have has no entry to remove.
        if ( !$language instanceof eZContentLanguage )
            return false;
        if ( $language->isExtra() )
            return expExtraLanguageURLAlias::removeEntry( $parentID, $textMD5, (int)$language->attribute( 'id' ) );
        $languageID = (int)$language->attribute( 'id' );
        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezurlalias_ml', [
                [ '$match' => [ 'parent' => $parentID, 'text_md5' => $textMD5,
                                'lang_mask' => [ '$bitsAnySet' => $languageID ] ] ],
            ] );
            if ( count( $rows ) == 0 ) return false;

            $id   = (int)$rows[0]['id'];
            $mask = (int)$rows[0]['lang_mask'];
            if ( ($mask & ~($languageID | 1)) == 0 )
            {
                $db->setError();
                $childRows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [ 'parent' => $id ] ],
                ] );
                // whether there are entries below it is not known
                if ( $db->ErrorMessage !== '' )
                    return false;
                if ( count( $childRows ) > 0 || expExtraLanguageURLAlias::hasChildren( $id ) )
                {
                    $element = new eZURLAliasML( $rows[0] );
                    $element->LangMask = 1;
                    $element->Action = "nop:";
                    $element->ActionType = "nop";
                    $element->IsAlias = 0;
                    $element->store();
                    return;
                }
            }
            // Clear language bit for matching entries
            $newMask = $mask & (~$languageID);
            $db->mongoUpdateMany( 'ezurlalias_ml',
                [ 'parent' => $parentID, 'text_md5' => $textMD5,
                  'lang_mask' => [ '$bitsAnySet' => $languageID ] ],
                [ '$set' => [ 'lang_mask' => $newMask ] ]
            );
            // Delete entries with zero effective lang_mask (no languages remaining): 0 or the always-available bit
            // alone (a bitmask of $bitsAllClear must not be negative, so ~1 matched nothing)
            $db->deleteWhere( 'ezurlalias_ml',
                [ 'parent' => $parentID, 'text_md5' => $textMD5,
                  'lang_mask' => [ '$in' => [ 0, 1 ] ] ]
            );
            return;
        }

        $bitDel   = $db->bitAnd( 'lang_mask' ,  (~$languageID) );
        $bitMatch = $db->bitAnd( 'lang_mask', $languageID ) . ' > 0';
        $bitMask  = $db->bitAnd( 'lang_mask', ~1 );

        // Fetch data for the given entry
        $rows = $db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE parent = {$parentID} AND text_md5 = '" . $db->escapeString( $textMD5 ) . "' AND $bitMatch" );
        if ( count( $rows ) == 0 )
            return false;

        $id   = (int)$rows[0]['id'];
        $mask = (int)$rows[0]['lang_mask'];
        if ( ($mask & ~($languageID | 1)) == 0 )
        {
            // No more languages for this entry so we need to check for children
            $childRows = $db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE parent = {$id}" );
            if ( count( $childRows ) > 0 || expExtraLanguageURLAlias::hasChildren( $id ) )
            {
                // Turn entry into a nop: to disable it
                $element = new eZURLAliasML( $rows[0] );
                $element->LangMask = 1;
                $element->Action = "nop:";
                $element->ActionType = "nop";
                $element->IsAlias = 0;
                $element->store();
                return;
            }
        }
        // Remove language bit from selected entries and remove entries which have no languages.
        $db->query( "UPDATE ezurlalias_ml SET lang_mask = $bitDel WHERE parent = {$parentID} AND text_md5 = '" . $db->escapeString( $textMD5 ) . "' AND $bitMatch" );
        $db->query( "DELETE FROM ezurlalias_ml WHERE parent = {$parentID} AND text_md5 = '" . $db->escapeString( $textMD5 ) . "' AND $bitMask = 0" );
    }

    /*!
     Finds all the children of the current element.

     For more control over the list use fetchByParentID().
     */
    function getChildren()
    {
        return eZURLAliasML::fetchByParentID( $this->ID, true, true, false );
    }

    /*!
     Calculates the full path for the current item and returns it.

     \param $locale The locale for which a path should be calculated.
     \param $incomingLanguageList Array of locale codes representing the prioritized site language list.

     \note If you know the action values of the path use fetchPathByActionList() instead, it is more optimized.
     \note The calculated path is cached in $Path.
     */
    function getPath( $locale = null, $incomingLanguageList = null )
    {
        if ( $this->Path !== null )
            return $this->Path;

        // Fetch path 'text' elements of correct parent path
        $path = array( $this->Text );
        $id = (int)$this->Parent;
        $db = eZDB::instance();
        while ( $id != 0 )
        {
            if ( $db->databaseName() === 'mongo' )
            {
                $rows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [ 'id' => $id ] ],
                ] );
            }
            else
            {
            $query = "SELECT parent, lang_mask, text FROM ezurlalias_ml WHERE id={$id}";
            if ( $locale !== null && is_string( $locale ) )
            {
                // We also want to consider the prioritized language list for the
                // destination siteaccess, so that untranslated objects, are not
                // disregarded from the URL.
                if ( $incomingLanguageList !== null )
                {
                    eZContentLanguage::setPrioritizedLanguages( $incomingLanguageList );
                }

                $langMask = trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) );
                $query .= " AND ({$langMask})";
            }
            $rows = $db->arrayQuery( $query );
            } // end else (SQL)
            $rows = expExtraLanguageURLAlias::withRowsOfID( $rows, $id );

            if ( count( $rows ) == 0 )
            {
                if ( $incomingLanguageList !== null )
                {
                    eZContentLanguage::clearPrioritizedLanguages();
                }
                break;
            }
            $result = eZURLAliasML::choosePrioritizedRow( $rows );

            if ( $incomingLanguageList !== null )
            {
                eZContentLanguage::clearPrioritizedLanguages();
            }

            if ( !$result )
            {
                $result = $rows[0];
            }
            $id = (int)$result['parent'];
            array_unshift( $path, $result['text'] );
        }
        $this->Path = implode( '/', $path );
        return $this->Path;
    }

    /*!
     \static
     Stores the full path $path to point to action $action, any missing parents are created as placeholders (ie. nop:).

     Returns an array containing the entry 'status' which is the status code, is \c true if all went well, a number otherwise (see class constants).
     Will contain 'path' for succesful creation or if the path already exists.

     \param $path String containing full path, leading and trailing slashes are stripped.
     \param $action Action string for entry.
     \param $languageName The language to use for entry, can be a string (locale code, e.g. 'nor-NO') an eZContentLanguage object or false for the top prioritized language.
     \param $linkID Numeric ID for link field, if it is set to false the entry will point to itself. Use this for redirections. Use \c true if you want to create an link/alias which points to a module (ie. no entry in urlalias table).
     \param $alwaysAvailable If true the entry will be available in any language.
     \param $rootID ID of the parent element to start at, use 0/false for the very top.
     \param $cleanupElements If true each element in the path will be cleaned up according to the current URL transformation rules.
     \param $autoAdjustName If true it will adjust the name until it is unique in the path. Used together with $linkID.
     \param $reportErrors If true it will report found errors using eZDebug, if \c false errors are only return in 'status'.
     \param $aliasRedirects If true and an alias is being stored it will redirect (using HTTP 301) to it's destination.
     */
    static function storePath( $path, $action,
                        $languageName = false, $linkID = false, $alwaysAvailable = false, $rootID = false,
                        $cleanupElements = true, $autoAdjustName = false, $reportErrors = true, $aliasRedirects = true )
    {
        // An absolute URL pasted as the alias (https://www.example.com/news) is stored as its path (news), not as the
        // elements "https", "noname2", "www-example-com" and "news". One without a path stays as it was: the empty
        // path is the root node's entry, never something a pasted address may replace.
        $pathOfURL = eZURLAliasML::cleanURL( eZURLAliasML::stripURLOrigin( $path ) );
        $path = $pathOfURL !== '' ? $pathOfURL : eZURLAliasML::cleanURL( $path );
        if ( $languageName === false )
        {
            $languageName = eZContentLanguage::topPriorityMainLanguage();
        }
        if ( is_object( $languageName ) )
        {
            $languageObj  = $languageName;
            $languageID   = (int)$languageName->attribute( 'id' );
            $languageName = $languageName->attribute( 'locale' );
        }
        else
        {
            $languageObj = eZContentLanguage::fetchByLocale( $languageName );
            $languageID  = (int)$languageObj->attribute( 'id' );
        }
        if ( $languageObj->isExtra() )
            return expExtraLanguageURLAlias::storeIn( $path, $action, $languageObj, array( 'linkID' => $linkID, 'rootID' => $rootID, 'cleanup' => $cleanupElements,
                                                                                           'adjust' => $autoAdjustName, 'report' => $reportErrors, 'redirects' => $aliasRedirects ) );
        $languageMask = $languageID;
        if ( $alwaysAvailable )
            $languageMask |= 1;
        // Set before the MongoDB branch, which stores new entries with it too
        $alwaysMask = $alwaysAvailable ? 1 : 0;
        // The action type (eznode of eznode:59) of the entries the MongoDB branch stores; that branch runs before the
        // action is checked below, and stored null as action_type when an existing entry was made the original
        $actionName = preg_match( "#^(.+):(.+)$#", (string)$action, $actionMatches ) ? $actionMatches[1] : '';

        $path = eZURLAliasML::cleanURL( $path );
        $elements = explode( '/', $path );

        $db = eZDB::instance();
        $parentID = 0;

        // If the root ID is specified we will start the parent search from that
        if ( $rootID !== false )
        {
            $parentID = $rootID;
        }
        $i = 0;
        // Top element is handled separately.
        $topElement = array_pop( $elements );
        // Find correct parent, and create missing ones if necessary
        $createdPath = array();

        // ---- MONGODB BRANCH ----
        if ( $db->databaseName() === 'mongo' )
        {
            // the updates below do not go through store()
            self::$PathByActionListCache = array();
            self::$mongoSegmentCache = array();

            // Walk intermediate path elements to resolve correct parentID
            foreach ( $elements as $element )
            {
                if ( $cleanupElements )
                    $element = eZURLAliasML::convertToAlias( $element, 'noname' . (count($createdPath)+1) );
                $elementMD5 = md5( eZURLAliasML::strtolower( $element ) );

                $existingRows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [ 'text_md5' => $elementMD5, 'parent' => (int)$parentID ] ],
                ] );
                if ( count( $existingRows ) == 0 )
                    $existingRows = expExtraLanguageURLAlias::at( $parentID, $element );
                if ( count( $existingRows ) == 0 )
                {
                    $elementObj = eZURLAliasML::create( $element, 'nop:', $parentID, 1 );
                    $elementObj->store();
                    $parentID = (int)$elementObj->attribute( 'id' );
                }
                else
                {
                    $parentID = (int)$existingRows[0]['link'];
                }
                $createdPath[] = $element;
            }

            // Adjust if parent is a special empty-text root node
            if ( $parentID != 0 )
            {
                $parentRows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [ 'id' => (int)$parentID ] ],
                ] );
                if ( !empty( $parentRows ) && strlen( $parentRows[0]['text'] ) == 0 && (int)$parentRows[0]['parent'] == 0 )
                {
                    $createdPath = array();
                    $parentID = 0;
                }
            }

            if ( $linkID === false )
            {
                // ---- Creating / updating an original entry ----
                if ( $cleanupElements )
                    $topElement = eZURLAliasML::convertToAlias( $topElement, 'noname' . (count($createdPath)+1) );

                $curElementID  = null;
                $newElementID  = null;
                $newText       = $topElement;
                $uniqueCounter = 0;

                while ( true )
                {
                    $newText = $topElement;
                    if ( $uniqueCounter > 0 )
                        $newText .= ($uniqueCounter + 1);
                    $taken = expExtraLanguageURLAlias::takenBy( $parentID, $newText, $action );
                    if ( $taken !== false )
                    {
                        if ( !$autoAdjustName )
                        {
                            if ( $reportErrors )
                                eZDebug::writeError( "Tried to store path '{$path}' but the path already exists with action '{$taken}', the new action was '{$action}'" );
                            return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
                        }
                        ++$uniqueCounter;
                        continue;
                    }
                    $newTextMD5 = md5( eZURLAliasML::strtolower( $newText ) );

                    $existingRows = $db->aggregate( 'ezurlalias_ml', [
                        [ '$match' => [ 'parent' => (int)$parentID, 'text_md5' => $newTextMD5 ] ],
                    ] );
                    if ( count( $existingRows ) == 0 )
                    {
                        break; // No entry at this slot, create new
                    }

                    $row      = $existingRows[0];
                    $curID    = (int)$row['id'];
                    $curAction = $row['action'];
                    if ( $curAction == 'nop:' || $curAction == $action || $row['is_original'] == 0 )
                    {
                        $curElementID = $curID;
                        $newElementID = $curID;
                        break;
                    }
                    if ( !$autoAdjustName )
                    {
                        if ( $reportErrors )
                            eZDebug::writeError( "Tried to store path '{$path}' but the path already exists (ID: {$curID}) but with action '{$curAction}', the new action was '{$action}'" );
                        return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
                    }
                    $uniqueCounter++;
                }

                $textMD5str = md5( eZURLAliasML::strtolower( $newText ) );

                // Find existing entry with same action at same level
                if ( $newElementID === null )
                {
                    $actionRows = $db->aggregate( 'ezurlalias_ml', [
                        [ '$match' => [ 'parent' => (int)$parentID, 'action' => $action, 'is_original' => 1, 'is_alias' => 0 ] ],
                    ] );
                    if ( !empty( $actionRows ) )
                        $newElementID = (int)$actionRows[0]['id'];
                }

                $createdElement = null;
                if ( $curElementID !== null )
                {
                    // Check for conflicting entry with same action at this level
                    $actionRows = $db->aggregate( 'ezurlalias_ml', [
                        [ '$match' => [ 'parent' => (int)$parentID, 'action' => $action, 'is_original' => 1, 'is_alias' => 0 ] ],
                    ] );
                    if ( !empty( $actionRows ) )
                    {
                        $existingEntryId = (int)$actionRows[0]['id'];
                        if ( $existingEntryId != $curElementID )
                        {
                            // A reused placeholder hands the rows below it on, unless another row shares its ID
                            $handOn = false;
                            $reusedRow = self::childRow( $db, $parentID, $textMD5str );
                            if ( is_array( $reusedRow ) and $reusedRow['action'] === 'nop:' )
                            {
                                $handOn = self::isOnlyRowOfItsID( $db, $reusedRow );
                                if ( $handOn === null ) return eZURLAliasML::dbError( $db );
                            }
                            $res = $db->mongoUpdateOne( 'ezurlalias_ml',
                                [ 'parent' => (int)$parentID, 'text_md5' => $textMD5str ],
                                [ '$set' => [ 'id' => $existingEntryId ] ]
                            );
                            if ( $res === false ) return eZURLAliasML::dbError( $db );
                            if ( $handOn )
                            {
                                $res = self::moveRowsBelow( $db, $curElementID, $existingEntryId, false, 0 );
                                if ( $res !== true ) return $res;
                            }
                            $curElementID = $existingEntryId;
                        }
                    }
                    // Update existing entry to be the canonical original
                    $db->mongoUpdateOne( 'ezurlalias_ml',
                        [ 'parent' => (int)$parentID, 'text_md5' => $textMD5str ],
                        [ '$set' => [
                            'link'        => $curElementID,
                            // the other languages that have this address keep it
                            'lang_mask'   => ( (int)$existingRows[0]['lang_mask'] & ~1 ) | (int)$languageMask,
                            'text'        => $newText,
                            'action'      => $action,
                            'action_type' => $actionName,
                            'is_alias'    => 0,
                            'is_original' => 1,
                        ] ]
                    );
                    $newElementID = $curElementID;
                }
                else
                {
                    // Create new entry
                    $element = new eZURLAliasML( array(
                        'id'        => $newElementID,
                        'link'      => null,
                        'parent'    => $parentID,
                        'text'      => $newText,
                        'lang_mask' => $languageID | $alwaysMask,
                        'action'    => $action,
                    ) );
                    $element->store();
                    $newElementID   = (int)$element->attribute( 'id' );
                    $createdElement = $element;
                }

                $createdPath[] = $newText;

                $elsewhere = [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5str ] ] ];

                // An old entry that other languages have too stays theirs and loses only this language
                $sharedRows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [ 'action' => $action, 'lang_mask' => [ '$bitsAnySet' => (int)$languageID ], 'is_original' => 1, 'is_alias' => 0, '$or' => $elsewhere ] ],
                ] );
                foreach ( $sharedRows as $row )
                {
                    if ( ( (int)$row['lang_mask'] & ~( $languageID | 1 ) ) === 0 )
                        continue;
                    $res = $db->mongoUpdateOne( 'ezurlalias_ml', [ 'parent' => (int)$row['parent'], 'text_md5' => $row['text_md5'] ],
                                                [ '$set' => [ 'lang_mask' => (int)$row['lang_mask'] & ~$languageID ] ] );
                    if ( $res === false ) return eZURLAliasML::dbError( $db );
                }

                // Mark old aliases for this action as history (is_original = 0)
                $db->mongoUpdateMany( 'ezurlalias_ml',
                    [ 'action'      => $action,
                      'lang_mask'   => [ '$bitsAnySet' => (int)$languageID ],
                      'is_original' => 1,
                      'is_alias'    => 0,
                      '$or'         => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5str ] ] ],
                    ],
                    [ '$set' => [ 'is_original' => 0 ] ]
                );

                // An old entry below the same parent has the ID of the new one. It gets one of its own: an entry that
                // links to another one is a former address and redirects, one that links to itself is an address
                $formerRows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [ 'action' => $action, 'lang_mask' => [ '$bitsAnySet' => (int)$languageID ], 'is_original' => 0, 'id' => (int)$newElementID, '$or' => $elsewhere ] ],
                ] );
                foreach ( $formerRows as $row )
                {
                    $res = $db->mongoUpdateOne( 'ezurlalias_ml', [ 'parent' => (int)$row['parent'], 'text_md5' => $row['text_md5'] ],
                                                [ '$set' => [ 'id' => (int)self::getNewID() ] ] );
                    if ( $res === false ) return eZURLAliasML::dbError( $db );
                }

                // Update history entries to link to the new element
                $db->mongoUpdateMany( 'ezurlalias_ml',
                    [ 'action'      => $action,
                      'lang_mask'   => [ '$bitsAnySet' => (int)$languageID ],
                      'is_original' => 0,
                      '$or'         => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5str ] ] ],
                    ],
                    [ '$set' => [ 'link' => $newElementID, 'is_alias' => 0, 'is_original' => 0 ] ]
                );

                // Move the rows below the old entries of this action to the new entry. Rows that collide with
                // an existing row are resolved one by one; two live subtrees are not merged.
                $res = self::moveChildEntries( $db, $action, $languageID, $newElementID );
                if ( $res !== true ) return $res;
                expExtraLanguageURLAlias::follow( $action, $parentID, $newElementID );
            }
            else
            {
                // ---- Creating a link/alias entry ($linkID !== false) ----
                // The link is only checked: an alias links to itself, on every database. One that links to another entry
                // is a former address, and would redirect also where the editor chose that it does not
                if ( $linkID !== true )
                {
                    $linkID = (int)$linkID;
                    $linkRows = $db->aggregate( 'ezurlalias_ml', [
                        [ '$match' => [ 'id' => $linkID ] ],
                    ] );
                    if ( count( $linkRows ) == 0 )
                    {
                        if ( $reportErrors )
                            eZDebug::writeError( "The link ID $linkID does not exist, cannot create the link", __METHOD__ );
                        return array( 'status' => eZURLAliasML::LINK_ID_NOT_FOUND );
                    }
                    if ( $linkRows[0]['action'] != $action )
                    {
                        if ( $reportErrors )
                            eZDebug::writeError( "The link ID $linkID uses a different action ({$linkRows[0]['action']}) than the requested action ({$action}) for the link, cannot create the link", __METHOD__ );
                        return array( 'status' => eZURLAliasML::LINK_ID_WRONG_ACTION );
                    }
                }

                if ( $cleanupElements )
                    $topElement = eZURLAliasML::convertToAlias( $topElement, 'noname' . (count($createdPath)+1) );

                $curElementID  = null;
                $newText       = $topElement;
                $uniqueCounter = 0;

                while ( true )
                {
                    $newText = $topElement;
                    if ( $uniqueCounter > 0 )
                        $newText .= ($uniqueCounter + 1);
                    $taken = expExtraLanguageURLAlias::takenBy( $parentID, $newText, $action );
                    if ( $taken !== false )
                    {
                        if ( !$autoAdjustName )
                        {
                            if ( $reportErrors )
                                eZDebug::writeError( "Tried to store path '{$path}' but the path already exists with action '{$taken}', the new action was '{$action}'" );
                            return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
                        }
                        ++$uniqueCounter;
                        continue;
                    }
                    $newTextMD5 = md5( eZURLAliasML::strtolower( $newText ) );

                    $existingRows = $db->aggregate( 'ezurlalias_ml', [
                        [ '$match' => [ 'parent' => (int)$parentID, 'text_md5' => $newTextMD5 ] ],
                    ] );
                    if ( count( $existingRows ) == 0 )
                    {
                        break;
                    }
                    $row = $existingRows[0];
                    $curID   = (int)$row['id'];
                    $curLink = (int)$row['link'];
                    $curAction = $row['action'];
                    if ( $curAction == $action )
                    {
                        if ( $curID != $curLink )
                        {
                            $curElementID = $curID;
                            break;
                        }
                        if ( !( (int)$row['lang_mask'] & $languageID ) )
                        {
                            $curElementID = $curID;
                            break;
                        }
                    }
                    else if ( $curAction == 'nop:' || $row['is_original'] == 0 )
                    {
                        $curElementID = $curID;
                        break;
                    }
                    if ( !$autoAdjustName )
                    {
                        if ( $reportErrors )
                            eZDebug::writeError( "Tried to store path but path already exists (ID: {$curID}) with action '{$curAction}'" );
                        return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
                    }
                    $uniqueCounter++;
                }

                $textMD5str = md5( eZURLAliasML::strtolower( $newText ) );
                $createdElement = null;

                if ( $curElementID !== null )
                {
                    $db->mongoUpdateOne( 'ezurlalias_ml',
                        [ 'parent' => (int)$parentID, 'text_md5' => $textMD5str ],
                        [ '$set' => [
                            'link'        => $curElementID,
                            'lang_mask'   => (int)$existingRows[0]['lang_mask'] | (int)$languageMask,
                            'text'        => $newText,
                            'action'      => $action,
                            'action_type' => $actionName,
                            // an alias as the SQL branch stores it: always an alias, which redirects or not
                            'is_alias'    => 1,
                            'is_original' => 1,
                            'alias_redirects' => $aliasRedirects ? 1 : 0,
                        ] ]
                    );
                    $newElementID = $curElementID;
                }
                else
                {
                    $element = new eZURLAliasML( array(
                        'id'        => null,
                        'link'      => null,
                        'parent'    => $parentID,
                        'text'      => $newText,
                        'lang_mask' => $languageID | $alwaysMask,
                        'action'    => $action,
                    ) );
                    // always an alias (one that does not redirect was stored as a history entry of the name)
                    $element->IsAlias = 1;
                    $element->AliasRedirects = $aliasRedirects ? 1 : 0;
                    $element->store();
                    $newElementID   = (int)$element->attribute( 'id' );
                    $createdElement = $element;
                }
                $createdPath[] = $newText;
            }

            return array(
                'status'  => true,
                'path'    => implode( '/', $createdPath ),
                'element' => isset( $createdElement ) ? $createdElement : null,
            );
        }
        // ---- END MONGODB BRANCH ----

        foreach ( $elements as $element )
        {
            $actionStr = $db->escapeString( $action );
            if ( $cleanupElements )
                $element = eZURLAliasML::convertToAlias( $element, 'noname' . (count($createdPath)+1) );
            $elementStr = $db->escapeString( eZURLAliasML::strtolower( $element ) );

            $query = "SELECT * FROM ezurlalias_ml WHERE text_md5 = " . eZURLAliasML::md5( $db, $elementStr, false ) . " AND parent = {$parentID}";
            $rows = $db->arrayQuery( $query );
            if ( count( $rows ) == 0 )
                $rows = expExtraLanguageURLAlias::at( $parentID, $element );
            if ( count( $rows ) == 0 )
            {
                // Create a fake element to ensure we have a parent
                $elementObj = eZURLAliasML::create( $element, "nop:", $parentID, 1 );
                $elementObj->store();
                $parentID = (int)$elementObj->attribute( 'id' );
            }
            else
            {
                $parentID = (int)$rows[0]['link'];
            }
            $createdPath[] = $element;

            ++$i;
        }
        if ( $parentID != 0 )
        {
            $sql = "SELECT text, parent FROM ezurlalias_ml WHERE id = {$parentID}";
            $rows = $db->arrayQuery( $sql );
            if ( count( $rows ) > 0 )
            {
                // A special case. If the special entry with empty text is used as parent
                // the parent must be adjust to 0 (ie. real top level).
                if ( strlen( $rows[0]['text'] ) == 0 && $rows[0]['parent'] == 0 )
                {
                    $createdPath = array();
                    $parentID = 0;
                }
            }
        }

        if ( !preg_match( "#^(.+):(.+)$#", $action, $matches ) )
        {
            return array( 'status' => self::ACTION_INVALID,
                          'error_message' => "The action value " . var_export( $action, true ) . " is invalid",
                          'error_number' => self::ACTION_INVALID,
                          'path'    => null,
                          'element' => null );
        }
        $actionName  = $matches[1];
        $actionValue = $matches[2];
        $existingElementID = null;

        $actionStr = $db->databaseName() === 'mongo' ? $action : $db->escapeString( $action );
        $actionTypeStr = $db->escapeString( $actionName );

        $createdElement = null;
        if ( $linkID === false )
        {
            if ( $cleanupElements )
                $topElement = eZURLAliasML::convertToAlias( $topElement, 'noname' . (count($createdPath)+1) );

            $adjustName = false;
            $curElementID = null;
            $newElementID = null;
            $newText = $topElement;
            $uniqueCounter = 0;

            // Loop until we a valid entry point, which means:
            // 1. The entry does not exist yet, so create a new one
            // 2. The entry exists but is re-usable (e.g. nop or same action)
            // 3. The entry exists and cannot be re-used, instead the name is adjusted to be unique.
            while ( true )
            {
                $newText = $topElement;
                if ( $uniqueCounter > 0 )
                    $newText .= ($uniqueCounter + 1);
                $taken = expExtraLanguageURLAlias::takenBy( $parentID, $newText, $action );
                if ( $taken !== false )
                {
                    if ( !$autoAdjustName )
                    {
                        if ( $reportErrors )
                            eZDebug::writeError( "Tried to store path '{$path}' but the path already exists with action '{$taken}', the new action was '{$action}'" );
                        return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
                    }
                    ++$uniqueCounter;
                    continue;
                }
                $textMD5 = eZURLAliasML::md5( $db, $newText );

                $query = "SELECT * FROM ezurlalias_ml WHERE parent = $parentID AND text_md5 = {$textMD5}";
                $rows = $db->arrayQuery( $query );
                if ( count( $rows ) == 0 )
                {
                    // No such entry, create a new one
                    break;
                }

                $row = $rows[0];
                $curID = (int)$row['id'];
                $curAction = $row['action'];
                if ( $curAction == 'nop:' || $curAction == $action || $row['is_original'] == 0 )
                {
                    // We can reuse the element so record the ID
                    $curElementID = $curID;
                    $newElementID = $curID;
                    break;
                }

                if ( !$autoAdjustName )
                {
                    if ( $reportErrors )
                        eZDebug::writeError( "Tried to store path '{$path}' but the path already exists (ID: {$curID}) but with action '{$curAction}', the new action was '{$action}'" );
                    return array( 'status' => self::LINK_ALREADY_TAKEN,
                                  'path'    => $path,
                                  'element' => null );
                }
                // Need to adjust name, re-iterate
                ++$uniqueCounter;
            }
            $textEsc = $db->escapeString( $newText );

            // See if there is already a node in the same level with the same action
            if ( $newElementID === null )
            {
                $query = "SELECT * FROM ezurlalias_ml " .
                         "WHERE parent = $parentID AND action = '{$actionStr}' AND is_original = 1 AND is_alias = 0";
                $rows = $db->arrayQuery( $query );
                if ( count( $rows ) > 0 )
                {
                    $newElementID = (int)$rows[0]['id'];
                }
            }

            // Create or update the element
            if ( $curElementID !== null )
            {
                // Check if an already existing entry at the same level exists, with a different id
                // if so the id must be updated.
                $query = "SELECT * FROM ezurlalias_ml " .
                         "WHERE parent = $parentID AND action = '{$actionStr}' AND is_original = 1 AND is_alias = 0";
                $rows = $db->arrayQuery( $query );
                if ( count( $rows ) > 0 )
                {
                    $existingEntryId = (int)$rows[0]['id'];

                    if ( $existingEntryId != $curElementID )
                    {
                        // A reused placeholder hands the rows below it on, unless another row shares its ID
                        $reusedRows = $db->arrayQuery( "SELECT * FROM ezurlalias_ml " .
                                                       "WHERE parent = $parentID AND text_md5 = {$textMD5}" );
                        if ( !is_array( $reusedRows ) ) return eZURLAliasML::dbError( $db );
                        $handOn = false;
                        if ( count( $reusedRows ) > 0 and $reusedRows[0]['action'] === 'nop:' )
                        {
                            $handOn = self::isOnlyRowOfItsID( $db, $reusedRows[0] );
                            if ( $handOn === null ) return eZURLAliasML::dbError( $db );
                        }

                        // move history entry to the same id
                        $query = "UPDATE ezurlalias_ml SET id = {$existingEntryId} " .
                                 "WHERE parent = $parentID AND text_md5 = {$textMD5}";
                        $res = $db->query( $query );
                        if ( !$res ) return eZURLAliasML::dbError( $db );
                        if ( $handOn )
                        {
                            $res = self::moveRowsBelow( $db, $curElementID, $existingEntryId, false, 0 );
                            if ( $res !== true ) return $res;
                        }
                        $curElementID = $existingEntryId;
                    }
                }

                $bitOr = $db->bitOr( $db->bitAnd( 'lang_mask', ~1 ), $languageMask );
                // Note: The `text` field is updated too, this ensures case-changes are stored.
                $query = "UPDATE ezurlalias_ml SET link = id, lang_mask = {$bitOr}, text = '{$textEsc}', action = '{$actionStr}', action_type = '{$actionTypeStr}', is_alias = 0, is_original = 1 " .
                         "WHERE parent = $parentID AND text_md5 = {$textMD5}";
                $res = $db->query( $query );
                if ( !$res ) return eZURLAliasML::dbError( $db );
                $newElementID = $curElementID;
            }
            else
            {
                $element = new eZURLAliasML( array( 'id'=> $newElementID,
                                                    'link' => null,
                                                    'parent' => $parentID,
                                                    'text' => $newText,
                                                    'lang_mask' => $languageID | $alwaysMask,
                                                    'action' => $action ) );
                $element->store();
                $newElementID = (int)$element->attribute( 'id' );
                $createdElement = $element;
            }
            $createdPath[] = $newText;

            // OMS-urlalias-fix: mark the old entries of this action and language as history
            // entries and reparent their children. MongoDB uses its own calls (the MongoDB
            // branch at the top of this method returns before reaching this point); every SQL
            // driver (MySQL, PostgreSQL, SQLite, Oracle) runs the SQL step in the else branch.
            if ( $db->databaseName() === 'mongo' )
            {
            // Entries with same action, same language bit, is_original=1, is_alias=0, different position
            $toBeUpdated = $db->aggregate( 'ezurlalias_ml', [ [
                '$match' => [
                    'action'      => $actionStr,
                    'lang_mask'   => [ '$bitsAnySet' => (int)$languageID ],
                    'is_original' => 1,
                    'is_alias'    => 0,
                    '$or'         => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5 ] ] ],
                ],
            ] ] );

            if ( count( $toBeUpdated ) > 0 )
            {
                $languageMask = $toBeUpdated[0]['lang_mask'];
                if ( ( $languageMask & ~( $languageID | 1 ) ) != 0 )
                {
                    // "Composite entry", downgrade current entry
                    $currentEntry = new eZURLAliasML( $toBeUpdated[0] );
                    $currentEntry->LangMask = (int)$currentEntry->LangMask & ~$languageID;
                    $currentEntry->store();
                }
                else
                {
                    // Mark as history element.
                    $db->mongoUpdateMany( 'ezurlalias_ml',
                        [
                            'action'      => $actionStr,
                            'lang_mask'   => [ '$bitsAnySet' => (int)$languageID ],
                            'is_original' => 1,
                            'is_alias'    => 0,
                            '$or'         => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5 ] ] ],
                        ],
                        [ '$set' => [ 'is_original' => 0 ] ]
                    );
                }
            }

            // Look for history elements with same action/language → relink to new entry
            $historyRows = $db->aggregate( 'ezurlalias_ml', [ [
                '$match' => [
                    'action'      => $actionStr,
                    'lang_mask'   => [ '$bitsAnySet' => (int)$languageID ],
                    'is_original' => 0,
                    '$or'         => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5 ] ] ],
                ],
            ] ] );
            foreach ( $historyRows as $row )
            {
                $idtmp = (int)$row['id'];
                if ( $idtmp == $newElementID )
                    $idtmp = self::getNewID();
                $db->mongoUpdateOne( 'ezurlalias_ml',
                    [ 'parent' => (int)$row['parent'], 'text_md5' => $row['text_md5'] ],
                    [ '$set' => [ 'id' => $idtmp, 'link' => $newElementID, 'is_alias' => 0, 'is_original' => 0 ] ]
                );
            }

            // Update links of other entries with same action and language
            $db->mongoUpdateMany( 'ezurlalias_ml',
                [
                    'action'      => $actionStr,
                    'is_original' => 0,
                    'is_alias'    => 0,
                    'lang_mask'   => [ '$bitsAnySet' => (int)$languageID ],
                    '$or'         => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5 ] ] ],
                ],
                [ '$set' => [ 'link' => $newElementID, 'is_alias' => 0, 'is_original' => 0 ] ]
            );

            // Reparent children from old node positions to new element
            $oldNodes = $db->aggregate( 'ezurlalias_ml', [ [
                '$match' => [
                    'action'   => $actionStr,
                    'is_alias' => 0,
                    '$or'      => [ [ 'parent' => [ '$ne' => (int)$parentID ] ], [ 'text_md5' => [ '$ne' => $textMD5 ] ] ],
                ],
            ] ] );
            foreach ( $oldNodes as $row )
            {
                $oldParentID = (int)$row['id'];
                $db->mongoUpdateMany( 'ezurlalias_ml',
                    [ 'parent' => $oldParentID, 'lang_mask' => [ '$bitsAnySet' => (int)$languageID ] ],
                    [ '$set' => [ 'parent' => $newElementID ] ]
                );
            }
            } // end if mongo
            else
            {
            // OMS-urlalias-fix: We want to retain the lang_mask of url entries, but mark others as history elements is_original = 0
            // Furthermore this change is not performed on custom alias entries.
            $bitAnd = $db->bitAnd( 'lang_mask', $languageID );

            // First we look at the entries to mark as history entries, if an entry comprise more languages, it must not be set as history element.
            $query = "SELECT * FROM ezurlalias_ml " .
                     "WHERE action = '{$actionStr}' AND ({$bitAnd} > 0) AND is_original = 1 AND is_alias = 0 AND (parent != $parentID OR text_md5 != {$textMD5})";
            $toBeUpdated = $db->arrayQuery( $query );

            // 0. Check if the entry to be updated represents multiple languages:
            // IF YES:
            //  1. "Downgrade" existing entry, by removing the active translation's language id from the language_mask.
            // IF NO:
            //  1. Mark entry as a history entry

            if ( count( $toBeUpdated ) > 0 )
            {
                $languageMask = $toBeUpdated[0]['lang_mask'];
                if ( ( $languageMask & ~( $languageID | 1 ) ) != 0 )
                {
                    // "Composite entry", downgrade current entry
                    $currentEntry = new eZURLAliasML( $toBeUpdated[0] );
                    $currentEntry->LangMask = (int)$currentEntry->LangMask & ~$languageID;
                    $currentEntry->store();
                }
                else
                {
                    // Mark as history element.
                    $query = "UPDATE ezurlalias_ml SET is_original = 0 " .
                             "WHERE action = '{$actionStr}' AND ({$bitAnd} > 0) AND is_original = 1 AND is_alias = 0 AND (parent != $parentID OR text_md5 != {$textMD5})";
                    $res = $db->query( $query );
                    if ( !$res ) return eZURLAliasML::dbError( $db );
                }
            }

            // OMS-urlalias-fix: instead entries without language we look at history elements with same action (and language)
            // Look for other nodes with the same action and language
            // if found make then link to the new entry
            $bitAnd = $db->bitAnd( 'lang_mask', $languageID );
            $query = "SELECT * FROM ezurlalias_ml " .
                     "WHERE action = '{$actionStr}' AND ({$bitAnd} > 0) AND is_original = 0 AND (parent != $parentID OR text_md5 != {$textMD5})";
            $rows = $db->arrayQuery( $query );
            foreach ( $rows as $row )
            {
                $idtmp = (int)$row['id'];
                if ( $idtmp == $newElementID )
                {
                    $idtmp = self::getNewID();
                }
                $parentIDTmp = (int)$row['parent'];
                $textMD5Tmp = eZURLAliasML::md5( $db, $row['text'] );

                // OMS-urlalias-fix: We do not touch the lang_mask here
                $res = $db->query( "UPDATE ezurlalias_ml SET id = {$idtmp}, link = {$newElementID}, is_alias = 0, is_original = 0 " .
                                   "WHERE parent = {$parentIDTmp} AND text_md5 = {$textMD5Tmp}" );
                if ( !$res ) return eZURLAliasML::dbError( $db );
            }

            // Look for other nodes which is a link for the current action
            // if found make then link to the new entry
            // OMS-urlalias-fix: We only want to update the links of entries within the same language.
            // Also, only to be applied on normal entries, not custom aliases
            $bitAnd = $db->bitAnd( 'lang_mask', $languageID );
            $query = "UPDATE ezurlalias_ml SET link = {$newElementID}, is_alias = 0, is_original = 0 " .
                     "WHERE action = '{$actionStr}' AND is_original = 0 AND is_alias = 0 AND ({$bitAnd} > 0) AND (parent != $parentID OR text_md5 != {$textMD5})";
            $res = $db->query( $query );
            if ( !$res ) return eZURLAliasML::dbError( $db );


            // Move the rows below the old entries of this action to the new entry. Rows that collide with
            // an existing row are resolved one by one; two live subtrees are not merged.
            $res = self::moveChildEntries( $db, $action, $languageID, $newElementID );
            if ( $res !== true ) return $res;
            expExtraLanguageURLAlias::follow( $action, $parentID, $newElementID );
            } // end else (SQL)
        }
        else
        {
            // Check the link ID
            if ( $linkID !== true )
            {
                $linkID = (int)$linkID;
                // Step 1, find existing ID
                if ( $db->databaseName() === 'mongo' )
                    $rows = $db->aggregate( 'ezurlalias_ml', [ [ '$match' => [ 'id' => $linkID ] ] ] );
                else
                    $rows = $db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE id = $linkID" );
                // Some sanity checking
                if ( count( $rows ) == 0 )
                {
                    if ( $reportErrors )
                        eZDebug::writeError( "The link ID $linkID does not exist, cannot create the link", __METHOD__ );
                    return array( 'status' => eZURLAliasML::LINK_ID_NOT_FOUND );
                }
                if ( $rows[0]['action'] != $action )
                {
                    if ( $reportErrors )
                        eZDebug::writeError( "The link ID $linkID uses a different action ({$rows[0]['action']}) than the requested action ({$action}) for the link, cannot create the link", __METHOD__ );
                    return array( 'status' => eZURLAliasML::LINK_ID_WRONG_ACTION );
                }
                // If the element which is pointed to is a link, then grab the link id from that instead
                if ( $rows[0]['link'] != $rows[0]['id'] )
                {
                    $linkID = (int)$rows[0]['link'];
                }
            }
            else
            {
                $linkID = null;
            }

            if ( $cleanupElements )
                $topElement = eZURLAliasML::convertToAlias( $topElement, 'noname' . (count($createdPath)+1) );

            $adjustName = false;
            $curElementID  = null;
            $newText = $topElement;
            $uniqueCounter = 0;
            $rows = null; // Will be filled in by the while loop

            // Loop until we a valid entry point, which means:
            // 1. The entry does not exist yet, so create a new one
            // 2. The entry exists but is re-usable (e.g. nop or same action)
            // 3. The entry exists and cannot be re-used, instead the name is adjusted to be unique.
            while ( true )
            {
                $newText = $topElement;
                if ( $uniqueCounter > 0 )
                    $newText .= ($uniqueCounter + 1);
                $taken = expExtraLanguageURLAlias::takenBy( $parentID, $newText, $action );
                if ( $taken !== false )
                {
                    if ( !$autoAdjustName )
                    {
                        if ( $reportErrors )
                            eZDebug::writeError( "Tried to store path '{$path}' but the path already exists with action '{$taken}', the new action was '{$action}'" );
                        return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
                    }
                    ++$uniqueCounter;
                    continue;
                }
                $textMD5 = eZURLAliasML::md5( $db, $newText );

                $query = "SELECT * FROM ezurlalias_ml WHERE parent = $parentID AND text_md5 = {$textMD5}";
                $rows = $db->arrayQuery( $query );
                if ( count( $rows ) == 0 )
                {
                    // No such entry, create a new one
                    break;
                }

                $row = $rows[0];
                $curID = (int)$row['id'];
                $curLink = (int)$row['link'];
                $curAction = $row['action'];
                if ( $curAction == $action )
                {
                    // If the current node is the same action and is not a link we
                    // cannot replace it with a link node.
                    if ( $curID != $curLink )
                    {
                        // We can reuse the element so record the ID
                        $curElementID = $curID;
                        break;
                    }

                    // If the current node is the same action, but the language is different
                    // (enables adding the same URL alias for other languages)
                    if ( !( (int)$row['lang_mask'] & $languageID ) )
                    {
                        // We can reuse the element so record the ID
                        $curElementID = $curID;
                        break;
                    }
                }
                else if ( $curAction == 'nop:' || $row['is_original'] == 0 )
                {
                    // We can reuse the element so record the ID
                    $curElementID = $curID;
                    break;
                }

                if ( !$autoAdjustName )
                {
                    if ( $reportErrors )
                        eZDebug::writeError( "Tried to store path '{$path}' but the path already exists (ID: {$curID}) but with action '{$curAction}', the new action was '{$action}'" );
                    return array( 'status' => self::LINK_ALREADY_TAKEN,
                                  'path'    => $path,
                                  'element' => null );
                }
                // Need to adjust name, re-iterate
                ++$uniqueCounter;
            }
            $textEsc = $db->escapeString( $newText );

            // Create or update the element
            if ( $curElementID !== null )
            {
                $element = new eZURLAliasML( $rows[0] ); // $rows is from the while loop
                $element->LangMask  |= $languageID | $alwaysMask;
                $element->IsAlias    = 1;
                $element->Action     = $action;
                // Note: The `text` field is updated too, this ensures case-changes are stored.
                $element->Text       = $newText;
                $element->TextMD5    = null;
                $element->ActionType = null;
                $element->Link       = null;
            }
            else
            {
                $element = new eZURLAliasML( array( 'id'=> null,
                                                    'link' => null,
                                                    'parent' => $parentID,
                                                    'text' => $newText,
                                                    'lang_mask' => $languageID | $alwaysMask,
                                                    'action' => $action,
                                                    'is_alias' => 1 ) );
            }
            $element->AliasRedirects = $aliasRedirects ? 1 : 0;
            $element->store();
            $createdPath[]  = $topElement;
            $createdElement = $element;
        }
        return array( 'status' => true,
                      'path'    => join( "/", $createdPath ),
                      'element' => $createdElement );
    }

    /*!
     \static
     \private

     Returns a structure with the current database error.
     \note This is used by storePath().
     */
    static private function dbError( $db )
    {
        return array( 'status' => self::DB_ERROR,
                      'error_message' => $db->errorMessage(),
                      'error_number'  => $db->errorNumber(),
                      'path' => null,
                      'element' => null );
    }

    /*!
     \static
     \private

     Moves the rows below the old entries of \a $action in the language \a $languageID to the entry
     \a $newElementID. An old entry gives up its rows unless another action has a live entry with the same ID
     in that language (or always available): after a reused history entry that ID is shared, and the rows below it
     belong to the other entry.

     \return true, or the structure of dbError()
    */
    static private function moveChildEntries( $db, $action, $languageID, $newElementID )
    {
        $newElementID = (int)$newElementID;
        $languageID = (int)$languageID;
        $mongo = $db->databaseName() === 'mongo';

        if ( $mongo )
        {
            $rows = $db->aggregate( 'ezurlalias_ml', array(
                array( '$match'   => array( 'action' => $action, 'is_alias' => 0, 'id' => array( '$ne' => $newElementID ) ) ),
                array( '$project' => array( '_id' => 0, 'id' => 1 ) ) ) );
        }
        else
        {
            $actionStr = $db->escapeString( $action );
            $rows = $db->arrayQuery( "SELECT DISTINCT id FROM ezurlalias_ml " .
                                     "WHERE action = '{$actionStr}' AND is_alias = 0 AND id != {$newElementID}" );
        }
        if ( !is_array( $rows ) ) return self::dbError( $db );

        $oldIDs = array();
        foreach ( $rows as $row )
            $oldIDs[(int)$row['id']] = true;

        foreach ( array_keys( $oldIDs ) as $oldID )
        {
            // A live entry of another action with this ID, in the language or always available
            if ( $mongo )
            {
                $owners = $db->aggregate( 'ezurlalias_ml', array(
                    array( '$match' => array( 'id' => $oldID, 'link' => $oldID,
                                              'action' => array( '$nin' => array( $action, 'nop:' ) ),
                                              'lang_mask' => array( '$bitsAnySet' => $languageID | 1 ) ) ),
                    array( '$limit' => 1 ) ) );
            }
            else
            {
                $bitAnd = $db->bitAnd( 'lang_mask', $languageID | 1 );
                $owners = $db->arrayQuery( "SELECT id FROM ezurlalias_ml " .
                                           "WHERE id = {$oldID} AND link = id AND action != '{$actionStr}' AND action != 'nop:' " .
                                           "AND ({$bitAnd} > 0)", array( 'limit' => 1 ) );
            }
            if ( !is_array( $owners ) ) return self::dbError( $db );
            if ( count( $owners ) > 0 ) continue;

            $res = self::moveRowsBelow( $db, $oldID, $newElementID, $languageID, 0, $action );
            if ( $res !== true ) return $res;
        }
        return true;
    }

    /*!
     \static
     \private

     Moves the rows with the parent \a $fromID to the parent \a $toID. \a $languageID restricts the move to the
     rows that have the language, \c false moves the rows of all languages. A row whose text the target already
     has is not moved when the row at the target is live or in use. A row at the target that is stale (a history
     row with nothing below it and nothing pointing to it) is deleted and the moving row takes its place. A
     placeholder that no other row shares gives way, at the target or among the moving rows: it is deleted and the
     rows below it move below the other row's link, one level deeper in \a $depth, up to the maximum path depth. A
     moving row that stays gives a warning when it is live or has rows below it. \a $action is the action whose
     entry the rows move to, it is named in that warning.

     \return true, or the structure of dbError()
    */
    static private function moveRowsBelow( $db, $fromID, $toID, $languageID, $depth = 0, $action = '' )
    {
        $fromID = (int)$fromID;
        $toID = (int)$toID;
        $mongo = $db->databaseName() === 'mongo';
        // a move in one language is that of a node, which expExtraLanguageURLAlias::follow() completes
        if ( $languageID === false )
            expExtraLanguageURLAlias::moveBelow( $fromID, $toID );

        // The texts of the rows that move, and of the rows at the target (the key ignores the language)
        $moving = self::childTextHashes( $db, $fromID, $languageID );
        $existing = self::childTextHashes( $db, $toID, false );
        if ( $moving === false or $existing === false ) return self::dbError( $db );

        $kept = array();
        foreach ( array_intersect( $moving, $existing ) as $textMD5 )
        {
            $moveRow = self::childRow( $db, $fromID, $textMD5 );
            $targetRow = self::childRow( $db, $toID, $textMD5 );
            if ( !is_array( $moveRow ) or !is_array( $targetRow ) ) return self::dbError( $db );

            // A placeholder that no other row shares gives way: the rows below it move on
            $giveWay = null;
            if ( $targetRow['action'] === 'nop:' )
            {
                $alone = self::isOnlyRowOfItsID( $db, $targetRow );
                if ( $alone === null ) return self::dbError( $db );
                if ( $alone ) $giveWay = $targetRow;
            }

            if ( $giveWay === null and self::isStaleRow( $targetRow ) and $targetRow['action'] !== 'nop:' )
            {
                $inUse = self::hasDependentRows( $db, (int)$targetRow['id'], true );
                if ( $inUse === null ) return self::dbError( $db );
                if ( !$inUse )
                {
                    $res = self::deleteChildRow( $db, $toID, $textMD5 );
                    if ( $res !== true ) return $res;
                    continue;
                }
            }

            if ( $giveWay === null and $moveRow['action'] === 'nop:' )
            {
                $alone = self::isOnlyRowOfItsID( $db, $moveRow );
                if ( $alone === null ) return self::dbError( $db );
                if ( $alone ) $giveWay = $moveRow;
            }

            if ( $giveWay !== null )
            {
                if ( $depth + 1 >= self::maxPathDepth() )
                {
                    eZDebug::writeWarning( "The URL alias placeholder '{$giveWay['text']}' (element {$giveWay['id']}) keeps its rows: " .
                                           "handing them on would go deeper than the maximum path depth", __METHOD__ );
                    $kept[] = $textMD5;
                    continue;
                }
                $res = self::deleteChildRow( $db, (int)$giveWay['parent'], $textMD5 );
                if ( $res !== true ) return $res;
                // The rows below the placeholder move below the link of the row that stays
                if ( $giveWay === $targetRow )
                    $res = self::moveRowsBelow( $db, (int)$targetRow['id'], (int)$moveRow['link'], false, $depth + 1, $action );
                else
                    $res = self::moveRowsBelow( $db, (int)$moveRow['id'], (int)$targetRow['link'], false, $depth + 1, $action );
                if ( $res !== true ) return $res;
                continue;
            }

            $kept[] = $textMD5;
            $hasRows = self::hasDependentRows( $db, (int)$moveRow['id'], false );
            if ( $hasRows === null ) return self::dbError( $db );
            if ( (int)$moveRow['link'] === (int)$moveRow['id'] or $hasRows )
            {
                eZDebug::writeWarning( "The URL alias element '{$moveRow['text']}' ({$moveRow['action']}, element {$moveRow['id']}) " .
                                       "stays below the old element {$fromID}: the new element {$toID} of '{$action}' already has that text " .
                                       "({$targetRow['action']}, element {$targetRow['id']})", __METHOD__ );
            }
        }

        if ( $mongo )
        {
            $filter = array( 'parent' => $fromID );
            if ( $languageID !== false )
                $filter['lang_mask'] = array( '$bitsAnySet' => (int)$languageID );
            if ( count( $kept ) > 0 )
                $filter['text_md5'] = array( '$nin' => $kept );
            $res = $db->mongoUpdateMany( 'ezurlalias_ml', $filter, array( '$set' => array( 'parent' => $toID ) ) );
        }
        else
        {
            $query = "UPDATE ezurlalias_ml SET parent = {$toID} WHERE parent = {$fromID}";
            if ( $languageID !== false )
                $query .= " AND (" . $db->bitAnd( 'lang_mask', (int)$languageID ) . " > 0)";
            if ( count( $kept ) > 0 )
            {
                $list = array();
                foreach ( $kept as $textMD5 )
                    $list[] = "'" . $db->escapeString( $textMD5 ) . "'";
                $query .= " AND text_md5 NOT IN (" . implode( ', ', $list ) . ")";
            }
            $res = $db->query( $query );
        }
        if ( $res === false ) return self::dbError( $db );
        return true;
    }

    /*!
     \static
     \private

     \return the \c text_md5 values of the rows with the parent \a $parentID that have the language
             \a $languageID (\c false for every language), or \c false if the read failed
    */
    static private function childTextHashes( $db, $parentID, $languageID )
    {
        if ( $db->databaseName() === 'mongo' )
        {
            $match = array( 'parent' => (int)$parentID );
            if ( $languageID !== false )
                $match['lang_mask'] = array( '$bitsAnySet' => (int)$languageID );
            $rows = $db->aggregate( 'ezurlalias_ml', array(
                array( '$match'   => $match ),
                array( '$project' => array( '_id' => 0, 'text_md5' => 1 ) ) ) );
            if ( !is_array( $rows ) ) return false;
            $hashes = array();
            foreach ( $rows as $row )
                $hashes[] = (string)$row['text_md5'];
            return $hashes;
        }

        $query = "SELECT text_md5 FROM ezurlalias_ml WHERE parent = " . (int)$parentID;
        if ( $languageID !== false )
            $query .= " AND (" . $db->bitAnd( 'lang_mask', (int)$languageID ) . " > 0)";
        $hashes = $db->arrayQuery( $query, array( 'column' => 'text_md5' ) );
        return is_array( $hashes ) ? $hashes : false;
    }

    /*!
     \static
     \private

     \return the row with the parent \a $parentID and the text hash \a $textMD5, or \c false if there is none
             or the read failed
    */
    static private function childRow( $db, $parentID, $textMD5 )
    {
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezurlalias_ml', array(
                array( '$match' => array( 'parent' => (int)$parentID, 'text_md5' => $textMD5 ) ),
                array( '$limit' => 1 ) ) );
        }
        else
        {
            $rows = $db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE parent = " . (int)$parentID .
                                     " AND text_md5 = '" . $db->escapeString( $textMD5 ) . "'" );
        }
        return is_array( $rows ) && count( $rows ) > 0 ? $rows[0] : false;
    }

    /*!
     \static
     \private

     Deletes the row with the parent \a $parentID and the text hash \a $textMD5.

     \return true, or the structure of dbError()
    */
    static private function deleteChildRow( $db, $parentID, $textMD5 )
    {
        if ( $db->databaseName() === 'mongo' )
            $res = $db->deleteWhere( 'ezurlalias_ml', array( 'parent' => (int)$parentID, 'text_md5' => $textMD5 ) );
        else
            $res = $db->query( "DELETE FROM ezurlalias_ml WHERE parent = " . (int)$parentID .
                               " AND text_md5 = '" . $db->escapeString( $textMD5 ) . "'" );
        return $res === false ? self::dbError( $db ) : true;
    }

    /*!
     \static
     \private

     \return true if no other row has the ID of \a $row or links to it (the rows below that ID are then the
             row's own); \c false if there is one; \c null if the read failed
    */
    static private function isOnlyRowOfItsID( $db, array $row )
    {
        $id = (int)$row['id'];
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezurlalias_ml', array(
                array( '$match' => array( '$or' => array( array( 'id' => $id ), array( 'link' => $id ) ) ) ),
                array( '$limit' => 2 ) ) );
        }
        else
        {
            $rows = $db->arrayQuery( "SELECT parent, text_md5 FROM ezurlalias_ml WHERE id = {$id} OR link = {$id}",
                                     array( 'limit' => 2 ) );
        }
        if ( !is_array( $rows ) ) return null;
        foreach ( $rows as $other )
        {
            if ( (int)$other['parent'] !== (int)$row['parent'] or (string)$other['text_md5'] !== (string)$row['text_md5'] )
                return false;
        }
        return true;
    }

    /*!
     \static
     \private

     \return true if the row is stale: a placeholder or a history row (it links to another element)
    */
    static private function isStaleRow( array $row )
    {
        return $row['action'] == 'nop:' or (int)$row['link'] != (int)$row['id'];
    }

    /*!
     \static
     \private

     \return true if a row has the parent \a $id, or, with \a $countLinks, a row links to \a $id; \c false if
             there is none; \c null if the read failed
    */
    static private function hasDependentRows( $db, $id, $countLinks )
    {
        $id = (int)$id;
        if ( $db->databaseName() === 'mongo' )
        {
            $match = $countLinks ? array( '$or' => array( array( 'parent' => $id ), array( 'link' => $id ) ) )
                                 : array( 'parent' => $id );
            $rows = $db->aggregate( 'ezurlalias_ml', array( array( '$match' => $match ), array( '$limit' => 1 ) ) );
        }
        else
        {
            $where = $countLinks ? "parent = {$id} OR link = {$id}" : "parent = {$id}";
            $rows = $db->arrayQuery( "SELECT id FROM ezurlalias_ml WHERE {$where}", array( 'limit' => 1 ) );
        }
        if ( !is_array( $rows ) ) return null;
        return count( $rows ) > 0 || expExtraLanguageURLAlias::hasChildren( $id );
    }

    /*!
     \static
     Fetches real path element(s) which matches the action name $actionName and value $actionValue.

     Lets say we have the following elements:

     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     2   6    0      'spam'      'eznode:55'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     5   5    3      'repairman' 'eznode:42'
     6   6    3      'repoman'   'eznode:55'
     === ==== ====== =========== ==========
     \endcode

     then we try to fetch a specific action:
     \code
     $elements = eZURLAliasML::fetchByAction( 'eznode', 5 );
     \endcode

     it would return:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     3   3    0      'bicycle'   'eznode:5'
     === ==== ====== =========== ==========
     \endcode

     Now let's try with an element which is redirecting:
     \code
     $elements = eZURLAliasML::fetchByAction( 'eznode', 10 );
     \endcode

     it would return:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     2   6    0      'spam'      'eznode:55'
     === ==== ====== =========== ==========
     \endcode
     */
    static public function fetchByAction( $actionName, $actionValue, $maskLanguages = false, $onlyPrioritized = false, $includeRedirections = false )
    {
        $action = $actionName . ":" . $actionValue;
        $db = eZDB::instance();
        $actionStr = $db->escapeString( $action );
        $langMask = '';
        // the extra languages whose rows are asked for too
        if ( !$maskLanguages )
            $extra = eZContentLanguage::extraIDs();
        else
            $extra = expExtraLanguageURLAlias::languageIDs( is_string( $maskLanguages ) || is_array( $maskLanguages ) ? (array)$maskLanguages : null );
        if ( $maskLanguages === true )
        {
            $langMask = "(" . trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) ) . ") AND ";
        }
        else if ( is_string( $maskLanguages ) || is_array( $maskLanguages ) )
        {
            // maskByLocale can support array input, here we only want one item.
            $mask = eZContentLanguage::maskByLocale( (array)$maskLanguages );
            $langFilter = $db->bitAnd( 'lang_mask', $mask );
            $langMask = "({$langFilter} > 0) AND";
        }
        $query = "SELECT * FROM ezurlalias_ml WHERE $langMask action = '$actionStr'";
        if ( !$includeRedirections )
        {
            $query .= " AND is_original = 1 AND is_alias = 0";
        }

        if ( $db->databaseName() === 'mongo' )
        {
            $mongoFilter = [ 'action' => $action ];
            if ( !$includeRedirections )
            {
                $mongoFilter['is_original'] = 1;
                $mongoFilter['is_alias']    = 0;
            }
            if ( $maskLanguages === true )
            {
                // Use current site's language mask from the active language list
                $activeLangs = eZContentLanguage::fetchList();
                $mask = 0;
                foreach ( $activeLangs as $lang )
                    $mask |= $lang->mask();
                if ( $mask )
                    $mongoFilter['lang_mask'] = [ '$bitsAnySet' => $mask ];
            }
            elseif ( is_string( $maskLanguages ) || is_array( $maskLanguages ) )
            {
                $mask = eZContentLanguage::maskByLocale( (array)$maskLanguages );
                if ( $mask )
                    $mongoFilter['lang_mask'] = [ '$bitsAnySet' => (int)$mask ];
            }
            // only extra languages are asked for: no row here has one
            $rows = $extra && isset( $mask ) && !$mask ? array() : $db->aggregate( 'ezurlalias_ml', [ [ '$match' => $mongoFilter ] ] );
        }
        else
        {
            $rows = $db->arrayQuery( $query );
        }
        if ( $extra )
            $rows = array_merge( $rows, expExtraLanguageURLAlias::find( array( 'action' => $action, 'language_id' => $extra ) + ( $includeRedirections ? array() : array( 'is_original' => 1, 'is_alias' => 0 ) ) ) );
        if ( count( $rows ) == 0 )
            return array();
        return self::objects( eZURLAliasML::filterRows( $rows, $onlyPrioritized ) );
    }

    /*!
     \static
     Fetches path element(s) which matches the parent ID $id.

     Lets say we have the following elements:

     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     2   6    0      'spam'      'eznode:55'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     5   5    3      'repairman' 'eznode:42'
     6   6    3      'repoman'   'eznode:55'
     === ==== ====== =========== ==========

     then we try to fetch a specific ID:
     \code
     eZURLAliasML::fetchByParentID( 0 );
     \endcode

     it would return (ie. no redirections):
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     === ==== ====== =========== ==========
     \endcode

     Now let's try with an element which is redirecting:
     \code
     $includeRedirections = true;
     eZURLAliasML::fetchByParentID( 0, false, false, $includeRedirections );
     \endcode

     it would return:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     2   6    0      'spam'      'eznode:55'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     === ==== ====== =========== ==========
     \endcode
    */
    static public function fetchByParentID( $id, $maskLanguages = false, $onlyPrioritized = false, $includeRedirections = true )
    {
        $db = eZDB::instance();
        $id = (int)$id;
        $redirSQL = '';
        if ( !$includeRedirections )
        {
            $redirSQL = " AND is_original = 1";
        }
        $langMask = '';
        if ( $maskLanguages )
        {
            $langMask = "(" . trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) ) . ") AND ";
        }
        $query = "SELECT * FROM ezurlalias_ml WHERE $langMask parent = {$id} $redirSQL";

        if ( $db->databaseName() === 'mongo' )
        {
            $filter = [ 'parent' => $id ];
            if ( !$includeRedirections ) $filter['is_original'] = 1;
            if ( $maskLanguages )
            {
                $activeLangs = eZContentLanguage::fetchList();
                $mask = 0;
                foreach ( $activeLangs as $lang ) $mask |= $lang->mask();
                if ( $mask ) $filter['lang_mask'] = [ '$bitsAnySet' => $mask ];
            }
            $rows = $db->aggregate( 'ezurlalias_ml', [
                [ '$match' => $filter ],
            ] );
        }
        else
            $rows = $db->arrayQuery( $query );
        $extra = $maskLanguages ? expExtraLanguageURLAlias::languageIDs() : eZContentLanguage::extraIDs();
        if ( $extra )
            $rows = array_merge( $rows, expExtraLanguageURLAlias::find( array( 'parent' => $id, 'language_id' => $extra ) + ( $includeRedirections ? array() : array( 'is_original' => 1 ) ) ) );
        return self::objects( eZURLAliasML::filterRows( $rows, $onlyPrioritized ) );
    }

    /**
     * The objects of rows of ezurlalias_ml, and of rows of exp_urlalias (they have a language_id) among them.
     *
     * @param array $rows
     * @return eZURLAliasML[]
     */
    static public function objects( $rows )
    {
        $objects = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            foreach ( eZPersistentObject::handleRows( array( $row ), isset( $row['language_id'] ) ? 'expExtraLanguageURLAlias' : 'eZURLAliasML', true ) as $object )
                $objects[] = $object;
        return $objects;
    }

    /**
     * Whether this is an address in the language; not only because it is always available.
     *
     * @param eZContentLanguage $language
     * @return bool
     */
    public function isInLanguage( $language )
    {
        return self::rowHasLanguage( array( 'lang_mask' => $this->LangMask, 'language_id' => $this instanceof expExtraLanguageURLAlias ? $this->LanguageID : 0 ), $language );
    }

    /**
     * @param array $row with lang_mask, or with language_id for an extra language
     * @param eZContentLanguage $language
     * @return bool
     */
    static public function rowHasLanguage( $row, $language )
    {
        return $language->isExtra() ? (int)( $row['language_id'] ?? 0 ) === (int)$language->attribute( 'id' )
                                    : ( (int)$row['lang_mask'] & $language->mask() ) > 0;
    }

    /*!
     \static
     Fetches the path string based on the action $actionName and the values $actionValues.
     The first entry in $actionValues would be the top-most path element in the path
     the second entry the child of the first path element and so on.

     Lets say we have the following elements:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     2   6    0      'spam'      'eznode:55'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     5   5    3      'repairman' 'eznode:42'
     6   6    3      'repoman'   'eznode:55'
     === ==== ====== =========== ==========
     \endcode

     then we try to fetch a specific ID:
     \code
     $path = eZURLAliasML::fetchPathByActionList( 'eznode', array( 3, 5 ) );
     \endcode

     it would return:
     \code
     'bicycle/repairman'
     \endcode

     \note This function is faster than getPath() since it can fetch all elements in one SQL.
     \note If the fetched elements does not point to each other (parent/id) then null is returned.
     */
    static public function fetchPathByActionList( $actionName, $actionValues, $locale = null )
    {
        // The same path is asked for many times while one page renders - once
        // per link to a node, and again for every ancestor of it. On MongoDB
        // each call is a round trip, and the front page was spending a third
        // of its query budget re-answering questions it had already answered.
        // Same inputs, same answer, and the cache lives only for this request.
        $memoKey = null;
        if ( is_array( $actionValues ) && $actionValues )
        {
            $memoKey = self::pathMemoKey( $actionName, $actionValues, $locale );
            if ( array_key_exists( $memoKey, self::$PathByActionListCache ) )
                return self::$PathByActionListCache[$memoKey];
        }

        $result = self::computePathByActionList( $actionName, $actionValues, $locale );

        if ( $memoKey !== null )
            self::$PathByActionListCache[$memoKey] = $result;

        return $result;
    }

    /** Per-request memo for fetchPathByActionList(); cleared by expireCache(). */
    static public $PathByActionListCache = array();

    /**
     * The key of a path in the memo. A path depends on the site languages too, and code can change them within a
     * request (eZContentLanguage::setPrioritizedLanguages()).
     *
     * @param string $actionName
     * @param array $actionValues
     * @param string|null $locale
     * @return string
     */
    private static function pathMemoKey( $actionName, array $actionValues, $locale )
    {
        return $actionName . '|' . (string)$locale . '|' . implode( ',', eZContentLanguage::prioritizedLanguageCodes() ) . '|' . implode( ',', $actionValues );
    }

    static protected function computePathByActionList( $actionName, $actionValues, $locale = null )
    {
        if ( !is_array( $actionValues ) || count( $actionValues ) == 0 )
        {
            eZDebug::writeError( "Action values array must not be empty", __METHOD__ );
            return null;
        }
        list( $actionMap, $objects ) = self::loadActionRows( $actionName, $actionValues );
        return self::composePathByActionList( $actionName, $actionValues, $actionMap, $objects, $locale );
    }

    /**
     * Fills the per-request memo of fetchPathByActionList() for the URL aliases of several nodes at once (a page of
     * a list): the alias rows and the objects of every node on their paths are read in two queries, instead of two
     * per node, and each path is then made exactly as fetchPathByActionList() makes it. eZContentObjectTreeNode::
     * urlAlias() of these nodes then reads from memory.
     *
     * @param eZContentObjectTreeNode[] $nodes
     * @return int how many paths were made
     */
    static public function primePathsForNodes( array $nodes )
    {
        $contentRootID = (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' );
        $requests = array();
        foreach ( $nodes as $node )
        {
            if ( !$node instanceof eZContentObjectTreeNode || (int)$node->attribute( 'node_id' ) === $contentRootID )
                continue;
            $pathArray = $node->pathArray();
            array_shift( $pathArray );
            if ( $pathArray )
                $requests[] = array( $pathArray, $node->CurrentLanguage );
        }
        return self::primePathLists( $requests );
    }

    /**
     * primePathsForNodes() for paths given as data: each entry is array( path node ids without node 1, language ),
     * as eZContentObjectTreeNode::pathWithNames() asks fetchPathByActionList() for them. Paths already in the memo are
     * skipped; the rest are read in two queries.
     *
     * @param array $requests
     * @return int how many paths were made
     */
    static public function primePathLists( array $requests )
    {
        $lists = array();
        $union = array();
        foreach ( $requests as $request )
        {
            if ( !is_array( $request ) || empty( $request[0] ) || !is_array( $request[0] ) )
                continue;
            list( $pathArray, $locale ) = array( $request[0], isset( $request[1] ) ? $request[1] : null );
            $memoKey = self::pathMemoKey( 'eznode', $pathArray, $locale );
            if ( array_key_exists( $memoKey, self::$PathByActionListCache ) || isset( $lists[$memoKey] ) )
                continue;
            $lists[$memoKey] = array( $pathArray, $locale );
            foreach ( $pathArray as $value )
                $union[(string)$value] = $value;
        }
        if ( !$lists )
            return 0;
        list( $actionMap, $objects ) = self::loadActionRows( 'eznode', array_values( $union ) );
        foreach ( $lists as $memoKey => $list )
            self::$PathByActionListCache[$memoKey] = self::composePathByActionList( 'eznode', $list[0], $actionMap, $objects, $list[1] );
        return count( $lists );
    }

    /**
     * The alias rows of the actions (grouped by action) and the objects of the nodes they name.
     *
     * @param string $actionName
     * @param array $actionValues
     * @return array array( action => rows, node id => eZContentObject )
     */
    static protected function loadActionRows( $actionName, array $actionValues )
    {
        $db = eZDB::instance();
        $actionList = array();
        foreach ( $actionValues as $i => $value )
        {
            $actionList[] = "'" . $db->escapeString( $actionName . ":" . $value ) . "'";
        }
        $actionStr = join( ", ", $actionList );
        $filterSQL = trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) );
        $query = "SELECT id, parent, lang_mask, text, action FROM ezurlalias_ml WHERE ( {$filterSQL} ) AND action in ( {$actionStr} ) AND is_original = 1 AND is_alias=0";
        if ( $db->databaseName() === 'mongo' )
        {
            $actionStrings = [];
            foreach ( $actionValues as $value )
                $actionStrings[] = $actionName . ':' . $value;

            // The same language filter $filterSQL applies above. Without it
            // the rows of languages this siteaccess does not serve came back
            // too, and the loop below - which only ever matches a prioritised
            // language - fell through to "no row was chosen" for every
            // German-only node instead of returning quietly the way the SQL
            // path does. $convert keeps a mask stored as a string or left
            // null from breaking the comparison.
            $languageMask = 1; // 1 - always available objects
            foreach ( eZContentLanguage::prioritizedLanguages() as $language )
                $languageMask += $language->mask();

            $rows = $db->aggregate( 'ezurlalias_ml', [
                [ '$match' => [
                    'action' => [ '$in' => $actionStrings ],
                    'is_original' => 1,
                    'is_alias' => 0,
                    '$expr' => [ '$gt' => [
                        [ '$bitAnd' => [
                            [ '$convert' => [ 'input' => '$lang_mask', 'to' => 'long',
                                              'onError' => 0, 'onNull' => 0 ] ],
                            $languageMask ] ],
                        0 ] ],
                ] ],
                [ '$project' => [ '_id' => 0, 'id' => 1, 'parent' => 1, 'lang_mask' => 1, 'text' => 1, 'action' => 1 ] ],
            ] );
            if ( $rows === false ) $rows = [];
        }
        else
        {
            $rows = $db->arrayQuery( $query );
        }
        if ( $extra = expExtraLanguageURLAlias::languageIDs() )
        {
            $actions = array();
            foreach ( $actionValues as $value )
                $actions[] = $actionName . ':' . $value;
            $rows = array_merge( $rows, expExtraLanguageURLAlias::find( array( 'action' => $actions, 'language_id' => $extra, 'is_original' => 1, 'is_alias' => 0 ) ) );
        }
        $objects = eZContentObject::fetchByNodeID( $actionValues );
        $actionMap = array();
        foreach ( $rows as $row )
        {
            $action = $row['action'];
            if ( !isset( $actionMap[$action] ) )
                $actionMap[$action] = array();
            $actionMap[$action][] = $row;
        }
        return array( $actionMap, $objects );
    }

    /**
     * The path of the actions from the rows of loadActionRows() (which may hold the rows of other actions too).
     *
     * @param string $actionName
     * @param array $actionValues
     * @param array $actionMap
     * @param array $objects
     * @param string|null $locale
     * @return string|null
     */
    static protected function composePathByActionList( $actionName, array $actionValues, array $actionMap, $objects, $locale = null )
    {
        if ( $locale !== null && is_string( $locale ) && !empty( $locale ) )
        {
            $selectedLanguage = eZContentLanguage::fetchByLocale( $locale );
            $prioritizedLanguages = eZContentLanguage::prioritizedLanguages();
            // Add $selectedLanguage on top of $prioritizedLanguages to take it into account with the highest priority
            if ( $selectedLanguage instanceof eZContentLanguage )
                array_unshift( $prioritizedLanguages, $selectedLanguage );
        }
        else
        {
            $prioritizedLanguages = eZContentLanguage::prioritizedLanguages();
        }

        $path = array();
        $lastID = false;
        $orderedActionValues = array_values( $actionValues );
        foreach ( $orderedActionValues as $actionIndex => $actionValue )
        {
            $action = $actionName . ":" . $actionValue;
            if ( !isset( $actionMap[$action] ) )
            {
                // An ancestor above the aliased tree owns no alias row of its
                // own: the multisite installer hands the empty root element to
                // the siteaccess home node, which leaves the content root
                // without one. Such an ancestor contributes nothing to the
                // path, so skip it rather than throwing the path away - doing
                // the latter made every link on the site fall back to
                // content/view/full/<id>.
                //
                // Only while nothing has been chosen yet: a gap in the middle
                // of a path really does mean the path cannot be built.
                if ( !$path && $lastID === false )
                    continue;

//                eZDebug::writeError( "The action '{$action}' was not found in the database for the current language language filter, cannot calculate path." );
                return null;
            }
            $actionRows = $actionMap[$action];

            // A node can own more than one alias row. A site's home node owns
            // both the empty root element and its own named one, and both
            // carry a bit of the prioritised language, so the language
            // preference below picks whichever came back first. Picking the
            // empty one leaves $lastID pointing at a row that none of the
            // children hang off, the chain check further down then rejects the
            // whole path, and every link on the site falls back to
            // content/view/full/<id>.
            //
            // Narrow the candidates to the rows the next element actually
            // hangs off before choosing between them, and only when that
            // leaves something - a path whose last element is the home node
            // still resolves to the empty root element, which is correct.
            if ( count( $actionRows ) > 1 && isset( $orderedActionValues[$actionIndex + 1] ) )
            {
                $nextAction = $actionName . ":" . $orderedActionValues[$actionIndex + 1];
                if ( isset( $actionMap[$nextAction] ) )
                {
                    $nextParents = array();
                    foreach ( $actionMap[$nextAction] as $nextRow )
                        $nextParents[(int)$nextRow['parent']] = true;

                    $chained = array();
                    foreach ( $actionRows as $row )
                    {
                        if ( isset( $nextParents[(int)$row['id']] ) )
                            $chained[] = $row;
                    }

                    if ( $chained )
                        $actionRows = $chained;
                }
            }

            $defaultRow = null;
            foreach( $prioritizedLanguages as $language )
            {
                foreach ( $actionRows as $row )
                {
                    $langMask   = (int)$row['lang_mask'];
                    if ( self::rowHasLanguage( $row, $language ) )
                    {
                        $defaultRow = $row;
                        break 2;
                    }
                    // If the 'always available' bit is set AND it corresponds to the main language, then choose it as the default.
                    // An object without a name in the languages of the site is not in the list (its name row may lack the bit,
                    // as that of the start page the platform's installer makes): the bit of the address decides then
                    if ( $langMask & 1 && ( !isset( $objects[$actionValue] ) || $objects[$actionValue]->attribute( 'initial_language_id' ) & $langMask ) )
                    {
                        $defaultRow = $row;
                    }
                }
            }
            if ( $defaultRow )
            {
                $id = (int)$defaultRow['id'];
                $paren = (int)$defaultRow['parent'];

                // If the parent is 0 it means the element is at the top, ie. reset the path and lastID
                if ( $paren == 0 )
                {
                    $lastID = false;
                    $path = array();
                }

                $path[] = $defaultRow['text'];

                // Check for a valid path
                if ( $lastID !== false && $lastID != $paren )
                {
                    eZDebug::writeError( "The parent ID $paren of element with ID $id does not point to the last entry which had ID $lastID, incorrect path would be calculated, aborting" );
                    return null;
                }
                $lastID = $id;
            }
            else
            {
                // No row was found
                eZDebug::writeError( "Fatal error, no row was chosen for action " . $actionName . ":" . $actionValue );
                return null;
            }
        }
        return join( "/", $path );
    }

    /*!
     \static
     Fetches the path element(s) which has the path $uriString.
     If $glob is set it will use $uriString as the folder to search in and $glob as
     the starting text to match against.

     Lets say we have the following elements:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     2   6    0      'spam'      'eznode:55'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     5   5    3      'repairman' 'eznode:42'
     6   6    3      'repoman'   'eznode:55'
     === ==== ====== =========== ==========
     \endcode

     Then we try to fetch a specific path:
     \code
     $elements = eZURLAliasML::fetchByPath( "bicycle/repairman" );
     \endcode

     we would get:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     5   5    3      'repairman' 'eznode:42'
     === ==== ====== =========== ==========
     \endcode

     \code
     $elements = eZURLAliasML::fetchByPath( "bicycle", "rep" ); // bicycle/rep*
     \endcode

     we would get:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     5   5    3      'repairman' 'eznode:42'
     6   6    3      'repoman'   'eznode:55'
     === ==== ====== =========== ==========
     \endcode
     */
    /**
     * The rows fetchByPath()'s join returns (e0_id, e0_link, e0_text ..., and for the last element e<n>_parent,
     * e<n>_lang_mask, e<n>_action), read with single-table queries, one element at a time: each element under the
     * link of the one before it, in the prioritised languages, compared by text_md5 as the join compares. For an
     * engine that translates no join (MongoDB), and for a siteaccess with an extra language, whose rows are in
     * exp_urlalias: with it an address in use comes before a former one and the better language before the other,
     * and the rows have what translate() needs too. At most 100 rows.
     *
     * @param eZDBInterface $db
     * @param string[] $elements
     * @param string|false $glob one more element, which begins with this text
     * @return array
     */
    static protected function fetchPathRowsElementByElement( $db, array $elements, $glob = false )
    {
        $extra = expExtraLanguageURLAlias::languageIDs();
        if ( $glob !== false )
            $elements[] = $glob;
        $mask = 1;
        foreach ( eZContentLanguage::prioritizedLanguages() as $language )
            $mask += $language->mask();
        $inMask = 'lang_mask & ' . (int)$mask . ' > 0';
        if ( $extra && $db->databaseName() !== 'mongo' )
            $inMask = '( ' . trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) ) . ' )';
        $partials = array( array( 'row' => array(), 'parent' => 0 ) );
        $last = count( $elements ) - 1;
        foreach ( $elements as $i => $element )
        {
            $md5 = md5( eZURLAliasML::strtolower( $element ) );
            $next = array();
            foreach ( $partials as $partial )
            {
                $isGlob = $glob !== false && $i === $last;
                $rows = $db->arrayQuery( 'SELECT id, parent, lang_mask, text, action, link' . ( $extra ? ', text_md5, is_alias, is_original, alias_redirects' : '' ) . ' FROM ezurlalias_ml WHERE parent = ' . (int)$partial['parent']
                                         . ( $isGlob ? " AND text LIKE '" . $db->escapeString( $glob ) . "%'" : " AND text_md5 = '" . $db->escapeString( $md5 ) . "'" ) . " AND $inMask" );
                if ( $extra && is_array( $rows ) )
                {
                    $where = array( 'parent' => (int)$partial['parent'], 'language_id' => $extra );
                    $rows = array_merge( $rows, expExtraLanguageURLAlias::find( $isGlob ? $where : $where + array( 'text_md5' => $md5 ), $isGlob ? (string)$glob : '' ) );
                    $rank = function ( $row ) {
                        return array( (int)$row['is_original'], (int)( $row['action'] !== 'nop:' ), self::languageScore( $row ) );
                    };
                    usort( $rows, function ( $a, $b ) use ( $rank ) { return $rank( $b ) <=> $rank( $a ); } );
                }
                foreach ( is_array( $rows ) ? $rows : array() as $row )
                {
                    $pathRow = $partial['row'];
                    $table = 'e' . $i;
                    $pathRow[$table . '_id'] = $row['id'];
                    $pathRow[$table . '_link'] = $row['link'];
                    $pathRow[$table . '_text'] = $row['text'];
                    if ( $extra )
                    {
                        $pathRow[$table . '_text_md5'] = $row['text_md5'];
                        $pathRow[$table . '_is_alias'] = $row['is_alias'];
                        $pathRow[$table . '_alias_redirects'] = $row['alias_redirects'];
                    }
                    if ( $i === $last )
                    {
                        if ( isset( $row['language_id'] ) )
                            $pathRow[$table . '_language_id'] = $row['language_id'];
                        $pathRow[$table . '_parent'] = $row['parent'];
                        $pathRow[$table . '_lang_mask'] = $row['lang_mask'];
                        $pathRow[$table . '_action'] = $row['action'];
                    }
                    $next[] = array( 'row' => $pathRow, 'parent' => (int)$row['link'] );
                    if ( count( $next ) >= 100 )
                        break 2;
                }
            }
            if ( !$next )
                return array();
            $partials = $next;
        }
        $pathRows = array();
        foreach ( $partials as $partial )
            $pathRows[] = $partial['row'];
        return $pathRows;
    }

    static public function fetchByPath( $uriString, $glob = false )
    {
        $uriString = eZURLAliasML::cleanURL( $uriString );

        if ( $uriString == '' && $glob !== false )
            $elements = array();
        else
            $elements = explode( '/', $uriString );
        $len      = count( $elements );
        // One self-join per element: a path deeper than any alias can be is not looked up at all
        if ( $len + ( $glob !== false ? 1 : 0 ) > self::maxPathDepth() )
            return array();
        $db = eZDB::instance();
        $i = 0;
        $selects = array();
        $tables  = array();
        $conds   = array();
        $prevTable = false;
        $extra = expExtraLanguageURLAlias::languageIDs();
        $pathElements = $elements;
        foreach ( $extra ? array() : $elements as $element )
        {
            $table     = "e" . $i;
            $langMask  = trim( eZContentLanguage::languagesSQLFilter( $table, 'lang_mask' ) );

            if ( $glob === false && ($i == $len - 1) )
                $selects[] = eZURLAliasML::generateFullSelect( $table );
            else
                $selects[] = eZURLAliasML::generateSelect( $table, $i, $len );
            $tables[]  = "ezurlalias_ml " . $table;
            $conds[]   = eZURLAliasML::generateCond( $table, $prevTable, $i, $langMask, $element );
            $prevTable = $table;
            ++$i;
        }
        if ( $extra )
            $i = $glob !== false ? ++$len : $len;
        else if ( $glob !== false )
        {
            ++$len;
            $table     = "e" . $i;
            $langMask  = trim( eZContentLanguage::languagesSQLFilter( $table, 'lang_mask' ) );

            $selects[] = eZURLAliasML::generateFullSelect( $table );
            $tables[]  = "ezurlalias_ml " . $table;
            $conds[]   = eZURLAliasML::generateGlobCond( $table, $prevTable, $i, $langMask, $glob );
            $prevTable = $table;
            ++$i;
        }
        $elementOffset = $i - 1;
        if ( $extra || $db->databaseName() === 'mongo' && $glob === false )
        {
            // the MongoDB driver translates no join: the same rows, one element at a time
            $pathRows = self::fetchPathRowsElementByElement( $db, $pathElements, $glob );
        }
        else
        {
            $query = "SELECT DISTINCT " . join( ", ", $selects ) . " FROM " . join( ", ", $tables ) . " WHERE " . join( " AND ", $conds );
            $pathRows = $db->arrayQuery( $query );
        }
        if ( !is_array( $pathRows ) )
            $pathRows = array();
        $elements = array();
        if ( count( $pathRows ) > 0 )
        {
            foreach ( $pathRows as $pathRow )
            {
                $redirectLink = false;
                $table = "e" . $elementOffset;
                $element = array( 'id'        => $pathRow[$table . "_id"],
                                  'parent'    => $pathRow[$table . "_parent"],
                                  'lang_mask' => $pathRow[$table . "_lang_mask"],
                                  'text'      => $pathRow[$table . "_text"],
                                  'action'    => $pathRow[$table . "_action"],
                                  'link'      => $pathRow[$table . "_link"] );
                if ( isset( $pathRow[$table . '_language_id'] ) )
                    $element['language_id'] = $pathRow[$table . '_language_id'];
                $path = array();
                $lastID = false;
                for ( $i = 0; $i < $len; ++$i )
                {
                    $table = "e" . $i;
                    $id   = $pathRow[$table . "_id"];
                    $link = $pathRow[$table . "_link"];
                    $path[] = $pathRow[$table . "_text"];
                    if ( $link != $id )
                    {
                        // Mark the redirect link
                        $redirectLink = $link;
                        $redirectOffset = $i;
                    }
                    $lastID = $link;
                }
                if ( $redirectLink )
                {
                    $newLinkID = $redirectLink;
                    // Resolve new links until a real element is found.
                    // TODO: Add max redirection count?
                    while ( $newLinkID )
                    {
                        $query = "SELECT id, parent, lang_mask, text, link FROM ezurlalias_ml WHERE id={$newLinkID}";
                        $rows = $db->arrayQuery( $query );
                        if ( count( $rows ) == 0 )
                        {
                            return false;
                        }
                        $newLinkID = false;
                        if ( $rows[0]['id'] != $rows[0]['link'] )
                            $newLinkID = (int)$rows[0]['link'];
                    }
                    $id = (int)$newLinkID;
                    $path = array();

                    // Fetch path 'text' elements of correct parent path
                    while ( $id != 0 )
                    {
                        $query = "SELECT parent, lang_mask, text FROM ezurlalias_ml WHERE id={$id}";
                        $rows = expExtraLanguageURLAlias::withRowsOfID( $db->arrayQuery( $query ), $id );
                        if ( count( $rows ) == 0 )
                        {
                            break;
                        }
                        $result = eZURLAliasML::choosePrioritizedRow( $rows );
                        if ( !$result )
                        {
                            $result = $rows[0];
                        }
                        $id = (int)$result['parent'];
                        array_unshift( $path, $result['text'] );
                    }
                    // Fill in end of path elements
                    for ( $i = $redirectOffset; $i < $len; ++$i )
                    {
                        $table = "e" . $i;
                        $path[] = $pathRow[$table . "_text"];
                    }
                }
                $element['path'] = implode( '/', $path );
                $elements[] = $element;
            }
        }
        $rows = array();
        $ids = array();
        // Discard duplicates
        foreach ( $elements as $element )
        {
            $id = (int)$element['id'];
            if ( isset( $ids[$id] ) )
                continue;
            $ids[$id] = true;
            $rows[] = $element;
        }
        return self::objects( $rows );
    }

    /*!
     \static
     The same as 'fetchByPath' but extracting nodeID from action.
     Only first entry will be processed if 'fetchByPath' returns multiple result(e.g. $glob is wildcard).
     \return nodeID on success or \c false otherwise.
     */
    static public function fetchNodeIDByPath( $uriString, $glob = false )
    {
        $nodeID = false;

        $urlAliasMLList = eZURLAliasML::fetchByPath( $uriString, $glob );
        if ( is_array( $urlAliasMLList ) && count( $urlAliasMLList ) > 0 )
            $nodeID = eZURLAliasML::nodeIDFromAction( $urlAliasMLList[0]->Action );

        return $nodeID;
    }

    /**
     * The deepest path translate() and fetchByPath() look up: site.ini [URLTranslator] MaxPathDepth (default 30, at
     * least 1). Each element of a path is one self-join of ezurlalias_ml.
     *
     * @return int
     */
    static public function maxPathDepth()
    {
        $ini = eZINI::instance();
        $depth = $ini->hasVariable( 'URLTranslator', 'MaxPathDepth' ) ? (int)$ini->variable( 'URLTranslator', 'MaxPathDepth' ) : 30;
        return $depth > 0 ? $depth : 30;
    }

    /*!
     \static
     Transforms the URI if there exists an alias for it, the new URI is replaced in $uri.
     \return \c true is if successful, \c false otherwise
     \return The string with new url is returned if the translation was found, but the resource has moved.

     Lets say we have the following elements:
     \code
     === ==== ====== =========== ==========
     id  link parent text        action
     === ==== ====== =========== ==========
     1   1    0      'ham'       'eznode:4'
     2   6    0      'spam'      'eznode:55'
     3   3    0      'bicycle'   'eznode:5'
     4   4    0      'superman'  'nop:'
     5   5    3      'repairman' 'eznode:42'
     6   6    3      'repoman'   'eznode:55'
     === ==== ====== =========== ==========
     \endcode

     then we try to translate a path:
     \code
     $uri = "bicycle/repairman";
     $result = eZURLAliasML::translate( $uri );
     if ( $result )
     {
         echo $result, "\n";
         echo $uri, "\n";
     }
     \endcode

     we would get:
     \code
     '1'
     'content/view/full/42'
     \endcode

     If we then were to try:
     \code
     $uri = "spam";
     $result = eZURLAliasML::translate( $uri );
     if ( $result )
     {
         echo $result, "\n";
         echo $uri, "\n";
     }
     \endcode

     we would get:
     \code
     'bicycle/repoman'
     'error/301'
     \endcode

     Trying a non-existing path:
     \code
     $uri = "spam/a-lot";
     $result = eZURLAliasML::translate( $uri );
     if ( $result )
     {
         echo $result, "\n";
         echo $uri, "\n";
     }
     \endcode

     then $result would be empty:

     Alterntively we can also do a reverse lookup:
     \code
     $uri = "content/view/full/55";
     $result = eZURLAliasML::translate( $uri, true );
     if ( $result )
     {
         echo $result, "\n";
         echo $uri, "\n";
     }
     \endcode

     we would get:
     \code
     '1'
     'bicycle/repoman'
     \endcode
    */
    static public function translate( &$uri, $reverse = false )
    {
        if ( $uri instanceof eZURI )
        {
            $uriString = $uri->elements();
        }
        else
        {
            $uriString = $uri;
        }
        $uriString = eZURLAliasML::cleanURL( $uriString );
        $internalURIString = $uriString;
        $originalURIString = $uriString;

        if ( $reverse )
        {
            return eZURLAliasML::reverseTranslate( $uri, $uriString, $internalURIString );
        }

        $ini = eZINI::instance();

        $prefixAdded = false;
        $prefix = self::getPathPrefix();

        if ( $prefix )
        {
            $escapedPrefix = preg_quote( $prefix, '#' );
            // Only prepend the path prefix if it's not already the first element of the url.
            if ( !preg_match( "#^$escapedPrefix(/.*)?$#i", $uriString )  )
            {
                $exclude = $ini->hasVariable( 'SiteAccessSettings', 'PathPrefixExclude' )
                           ? $ini->variable( 'SiteAccessSettings', 'PathPrefixExclude' )
                           : false;
                $breakInternalURI = false;
                foreach ( $exclude as $item )
                {
                    $escapedItem = preg_quote( $item, '#' );
                    if ( preg_match( "#^$escapedItem(/.*)?$#i", $uriString )  )
                    {
                        $breakInternalURI = true;
                        break;
                    }
                }

                if ( !$breakInternalURI )
                {
                    $internalURIString = $prefix . '/' . $uriString;
                    $prefixAdded = true;
                }
            }
        }

        // One self-join per element: a request for /a/b/c/... deeper than any alias can be is not an alias, and the
        // query for it is not run (a crawler with endless paths kept the database busy with joins of dozens of tables)
        if ( substr_count( $internalURIString, '/' ) + 1 > self::maxPathDepth() )
            return false;

        $db = eZDB::instance();

        if ( expExtraLanguageURLAlias::languageIDs() )
        {
            $elements = explode( '/', $internalURIString );
            $len      = count( $elements );
            $return   = false;
            $urlAliasArray = self::fetchPathRowsElementByElement( $db, $elements );
        }
        else if ( $db->databaseName() !== 'mongo' )
        {

            $elements = explode( '/', $internalURIString );
            $len      = count( $elements );

            $i = 0;
            $selects = array();
            $tables  = array();
            $conds   = array();
            foreach ( $elements as $element )
            {
                $table = "e" . $i;

                $selectString = "{$table}.id AS {$table}_id, ";
                $selectString .= "{$table}.link AS {$table}_link, ";
                $selectString .= "{$table}.text AS {$table}_text, ";
                $selectString .= "{$table}.text_md5 AS {$table}_text_md5, ";
                $selectString .= "{$table}.is_alias AS {$table}_is_alias, ";

                if ( $i == $len - 1 )
                    $selectString .= "{$table}.action AS {$table}_action, ";

                $selectString .= "{$table}.alias_redirects AS {$table}_alias_redirects";
                $selects[] = $selectString;

                $tables[]  = "ezurlalias_ml " . $table;
                $langMask = trim( eZContentLanguage::languagesSQLFilter( $table, 'lang_mask' ) );
                if ( $i == 0 )
                {
                    $conds[]   = "{$table}.parent = 0 AND ({$langMask}) AND {$table}.text_md5 = " . eZURLAliasML::md5( $db, $element );
                }
                else
                {
                    $conds[]   = "{$table}.parent = {$prevTable}.link AND ({$langMask}) AND {$table}.text_md5 = " . eZURLAliasML::md5( $db, $element );
                }
                $prevTable = $table;
                ++$i;
            }

            $query = "SELECT " . join( ", ", $selects ) . " FROM " . join( ", ", $tables ) . " WHERE " . join( " AND ", $conds );
            $return = false;
            $urlAliasArray = $db->arrayQuery( $query, array( 'limit' => 1 ) );
        }
        elseif( $db->databaseName() == 'mongo' )
        {
            // Iterative per-segment lookup: mirrors the MySQL multi-table JOIN
            // by walking the parent→link chain one path segment at a time.
            // self::$mongoSegmentCache avoids repeated MongoDB round-trips for the
            // same (parent, text_md5) pair within one request (e.g. admin nav links).
            $mongoSegmentCache =& self::$mongoSegmentCache;
            // the languages of the site, and what is always available, as in the query of the other databases
            $languageMask = 1;
            foreach ( eZContentLanguage::prioritizedLanguages() as $language )
                $languageMask |= $language->mask();

            $elements = explode( '/', $internalURIString );
            $len      = count( $elements );
            $return   = false;
            $parent   = 0;
            $pathRow  = [];
            $valid    = true;
            for ( $i = 0; $i < $len; $i++ )
            {
                $element   = $elements[$i];
                $hash      = md5( eZURLAliasML::strtolower( $element ) );
                $cacheKey  = $languageMask . ':' . $parent . ':' . $hash;
                if ( array_key_exists( $cacheKey, $mongoSegmentCache ) )
                {
                    $cached = $mongoSegmentCache[$cacheKey];
                    if ( $cached === null )
                    {
                        $valid = false;
                        break;
                    }
                    $rows = [ $cached ];
                }
                else
                {
                $rows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => [
                        'parent'   => $parent,
                        'text_md5' => $hash,
                        'lang_mask' => [ '$bitsAnySet' => $languageMask ],
                    ] ],
                    [ '$sort'    => [ 'lang_mask' => -1 ] ],
                    [ '$limit'   => 1 ],
                    [ '$project' => [ '_id' => 0 ] ],
                ] );
                $mongoSegmentCache[$cacheKey] = empty( $rows ) ? null : $rows[0];
                }
                if ( empty( $rows ) )
                {
                    $valid = false;
                    break;
                }
                $r     = $rows[0];
                $table = 'e' . $i;
                $pathRow[$table . '_id']              = (int)( $r['id']              ?? 0 );
                $pathRow[$table . '_link']            = (int)( $r['link']            ?? $r['id'] ?? 0 );
                $pathRow[$table . '_text']            =       ( $r['text']            ?? $element );
                $pathRow[$table . '_text_md5']        =       ( $r['text_md5']        ?? '' );
                $pathRow[$table . '_is_alias']        = (int)( $r['is_alias']        ?? 0 );
                $pathRow[$table . '_alias_redirects'] = (int)( $r['alias_redirects'] ?? 0 );
                if ( $i == $len - 1 )
                {
                    $pathRow[$table . '_action'] = $r['action'] ?? '';
                }
                $parent = (int)( $r['link'] ?? $r['id'] ?? 0 );
            }
            $urlAliasArray = $valid ? [ $pathRow ] : [];
        }
        
        if ( is_array( $urlAliasArray ) && count( $urlAliasArray ) > 0 )
        {
            $pathRow = $urlAliasArray[0];
            $l   = count( $pathRow );
            $redirectLink = false;
            $redirectAction = false;
            $lastID = false;
            $action = false;
            $verifiedPath = array();
            $doRedirect = false;

            for ( $i = 0; $i < $len; ++$i )
            {
                $table = "e" . $i;
                $id   = $pathRow[$table . "_id"];
                $link = $pathRow[$table . "_link"];
                $text = $pathRow[$table . "_text"];
                $isAlias = $pathRow[$table . '_is_alias'];
                $aliasRedirects = $pathRow[$table . '_alias_redirects'];
                $verifiedPath[] = $text;
                if ( $i == $len - 1 )
                {
                    $action = $pathRow[$table . "_action"];
                }
                if ( $link != $id )
                {
                    $doRedirect = true;
                }
                else if ( $isAlias && $action !== false )
                {
                    if ( $aliasRedirects )
                    {
                        // If the entry is an alias and we have an action we redirect to the original
                        // url of that action.
                        $redirectAction = $action;
                        $doRedirect = true;
                    }
                }
                $lastID = $link;
            }

            if ( !$doRedirect )
            {
                $verifiedPathString = implode( '/', $verifiedPath );
                // Check for case difference
                if ( $prefixAdded )
                {
                    if ( strcmp( $originalURIString, substr( $verifiedPathString, strlen( $prefix ) + 1 ) ) != 0 )
                    {
                        $doRedirect = true;
                    }
                }
                else if ( strcmp( $verifiedPathString, $internalURIString ) != 0 )
                {
                    $doRedirect = true;
                }
            }

            if ( preg_match( "#^module:(.+)$#", $action, $matches ) and $doRedirect )
            {
                $uriString = 'error/301';
                $return = $matches[1];
            }
            else if ( $doRedirect )
            {
                if ( $redirectAction !== false )
                {
                    if ( $db->databaseName() === 'mongo' )
                    {
                        $rows = $db->aggregate( 'ezurlalias_ml', [
                            [ '$match' => [ 'action' => $action, 'is_original' => 1, 'is_alias' => 0 ] ],
                            [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
                            [ '$limit' => 1 ],
                        ] );
                    }
                    else
                    {
                        $query = "SELECT id FROM ezurlalias_ml WHERE action = '" . $db->escapeString( $action ) . "' AND is_original = 1 AND is_alias = 0";
                        $rows  = $db->arrayQuery( $query );
                    }
                    if ( count( $rows ) > 0 )
                    {
                        $id        = (int)$rows[0]['id'];
                    }
                    else
                    {
                        // The action has no original URL to redirect to, so the alias is served as a
                        // non-redirecting one.
                        $id        = false;
                        $uriString = eZURLAliasML::actionToUrl( $action );
                        $return    = true;
                    }
                }
                else
                {
                    $id = (int)$lastID;
                }

                if ( $id !== false )
                {
                    $pathData = array();
                    // Figure out the correct path by iterating down the parents until we have all
                    // elements figured out.

                    while ( $id != 0 )
                    {
                        if ( $db->databaseName() === 'mongo' )
                        {
                            $rows = $db->aggregate( 'ezurlalias_ml', [
                                [ '$match' => [ 'id' => $id ] ],
                                [ '$project' => [ '_id' => 0, 'parent' => 1, 'lang_mask' => 1, 'text' => 1 ] ],
                            ] );
                        }
                        else
                        {
                            $query = "SELECT parent, lang_mask, text FROM ezurlalias_ml WHERE id={$id}";
                            $rows = $db->arrayQuery( $query );
                        }
                        $rows = expExtraLanguageURLAlias::withRowsOfID( $rows, $id );
                        if ( count( $rows ) == 0 )
                        {
                            break;
                        }
                        $result = eZURLAliasML::choosePrioritizedRow( $rows );
                        if ( !$result )
                        {
                            $result = $rows[0];
                        }
                        $id = (int)$result['parent'];
                        array_unshift( $pathData, $result['text'] );
                    }
                    $uriString = 'error/301';
                    $return = join( "/", $pathData );
                }

                // Remove prefix of redirect uri if needed
                if ( $prefix && is_string( $return ) )
                {
                    if ( strncasecmp( $return, $prefix . '/', strlen( $prefix ) + 1 ) == 0 )
                    {
                        $return = substr( $return, strlen( $prefix ) + 1 );
                    }
                }
            }
            else
            {
                // See http://issues.ez.no/19062
                // If $uriString matches a nop action, we need to check if we also match a wildcard
                // since we might want to translate it.
                // Default action for nop actions is to display the root node "/" (see eZURLAliasML::actionToURL())
                if ( strpos( $action, 'nop') !== false && eZURLWildcard::wildcardExists( $uriString ) )
                {
                    $return = false;
                }
                else
                {
                    $uriString = eZURLAliasML::actionToUrl( $action );
                    $return = true;
                }

            }

            if ( $uri instanceof eZURI )
            {
                $uri->setURIString( $uriString, false );
            }
            else
            {
                $uri = $uriString;
            }
        }

        return $return;
    }

    /*!
     \private
     \static
     Perform reverse translation of uri, that is from system-url to url alias.
     */
    static public function reverseTranslate( &$uri, $uriString, $internalURIString )
    {
        $db = eZDB::instance();

        $action = eZURLAliasML::urlToAction( $internalURIString );
        if ( $action !== false )
        {
            $actionStr = $db->escapeString( $action );

            if ( $db->databaseName() === 'mongo' )
            {
                // Fetch the action entry
                $activeLangs = eZContentLanguage::fetchList();
                $mask = 0;
                foreach ( $activeLangs as $lang ) $mask |= $lang->mask();
                $filter = [ 'action' => $action, 'is_original' => 1, 'is_alias' => 0 ];
                if ( $mask ) $filter['lang_mask'] = [ '$bitsAnySet' => $mask ];
                $rows = $db->aggregate( 'ezurlalias_ml', [
                    [ '$match' => $filter ],
                ] );
                $rows = self::withOriginals( $rows, array( 'action' => $action ) );
                $path = [];
                if ( count( $rows ) != 0 )
                {
                    $row = eZURLAliasML::choosePrioritizedRow( $rows );
                    if ( $row === false ) $row = $rows[0];
                    $paren = (int)$row['parent'];
                    $path[] = $row['text'];
                    while ( $paren != 0 )
                    {
                        $pFilter = [ 'id' => $paren, 'is_original' => 1, 'is_alias' => 0 ];
                        if ( $mask ) $pFilter['lang_mask'] = [ '$bitsAnySet' => $mask ];
                        $rows = self::withOriginals( $db->aggregate( 'ezurlalias_ml', [ [ '$match' => $pFilter ] ] ), array( 'id' => $paren ) );
                        if ( count( $rows ) != 0 )
                        {
                            $row = eZURLAliasML::choosePrioritizedRow( $rows );
                            if ( $row === false ) $row = $rows[0];
                            $paren = (int)$row['parent'];
                            array_unshift( $path, $row['text'] );
                        }
                        else break;
                    }
                    $uriStr = join( '/', $path );
                    $uriStr = self::removePathPrefixFromURI( $uriStr );
                    if ( $uri instanceof eZURI ) $uri->setURIString( $uriStr, false );
                    else $uri = $uriStr;
                    return true;
                }
                return false;
            }

            $langMask = trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) );
            $query = "SELECT id, parent, lang_mask, text, action FROM ezurlalias_ml WHERE ($langMask) AND action='{$actionStr}' AND is_original = 1 AND is_alias = 0";
            $rows = self::withOriginals( $db->arrayQuery( $query ), array( 'action' => $action ) );
            $path = array();
            $count = count( $rows );
            if ( $count != 0 )
            {
                $row = eZURLAliasML::choosePrioritizedRow( $rows );
                if ( $row === false )
                {
                    $row = $rows[0];
                }
                $paren = (int)$row['parent'];
                $path[] = $row['text'];
                // We have the parent so now do an iterative lookup until we have the top element
                while ( $paren != 0 )
                {
                    $query = "SELECT id, parent, lang_mask, text FROM ezurlalias_ml WHERE ($langMask) AND id=$paren AND is_original = 1 AND is_alias = 0";
                    $rows = self::withOriginals( $db->arrayQuery( $query ), array( 'id' => $paren ) );
                    $count = count( $rows );
                    if ( $count != 0 )
                    {
                        $row = eZURLAliasML::choosePrioritizedRow( $rows );
                        if ( $row === false )
                        {
                            $row = $rows[0];
                        }
                        $paren = (int)$row['parent'];
                        array_unshift( $path, $row['text'] );
                    }
                    else
                    {
                        eZDebug::writeError( "Lookup of parent ID $paren failed, cannot perform reverse lookup of alias." );
                        return false;
                    }
                }
                $uriString = join( '/', $path );
                $uriString = self::removePathPrefixFromURI( $uriString );
                if ( $uri instanceof eZURI )
                {
                    $uri->setURIString( $uriString, false );
                }
                else
                {
                    $uri = $uriString;
                }
                return true;
            }
            else
            {
                return false;
            }
        }
        return false;
    }

    /** $rows and the addresses in the extra languages of the siteaccess that meet the condition. */
    static private function withOriginals( $rows, array $where )
    {
        $extra = expExtraLanguageURLAlias::languageIDs();
        return $extra ? array_merge( $rows, expExtraLanguageURLAlias::find( $where + array( 'language_id' => $extra, 'is_original' => 1, 'is_alias' => 0 ) ) ) : $rows;
    }

    /*!
     \private
     \static
     Returns PathPrefix without leading or trailing slashes if it's configured. Otherwise returns false.
     */
    static public function getPathPrefix()
    {
        $ini = eZINI::instance();

        return $ini->hasVariable( 'SiteAccessSettings', 'PathPrefix' ) &&
            $ini->variable( 'SiteAccessSettings', 'PathPrefix' ) != ''
            ? eZURLAliasML::cleanURL( $ini->variable( 'SiteAccessSettings', 'PathPrefix' ) )
            : false;
    }

    /*!
     \private
     \static
     Remove PathPrefix from the URI string, if it's configured and not affected by PathPrefixExclude. Returns the URI string.
     */
    static public function removePathPrefixFromURI($uriString)
    {
        $ini = eZINI::instance();

        $prefix = self::getPathPrefix();
        if ( !$prefix )
        {
            return $uriString;
        }

        $exclude = $ini->hasVariable( 'SiteAccessSettings', 'PathPrefixExclude' )
            ? (array)$ini->variable( 'SiteAccessSettings', 'PathPrefixExclude' )
            : array();
        foreach ( $exclude as $item )
        {
            $escapedItem = preg_quote( $item, '#' );
            if ( preg_match( "#^$escapedItem(/.*)?$#i", $uriString ) )
            {
                return $uriString;
            }
        }

        // The prefix is a whole first path element: "Shop" is removed from "Shop/a" and "Shop", not from "Shopping/a".
        $escapedPrefix = preg_quote( $prefix, '#' );
        $modifiedUriString = preg_replace( "#^$escapedPrefix(/|$)#i", '', $uriString );
        return $modifiedUriString === null ? $uriString : $modifiedUriString;
    }

    /*!
     \static
     Checks if url translation should be used on the current url.

     \param $uri The current eZUri object
     */
    static public function urlTranslationEnabledByUri( eZURI $uri )
    {
        if ( $uri->isEmpty() )
            return false;

        $ini = eZINI::instance();
        if ( $ini->variable( 'URLTranslator', 'Translation' ) === 'enabled' )
        {
            if ( $ini->variable( 'URLTranslator', 'TranslatableSystemUrls' ) === 'disabled' )
            {
                $moduleName = $uri->element( 0 );
                $moduleINI  = eZINI::instance( 'module.ini' );
                $moduleList = $moduleINI->variable( 'ModuleSettings', 'ModuleList' );
                if ( in_array( $moduleName, $moduleList, true ) )
                  return false;
            }
            return true;
        }
        return false;
    }

    /*!
     \static
     Checks if the text entry $text is unique on the current level in the URL path.
     If not the name is adjusted with a number at the end until it becomes unique.
     The unique text string is returned.

     \param $text The text element which is to be checked
     \param $action The action string which is to be excluded from the check. Set to empty string to disable the exclusion.
     \param $linkCheck If true then it will see all existing entries as taken.
     */
    static public function findUniqueText( $parentElementID, $text, $action, $linkCheck = false, $languageID = false )
    {
        $db = eZDB::instance();
        $uniqueNumber =  0;
        // If there is no parent we need to check against reserved words
        if ( $parentElementID == 0 )
        {
            $moduleINI = eZINI::instance( 'module.ini' );
            $reserved = $moduleINI->variable( 'ModuleSettings', 'ModuleList' );
            foreach ( $reserved as $res )
            {
                if ( strcasecmp( $text, $res ) == 0 )
                {
                    // The name is a reserved word so it needs to be changed
                    ++$uniqueNumber;
                    break;
                }
            }
        }
        $suffix = '';
        if ( $uniqueNumber )
            $suffix = $uniqueNumber + 1;

        $actionSQL = '';
        if ( strlen( $action ) > 0 )
        {
            $actionEsc = $db->escapeString( $action );
            $actionSQL = "AND action != '$actionEsc'";
        }
        $languageSQL = "";
        if ( $languageID !== false )
        {
            $languageSQL = "AND " . $db->bitAnd(  'lang_mask', $languageID ) . ' > 0';
        }
        // Loop until we find a unique name
        while ( true )
        {
            $textEsc = eZURLAliasML::md5( $db, $text . $suffix );
            $query = "SELECT * FROM ezurlalias_ml WHERE parent = $parentElementID $actionSQL $languageSQL AND text_md5 = $textEsc";
            if ( !$linkCheck )
            {
                $query .= " AND is_original = 1";
            }
            if ( $db->databaseName() === 'mysql' )
            {
                $query .= ' LOCK IN SHARE MODE';
            }
            if ( $db->databaseName() === 'mongo' )
            {
                $textMD5 = md5( eZURLAliasML::strtolower( $text . $suffix ) );
                $mongoFilter = [ 'parent' => (int)$parentElementID, 'text_md5' => $textMD5 ];
                if ( strlen( $action ) > 0 )
                    $mongoFilter['action'] = [ '$ne' => $action ];
                if ( $languageID !== false )
                    $mongoFilter['lang_mask'] = [ '$bitsAnySet' => (int)$languageID ];
                if ( !$linkCheck )
                    $mongoFilter['is_original'] = 1;
                $rows = $db->aggregate( 'ezurlalias_ml', [ [ '$match' => $mongoFilter ] ] );
            }
            else
            {
                $rows = $db->arrayQuery( $query );
            }
            if ( count( $rows ) == 0 && expExtraLanguageURLAlias::takenBy( $parentElementID, $text . $suffix, $action, $linkCheck ) === false )
            {
                return $text . $suffix;
            }

            ++$uniqueNumber;
            $suffix = $uniqueNumber + 1;
        }
    }

    /*!
     \static
     Updates the lang_mask field for path elements which matches action $actionName and value $actionValue.
     If $langID is false then bit 0 (the *always available* bit) will be removed, otherwise it will set bit 0 for the chosen language and remove it for other languages.
     */
    static public function setLangMaskAlwaysAvailable( $langID, $actionName, $actionValue )
    {
        if ( !$actionName )
        {
            eZDebug::writeError( "ActionName value must not be empty", __METHOD__ );
            return null;
        }
        $db = eZDB::instance();
        if ( is_array( $actionName ) )
        {
            $actions = array();
            foreach ( $actionName as $actionItem )
            {
                $action = $actionItem[0] . ":" . $actionItem[1];
                $actions[] = "'" . $db->escapeString( $action ) . "'";
            }
            $actionSql = "action in (" . implode( ', ', $actions ) . ")";
        }
        else
        {
            $action = $actionName . ":" . $actionValue;
            $actionSql = "action = '" . $db->escapeString( $action ) . "'";
        }
        if ( $langID !== false )
        {
            // Set the 0 bit for chosen language
            $bitOp = $db->bitOr( 'lang_mask', 1 );
            $langWhere = ' AND ' . $db->bitAnd( 'lang_mask' , (int)$langID ) . ' > 0';

            $query = "UPDATE ezurlalias_ml SET lang_mask = $bitOp WHERE $actionSql $langWhere";
            $db->query( $query );

            // Clear the 0 bit for all other languages
            $bitOp = $db->bitAnd( 'lang_mask', ~1 );
            $langWhere = ' AND ' . $db->bitAnd( 'lang_mask' , (int)$langID ) . ' = 0';

            $query = "UPDATE ezurlalias_ml SET lang_mask = $bitOp WHERE $actionSql $langWhere";
            $db->query( $query );
        }
        else
        {
            $bitOp = $db->bitAnd( 'lang_mask', ~1 );
            $query = "UPDATE ezurlalias_ml SET lang_mask = $bitOp WHERE $actionSql";
            $db->query( $query );
        }
    }

    /**
     * Chooses the most prioritized row (based on language) of $rows and returns it.
     * @param array $rows
     * @return array|false The most prioritized row, or false if no match was found
     */
    static public function choosePrioritizedRow( $rows )
    {
        $result = false;
        $score = 0;
        foreach ( $rows as $row )
        {
            if ( $result )
            {
                $newScore = eZURLAliasML::languageScore( $row );
                if ( $newScore > $score )
                {
                    $result = $row;
                    $score = $newScore;
                }
            }
            else
            {
                $result = $row;
                $score = eZURLAliasML::languageScore( $row );
            }
        }

        // If score is still 0, this means that the objects languages don't
        // match the INI settings, and these should be fix according to the doc.
        if ( $score == 0 )
        {
            eZDebug::writeWarning(
                "None of the available languages are prioritized in the SiteLanguageList setting. An arbitrary language will be used.",
                __METHOD__ );
        }

        return $result;
    }

    /*!
     \static
     \private
     Filters the DB rows $rows by selecting the most prioritized row per
     path element and returns the new row list.
     \param $onlyPrioritized If false all rows are returned, if true filtering is performed.
     */
    static private function filterRows( $rows, $onlyPrioritized )
    {
        if ( !$onlyPrioritized )
        {
            return $rows;
        }
        $idMap = array();
        foreach ( $rows as $row )
        {
            if ( !isset( $idMap[$row['id']] ) )
            {
                $idMap[$row['id']] = array();
            }
            $idMap[$row['id']][] = $row;
        }

        $rows = array();
        foreach ( $idMap as $id => $langRows )
        {
            $rows[] = eZURLAliasML::choosePrioritizedRow( $langRows );
        }

        return $rows;
    }

    /*!
     \static
     \private
     Calculates the score of the languages of the row $row based upon the currently
     prioritized languages and returns it.
     \note The higher the value the more the language is prioritized.
     */
    static private function languageScore( $row )
    {
        $prioritizedLanguages = eZContentLanguage::prioritizedLanguages();
        $scores = array();
        $score = 1;
        krsort( $prioritizedLanguages );
        foreach ( $prioritizedLanguages as $prioritizedLanguage )
        {
            if ( self::rowHasLanguage( $row, $prioritizedLanguage ) )
            {
                $scores[] = $score;
            }
            ++$score;
        }
        if ( count( $scores ) > 0 )
        {
            return max( $scores );
        }
        else
        {
            return 0;
        }
    }

    /*!
     \static
     Decodes the action string $action into an internal path string and returns it.

     The following actions are supported:
     - eznode - argument is node ID, path is 'content/view/full/<nodeID>'
     - module - argument is module/view/args, path is the arguments
     - nop    - a no-op, path is '/'
     */
    static public function actionToUrl( $action )
    {
        if ( !preg_match( "#^([a-zA-Z0-9_]+):(.+)?$#", $action, $matches ) )
        {
            eZDebug::writeError( "Action is not of valid syntax '{$action}'" );
            return false;
        }

        $type = $matches[1];
        $args = '';
        if ( isset( $matches[2] ) )
            $args = $matches[2];
        switch ( $type )
        {
            case 'eznode':
                if ( !is_numeric( $args ) )
                {
                    eZDebug::writeError( "Arguments to eznode action must be an integer, got '{$args}'" );
                    return false;
                }
                $url = 'content/view/full/' . $args;
                break;

            case 'module':
                $url = $args;
                break;

            case 'nop':
                $siteINI = eZINI::instance();
                $url = $siteINI->variable( 'URLTranslator', 'LoadOnPartialAliasPath' );
                break;

            default:
                eZDebug::writeError( "Unknown action type '{$type}', cannot handle it" );
                return false;
        }
        return $url;
    }

    /*!
     \static
     Takes the url string $url and returns the action string for it.

     The following path are supported:
     - content/view/full/<nodeID> => eznode:<nodeID>

     If the url points to an existing module it will return module:<url>

     \return false if the action could not be figured out.
     */
    static public function urlToAction( $url )
    {
        if ( preg_match( "#^content/view/full/([0-9]+)$#", $url, $matches ) )
        {
            return "eznode:" . $matches[1];
        }
        if ( preg_match( "#^([a-zA-Z0-9]+)/#", $url, $matches ) )
        {
            $name = $matches[1];
            $module = eZModule::exists( $name );
            if ( $module !== null )
                return 'module:' . $url;
        }
        return false;
    }

    /*!
     \static
     Makes sure the URL \a $url does not contain leading and trailing slashes (/).
     \return the clean URL
    */
    static public function cleanURL( $url )
    {
        return trim( $url, '/ ' );
    }

    /**
     * The path of an absolute URL: "https://www.example.com:8443/news/item?x=1#top" gives "/news/item". The scheme,
     * the host, the port, the query and the fragment are not part of a URL alias. Anything that does not start with
     * a scheme and "://" is returned as it is, so a relative path such as "news/item" or "a:b/c" is unchanged.
     *
     * @param string $url
     * @return string
     */
    static public function stripURLOrigin( $url )
    {
        $url = (string)$url;
        if ( preg_match( '#^\s*[a-z][a-z0-9+.\-]*://[^/?\#]*([^?\#]*)#i', $url, $match ) )
        {
            return $match[1];
        }
        return $url;
    }

    /*!
     \static
     Transform a semi-valid url into one that can be stored in the url-alias system.
     Removes leading/trailing slashes and repeated slashes.

     \code
     echo eZURLAliasML::sanitizeURL( "" ); // Result ""
     echo eZURLAliasML::sanitizeURL( "users//the_dude" ); // Result "users/the_dude"
     echo eZURLAliasML::sanitizeURL( "archive/products/" ); // Result "archive/products"
     \endcode
     \return the sanitized URL
    */
    static public function sanitizeURL( $url )
    {
        $url = preg_replace( "#//+#", "/", trim( $url, '/' ) );
        return $url;
    }

    /*!
     \private
     \static
     Generates partial SELECT part of SQL based on table $table, counter $i and total length $len.
     */
    static private function generateSelect( $table, $i, $len )
    {
        if ( $i == $len - 1 )
        {
            $select = "{$table}.id AS {$table}_id, {$table}.link AS {$table}_link, {$table}.text AS {$table}_text, {$table}.text_md5 AS {$table}_text_md5, {$table}.action AS {$table}_action";
        }
        else
        {
            $select = "{$table}.id AS {$table}_id, {$table}.link AS {$table}_link, {$table}.text AS {$table}_text, {$table}.text_md5 AS {$table}_text_md5";
        }
        return $select;
    }

    /*!
     \private
     \static
     Generates full SELECT part of SQL based on table $table.
     */
    static private function generateFullSelect( $table )
    {
        $select = "{$table}.id AS {$table}_id, {$table}.parent AS {$table}_parent, {$table}.lang_mask AS {$table}_lang_mask, {$table}.text AS {$table}_text, {$table}.text_md5 AS {$table}_text_md5, {$table}.action AS {$table}_action, {$table}.link AS {$table}_link";
        return $select;
    }

    /*!
     \private
     \static
     Generates WHERE part of SQL based on table $table, previous table $prevTable, counter $i, language mask $langMask and text $element.
     */
    static private function generateCond( $table, $prevTable, $i, $langMask, $element )
    {
        $db = eZDB::instance();
        if ( $i == 0 )
        {
            $cond = "{$table}.parent = 0 AND ({$langMask}) AND {$table}.text_md5 = " . eZURLAliasML::md5( $db, $element );
        }
        else
        {
            $cond = "{$table}.parent = {$prevTable}.link AND ({$langMask}) AND {$table}.text_md5 = " . eZURLAliasML::md5( $db, $element );
        }
        return $cond;
    }

    /*!
     \private
     \static
     Generates WHERE part of SQL for a wildcard match based on table $table, previous table $prevTable, counter $i, language mask $langMask and wildcard text $glob.
     \note $glob does not contain the wildcard character * but only the beginning of the matching text.
     */
    static private function generateGlobCond( $table, $prevTable, $i, $langMask, $glob )
    {
        $db = eZDB::instance();
        if ( $i == 0 )
        {
            $cond = "{$table}.parent = 0 AND ({$langMask}) AND {$table}.text LIKE '" . $db->escapeString( $glob ) . "%'";
        }
        else
        {
            $cond = "{$table}.parent = {$prevTable}.link AND ({$langMask}) AND {$table}.text LIKE '" . $db->escapeString( $glob ) . "%'";
        }
        return $cond;
    }

    /*!
     \static
     Converts the path \a $urlElement into a new alias url which only conists of valid characters
     in the URL.
     For non-Unicode setups this means character in the range a-z, numbers and _, for Unicode
     setups it means all characters except space, &, ;, /, :, =, ?, [, ], (, ), -

     Invalid characters are converted to -.
     \return the converted element

     Example with a non-Unicode setup
     \example
     'My car' => 'My-car'
     'What is this?' => 'What-is-this'
     'This & that' => 'This-that'
     'myfile.tpl' => 'Myfile-tpl',
     'øæå' => 'oeaeaa'
     \endexample
    */
    static public function convertToAlias( $urlElement, $defaultValue = false )
    {
        $trans = eZCharTransform::instance();

        $ini = eZINI::instance();
        $group = $ini->variable( 'URLTranslator', 'TransformationGroup' );

        $text = $urlElement;
        $urlElement = $trans->transformByGroup( $urlElement, $group );
        // #16650: under TransformationGroup=urlalias a title in a script without a transliteration table lost all
        // its letters, measured: Arabic 'دليل المستخدم', Chinese '用户手册', Thai, Devanagari, Georgian gave '',
        // so the alias became node_<id>, noname1 or _1. When the configured group leaves no letter of a title
        // that has letters, that title alone is converted with [URLTranslator] ScriptFallbackTransformationGroup.
        // Titles that keep a letter (Latin, Cyrillic, Greek, Hebrew, mixed titles) give the same alias as before.
        // The IRI group lets control and format characters (NUL, U+202E, U+200B, U+FEFF) and < > " { } | \ ^ `
        // through, so they are removed first; the zero-width (non-)joiner U+200C/U+200D stays, Persian needs it.
        $fallbackGroup = $ini->hasVariable( 'URLTranslator', 'ScriptFallbackTransformationGroup' )
            ? trim( (string)$ini->variable( 'URLTranslator', 'ScriptFallbackTransformationGroup' ) ) : '';
        if ( $fallbackGroup !== '' && $fallbackGroup !== $group
             && preg_match( '/\p{L}/u', $urlElement ) !== 1 && preg_match( '/\p{L}/u', $text ) === 1 )
        {
            $text = preg_replace( array( '/(?![\x{200C}\x{200D}])[\p{Cc}\p{Cf}]/u', '/[<>"{}|\\\\^`]/' ), array( '', ' ' ), $text );
            $urlElement = $trans->transformByGroup( $text, $fallbackGroup );
        }
        if ( strlen( $urlElement ) == 0 )
        {
            if ( $defaultValue === false )
                $urlElement = '_1';
            else
            {
                $urlElement = $defaultValue;
                $urlElement = $trans->transformByGroup( $urlElement, $group );
            }
        }
        return $urlElement;
    }

    /*!
     \static
     Converts the path \a $urlElement into a new alias url which only conists of valid characters
     in the URL.
     This means character in the range a-z, numbers and _.

     Invalid characters are converted to -.
     \return the converted element

     \example
     'My car' => 'My-car'
     'What is this?' => 'What-is-this'
     'This & that' => 'This-that'
     'myfile.tpl' => 'Myfile-tpl',
     'øæå' => 'oeaeaa'
     \endexample

     \note Provided for creating url alias as they were before 3.10. Also used to make path_identification_string.
    */
    static public function convertToAliasCompat( $urlElement, $defaultValue = false )
    {
        $trans = eZCharTransform::instance();

        $urlElement = $trans->transformByGroup( $urlElement, "urlalias_compat" );
        if ( strlen( $urlElement ) == 0 )
        {
            if ( $defaultValue === false )
                $urlElement = '_1';
            else
            {
                $urlElement = $defaultValue;
                $urlElement = $trans->transformByGroup( $urlElement, "urlalias_compat" );
            }
        }
        return $urlElement;
    }

    /*!
     \static
     Converts the path \a $pathURL into a new alias path with limited characters.
     For more information on the conversion see convertToAlias().
     \note each element in the path (separated by / (slash) ) is converted separately.
     \return the converted path
    */
    static public function convertPathToAlias( $pathURL )
    {
        $result = array();

        $elements = explode( '/', $pathURL );

        foreach ( $elements as $element )
        {
            $element = eZURLAliasML::convertToAlias( $element );
            $result[] = $element;
        }

        return implode( '/', $result );
    }

    /*!
     \static
     Grabs nodeID from action string.
     \return nodeID on success, \c false otherwise.
     */
    static public function nodeIDFromAction( $action )
    {
        $nodeID = false;
        $pos = strpos( $action, 'eznode:' );
        if ( $pos === 0 ) // make sure $action starts from 'eznode:'
            $nodeID = substr( $action, strlen( 'eznode:' ) );

        return $nodeID;
    }

    /*!
     \static
     Wraps a database md5 call around the string $text and returns the new SQL for it.

     \param $escape If true it will lowercase the text and escape it.
     \note If the database is Oracle and the text is empty the MD5 is computed by PHP
           and returned.
     */
    static private function md5( $db, $text, $escape = true )
    {
        // Special case for Oracle since it cannot calculate MD5 for empty strings
        if ( strlen( $text ) == 0 && $db->databaseName() == 'oracle' )
            return "'" . $db->escapeString( md5( $text ) ) . "'";

        if ( $escape )
            $text = $db->escapeString( eZURLAliasML::strtolower( $text ) );
        return $db->md5( "'" . $text . "'" );
    }

    static function getNewID()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            return $db->nextAtomicID( 'ezurlalias_ml', 'ezurlalias_ml', 'id' );
        }
        if ( $db->supportsDefaultValuesInsertion() )
        {
            $db->query( 'INSERT INTO ezurlalias_ml_incr DEFAULT VALUES' );
        }
        else
        {
            // can not use VALUES(DEFAULT), because of http://bugs.mysql.com/bug.php?id=42270
            $db->query( 'INSERT INTO ezurlalias_ml_incr(id) VALUES(NULL)' );
        }

        return $db->lastSerialID( 'ezurlalias_ml_incr', 'id' );
    }
}

?>
