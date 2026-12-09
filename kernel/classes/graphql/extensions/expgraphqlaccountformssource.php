<?php
/**
 * What the account forms of the GraphQL API (expGraphQLAccountFormsExtension) read from the installation: the
 * passkey challenge of the sign-in form, the settings and rights the user pages of a design depend on, and the
 * account of the signed-in user. Every value is the one the PHP view of the same page uses, so a design that draws
 * those pages from the API (react_media) shows what the PHP design shows. A test replaces it with fixed answers.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLAccountFormsSource
{
    /**
     * The registration form (user/register) of this session as the view draws it on a first visit: the draft account
     * the view keeps in the session (RegisterUserID; made here as the view makes it when there is none yet), and its
     * attributes. Null when the view would not draw the form: no session cookie (the view first checks that the
     * browser keeps cookies), a registration already being sent (StartedRegistration), or no user class.
     *
     * @return array|null attributes (id, classAttributeId, identifier, name, dataType, classIdentifier), errorMessage
     */
    public function registerForm()
    {
        if ( !eZSession::userHasSessionCookie() )
            return null;
        $http = eZHTTPTool::instance();
        if ( $http->hasSessionVariable( 'StartedRegistration' ) )
            return null;
        $ini = eZINI::instance();
        $db = eZDB::instance();
        $object = null;
        if ( $http->hasSessionVariable( 'RegisterUserID' ) )
        {
            $object = eZContentObject::fetch( (int)$http->sessionVariable( 'RegisterUserID' ) );
            if ( !$object instanceof eZContentObject )
                $http->removeSessionVariable( 'RegisterUserID' );
        }
        $errorMessage = null;
        $placement = (int)$ini->variable( 'UserSettings', 'DefaultUserPlacement' );
        $placementNode = eZContentObjectTreeNode::fetch( $placement );
        if ( !$placementNode instanceof eZContentObjectTreeNode )
            $errorMessage = ezpI18n::tr( 'design/standard/user', 'The node (%1) specified in [UserSettings].DefaultUserPlacement setting in site.ini does not exist!', null, array( $placement ) );
        if ( !$object instanceof eZContentObject )
        {
            // the draft account of user/register (kernel/private/classes/views/user/register.php), in this session
            $class = eZContentClass::fetch( $ini->variable( 'UserSettings', 'UserClassID' ) );
            if ( !$class instanceof eZContentClass )
                return null;
            $sectionID = (int)$ini->variable( 'UserSettings', 'DefaultSectionID' );
            if ( $sectionID == 0 && $placementNode instanceof eZContentObjectTreeNode )
                $sectionID = (int)$placementNode->object()->attribute( 'section_id' );
            $db->begin();
            $object = $class->instantiate( $ini->variable( 'UserSettings', 'UserCreatorID' ), $sectionID );
            $http->setSessionVariable( 'RegisterUserID', $object->attribute( 'id' ) );
            eZNodeAssignment::create( array( 'contentobject_id' => $object->attribute( 'id' ), 'contentobject_version' => 1,
                                             'parent_node' => $placement, 'is_main' => 1 ) )->store();
            $db->commit();
        }
        $classIdentifier = (string)$object->attribute( 'class_identifier' );
        $attributes = array();
        foreach ( $object->fetchDataMap( 1 ) as $attribute )
        {
            $classAttribute = $attribute->contentClassAttribute();
            $attributes[] = array( 'id' => (int)$attribute->attribute( 'id' ), 'classAttributeId' => (int)$attribute->attribute( 'contentclassattribute_id' ),
                                   'identifier' => (string)$attribute->attribute( 'contentclass_attribute_identifier' ),
                                   'name' => $classAttribute instanceof eZContentClassAttribute ? (string)$classAttribute->attribute( 'name' ) : '',
                                   'dataType' => (string)$attribute->attribute( 'data_type_string' ), 'classIdentifier' => $classIdentifier );
        }
        return array( 'attributes' => $attributes, 'errorMessage' => $errorMessage );
    }

    /**
     * The optional e-mail categories of the registration form (design:mailpreferences/parts/signup.tpl), none ticked.
     *
     * @return array[] identifier, name, description, doubleOptIn
     */
    public function signupCategories()
    {
        if ( !class_exists( 'Exponential\Service\MailPreferencesPage' ) )
            return array();
        $out = array();
        foreach ( \Exponential\Service\MailPreferencesPage::signupCategories( eZHTTPTool::instance() ) as $c )
            $out[] = array( 'identifier' => (string)$c['identifier'], 'name' => (string)$c['name'], 'description' => (string)$c['description'],
                            'doubleOptIn' => (bool)$c['double_opt_in'] );
        return $out;
    }

    /**
     * @return bool site.ini [UserSettings] RequireConfirmEmail: the form asks for the e-mail address twice
     */
    public function requireConfirmEmail()
    {
        return eZINI::instance()->variable( 'UserSettings', 'RequireConfirmEmail' ) === 'true';
    }

    /**
     * The options of the browser's passkey dialog for the sign-in form, as user/login writes them into
     * data-exp-passkey-options: a new challenge, issued into the session of this request (which it starts), each time.
     *
     * @return string|null JSON; null when the sign-in form offers no passkeys ([PasskeySettings])
     */
    public function passkeyLoginOptions()
    {
        if ( !class_exists( 'expPasskeyService' ) )
            return null;
        $service = new expPasskeyService();
        if ( !$service->settings()->signInForm() || !$service->available() )
            return null;
        $options = $service->loginOptions();
        if ( !$options )
            return null;
        if ( class_exists( 'expPasskeyPrompts' ) && expPasskeyPrompts::browserQuiet() )
            $options['expAutofill'] = false;
        return json_encode( $options, JSON_UNESCAPED_SLASHES );
    }

    /**
     * @return bool the sign-in form offers "Remember me" (site.ini [Session] RememberMeTimeout set and not 0)
     */
    public function rememberMe()
    {
        $ini = eZINI::instance();
        return $ini->hasVariable( 'Session', 'RememberMeTimeout' ) && (bool)$ini->variable( 'Session', 'RememberMeTimeout' );
    }

    /**
     * fetch( 'user', 'can_open', hash( 'uri', ... ) ): the current user may open the address.
     *
     * @param string $uri
     * @return bool
     */
    public function canOpen( $uri )
    {
        return class_exists( 'expViewAccess' ) ? (bool)expViewAccess::canOpen( $uri ) : true;
    }

    /**
     * The template operator ezmodule( uri ): the module is in module.ini ModuleList and the current user may run the view.
     *
     * @param string $uri
     * @return bool
     */
    public function moduleAllowed( $uri )
    {
        $parsed = new eZURI( $uri );
        if ( !in_array( $parsed->element( 0 ), (array)eZINI::instance( 'module.ini' )->variable( 'ModuleSettings', 'ModuleList' ), true ) )
            return false;
        $check = eZModule::accessAllowed( $parsed );
        return isset( $check['result'] ) && (bool)$check['result'];
    }

    /**
     * Whether a string can be a module or function name of a policy (letters, digits, underscore, hyphen; at most 64).
     *
     * @param mixed $name
     * @return bool
     */
    public static function isPolicyName( $name )
    {
        return is_string( $name ) && preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $name ) === 1;
    }

    /**
     * fetch( 'user', 'has_access_to', hash( 'module', ..., 'function', ... ) ) for the user of the request.
     *
     * @param eZUser $user
     * @param string $module
     * @param string $function
     * @return bool
     */
    public function hasAccessTo( eZUser $user, $module, $function )
    {
        $access = $user->hasAccessTo( $module, $function );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /**
     * site.ini [UserSessionSettings] Tracking: the user's devices page (user/sessions) is there.
     *
     * @return bool
     */
    public function sessionsTracking()
    {
        $ini = eZINI::instance();
        return !$ini->hasVariable( 'UserSessionSettings', 'Tracking' ) || $ini->variable( 'UserSessionSettings', 'Tracking' ) !== 'disabled';
    }

    /**
     * The form token of this session, the value ezformtoken writes into every form of a signed-in user's page
     * (ezxform_token), or null when it writes none (ezformtoken off, no session, an anonymous user).
     *
     * @return string|null
     */
    public function formToken()
    {
        if ( !class_exists( 'ezxFormToken' ) || !ezxFormToken::isEnabled() || !eZSession::hasStarted() || !eZUser::isCurrentUserRegistered() )
            return null;
        return (string)ezxFormToken::getToken();
    }

    /**
     * @return string the name of the form token's field (ezxform_token)
     */
    public function formTokenField()
    {
        return class_exists( 'ezxFormToken' ) ? (string)ezxFormToken::FORM_FIELD : 'ezxform_token';
    }

    /**
     * The account facts of user/edit.
     *
     * @param eZUser $user
     * @return array id, login, email, name
     */
    public function account( eZUser $user )
    {
        $object = $user->contentObject();
        return array( 'id' => (int)$user->id(), 'login' => (string)$user->attribute( 'login' ), 'email' => (string)$user->attribute( 'email' ),
                      'name' => $object instanceof eZContentObject ? (string)$object->attribute( 'name' ) : '' );
    }

    /**
     * apikey/parts/account_link.tpl: whether the user may make API keys, and how many they have.
     *
     * @return array canCreate, total, active
     */
    public function apiKeys()
    {
        $can = false;
        $counts = null;
        try
        {
            $can = (bool)eZFunctionHandler::execute( 'apikey', 'can_create', array() );
            $counts = eZFunctionHandler::execute( 'apikey', 'counts', array() );
        }
        catch ( Exception $e )
        {
            // no apikey module: no link
        }
        return array( 'canCreate' => $can, 'total' => is_array( $counts ) && isset( $counts['total'] ) ? (int)$counts['total'] : 0,
                      'active' => is_array( $counts ) && isset( $counts['active'] ) ? (int)$counts['active'] : 0 );
    }

    /**
     * The two-step sign-in field of the user's account (data type sevenxauthentication2fa), as user2fa/parts/
     * account_link.tpl reads it.
     *
     * @param eZUser $user
     * @return array|null active, method; null when the account has no such field
     */
    public function twoFactor( eZUser $user )
    {
        $object = $user->contentObject();
        if ( !$object instanceof eZContentObject )
            return null;
        foreach ( $object->dataMap() as $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) !== 'sevenxauthentication2fa' )
                continue;
            $content = $attribute->content();
            if ( !$content )
                return null;
            $read = function ( $name ) use ( $content ) {
                if ( is_array( $content ) )
                    return isset( $content[$name] ) ? $content[$name] : null;
                return is_object( $content ) && method_exists( $content, 'attribute' ) ? $content->attribute( $name ) : null;
            };
            return array( 'active' => (bool)$read( 'is_active' ), 'method' => (string)$read( 'method' ) );
        }
        return null;
    }

    /**
     * eZRedirectManager::formReturnURI(): the page the profile form carries in RedirectIfDiscarded.
     *
     * @return string|null
     */
    public function redirectIfDiscarded()
    {
        $uri = class_exists( 'eZRedirectManager' ) ? (string)eZRedirectManager::formReturnURI( null ) : '';
        return $uri !== '' ? $uri : null;
    }

    /**
     * The user may edit their own account object (the header's "Edit profile").
     *
     * @param eZUser $user
     * @return bool
     */
    public function canEditOwnAccount( eZUser $user )
    {
        $object = $user->contentObject();
        return $object instanceof eZContentObject && (bool)$object->canEdit();
    }

    /**
     * menu.ini [HeaderUserMenu] ShowBasket is not disabled and the user may open shop/basket (the header's "Cart").
     *
     * @return bool
     */
    public function headerBasket()
    {
        $menu = eZINI::instance( 'menu.ini' );
        if ( $menu->hasVariable( 'HeaderUserMenu', 'ShowBasket' ) && $menu->variable( 'HeaderUserMenu', 'ShowBasket' ) === 'disabled' )
            return false;
        return $this->canOpen( 'shop/basket' );
    }

    /**
     * The first siteaccess of menu.ini [HeaderUserMenu] AdminSiteAccessList the user may sign in to (the header's
     * "Administration"), or null.
     *
     * @param eZUser $user
     * @return string|null
     */
    public function adminSiteAccess( eZUser $user )
    {
        $menu = eZINI::instance( 'menu.ini' );
        if ( !$menu->hasVariable( 'HeaderUserMenu', 'AdminSiteAccessList' ) || !$user->isRegistered() )
            return null;
        $available = (array)eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' );
        foreach ( (array)$menu->variable( 'HeaderUserMenu', 'AdminSiteAccessList' ) as $siteaccess )
        {
            if ( is_string( $siteaccess ) && $siteaccess !== '' && in_array( $siteaccess, $available, true )
                 && $user->canLoginToSiteAccess( array( 'name' => $siteaccess ) ) )
                return $siteaccess;
        }
        return null;
    }

    /**
     * The number of items in the user's basket (the sum of their counts), as user/edit.tpl shows it.
     *
     * @return int
     */
    public function basketCount()
    {
        $basket = eZFunctionHandler::execute( 'shop', 'basket', array() );
        $count = 0;
        if ( $basket instanceof eZBasket )
            foreach ( $basket->items() as $item )
                $count += (int)$item['item_count'];
        return $count;
    }

    // ------------------------------------------------------------------ the checkout pages (accountForms.shop)

    /**
     * shop/userregister before anything is posted: the values the form starts with and the country select's groups.
     *
     * @param eZUser $user
     * @return array ShopAccountForm
     */
    public function shopAccountForm( eZUser $user )
    {
        $values = expShopWebSteps::accountFormValues( $user );
        // a single select: "All countries" repeats the ranked ones (fetch( 'content', 'country_groups', hash( 'repeat', true() ) ))
        return self::accountFormAnswer( $values, class_exists( 'expCountryGroups' ) ? expCountryGroups::fetch( true ) : array() );
    }

    /**
     * shop/confirmorder as the visitor opens it: the temporary order of the session, the basket's prices, the confirm
     * order operation (expShopWebSteps, the view's own steps).
     *
     * @return array ShopStep
     */
    public function shopConfirmOrder()
    {
        self::modules();
        $http = eZHTTPTool::instance();
        $step = expShopWebSteps::confirmOrderOrder( $http );
        if ( $step['kind'] === 'order' )
            $step = expShopWebSteps::confirmOrderPrepare( $step['order'] );
        return $this->stepAnswer( $step );
    }

    /**
     * shop/checkout as the visitor opens it after Confirm (expShopWebSteps::checkout()).
     *
     * @return array ShopStep
     */
    public function shopCheckout()
    {
        self::modules();
        return $this->stepAnswer( expShopWebSteps::checkout( eZHTTPTool::instance() ) );
    }

    /**
     * shop/orderview/<orderId> for the user of the request and this session.
     *
     * @param int $orderId
     * @param eZUser $user
     * @return array ShopStep
     */
    public function shopOrderView( $orderId, eZUser $user )
    {
        return $this->stepAnswer( expShopWebSteps::orderView( (int)$orderId, $user, eZHTTPTool::instance() ) );
    }

    /**
     * The module paths the shop's operations are looked up in, when the entry point has not set them.
     */
    protected static function modules()
    {
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
    }

    /**
     * A step of expShopWebSteps as answered: an order drawn from its parts, a template drawn to HTML in the design of
     * the request's siteaccess, a redirect completed as the kernel completes a module's redirect.
     *
     * @param array $step
     * @return array ShopStep
     */
    public function stepAnswer( array $step )
    {
        $answer = array( 'kind' => $step['kind'], 'redirect' => null, 'html' => null, 'order' => null,
                         'path' => self::pathTexts( isset( $step['path'] ) ? $step['path'] : array() ) );
        switch ( $step['kind'] )
        {
            case 'redirect':
                $answer['redirect'] = $this->redirectAddress( (string)$step['redirect'] );
                break;
            case 'order':
                $answer['order'] = $step['order'] instanceof eZOrder ? $this->orderAnswer( $step['order'] ) : null;
                if ( $answer['order'] === null )
                    $answer['kind'] = 'empty';
                break;
            case 'template':
                $tpl = eZTemplate::factory();
                foreach ( $step['variables'] as $name => $value )
                    $tpl->setVariable( $name, $value );
                $answer['kind'] = 'content';
                $answer['html'] = (string)$tpl->fetch( $step['template'] );
                break;
            case 'content':
                $answer['html'] = is_string( $step['content'] ) ? $step['content'] : '';
                break;
            case 'error':
                $answer['html'] = $step['error'] == eZError::KERNEL_NOT_AVAILABLE ? 'notFound' : 'denied';
                break;
        }
        return $answer;
    }

    /**
     * The address the view's redirect goes to, as the PHP view's Location names it: eZModule::redirectTarget()
     * (redirectTo()), ezpKernelWeb::moduleRedirectAddress() and eZHTTPTool::redirect()'s encoding. Null for an
     * address the redirect rules refuse (the view answers 403 then).
     *
     * @param string $uri
     * @return string|null
     */
    public function redirectAddress( $uri )
    {
        // as $module->redirectTo() sets it (trailing slashes off, the redirect rules), then as the kernel completes it
        list( $uri, $reason ) = eZModule::redirectTarget( $uri );
        if ( $reason !== false )
            return null;
        $address = class_exists( 'ezpKernelWeb' ) && method_exists( 'ezpKernelWeb', 'moduleRedirectAddress' ) ? ezpKernelWeb::moduleRedirectAddress( $uri ) : $uri;
        // eZHTTPTool::redirect() encodes the address it sends
        return eZURI::encodeURL( $address );
    }

    /**
     * An order as shop/confirmorder.tpl and shop/orderview.tpl show it: every amount formatted as the templates do
     * (the l10n currency of the order's currency, fetch( 'shop', 'currency' )), the history's dates as shortdatetime.
     *
     * @param eZOrder $order
     * @return array ShopOrder
     */
    public function orderAnswer( eZOrder $order )
    {
        $code = '';
        $collection = $order->attribute( 'productcollection' );
        if ( $collection instanceof eZProductCollection )
            $code = (string)$collection->attribute( 'currency_code' );
        $money = $this->moneyFormatter( $code );
        $items = array();
        foreach ( (array)$order->attribute( 'product_items' ) as $item )
        {
            $object = $item['item_object'] instanceof eZProductCollectionItem ? $item['item_object']->attribute( 'contentobject' ) : null;
            $node = $object instanceof eZContentObject ? $object->attribute( 'main_node' ) : null;
            $options = array();
            foreach ( $item['item_object'] instanceof eZProductCollectionItem ? (array)$item['item_object']->attribute( 'option_list' ) : array() as $option )
                $options[] = array( 'name' => (string)$option->attribute( 'name' ), 'value' => (string)$option->attribute( 'value' ), 'price' => $money( $option->attribute( 'price' ) ) );
            $items[] = array( 'id' => (int)$item['id'], 'name' => (string)$item['object_name'],
                              'urlAlias' => $node instanceof eZContentObjectTreeNode ? (string)$node->attribute( 'url_alias' ) : null,
                              'count' => (string)$item['item_count'], 'vat' => (string)$item['vat_value'], 'discount' => (string)$item['discount_percent'],
                              'priceIncVat' => $money( $item['price_inc_vat'] ), 'totalPriceExVat' => $money( $item['total_price_ex_vat'] ),
                              'totalPriceIncVat' => $money( $item['total_price_inc_vat'] ), 'options' => $options );
        }
        $extra = array();
        foreach ( (array)$order->attribute( 'order_items' ) as $orderItem )
            $extra[] = array( 'description' => (string)$orderItem->attribute( 'description' ), 'priceExVat' => $money( $orderItem->attribute( 'price_ex_vat' ) ),
                              'priceIncVat' => $money( $orderItem->attribute( 'price_inc_vat' ) ) );
        $history = array();
        $locale = eZLocale::instance();
        foreach ( (array)eZOrderStatusHistory::fetchListByOrder( (int)$order->attribute( 'order_nr' ) ) as $entry )
            $history[] = array( 'modified' => (string)$locale->formatShortDateTime( $entry->attribute( 'modified' ) ), 'statusName' => (string)$entry->attribute( 'status_name' ) );
        return array( 'id' => (int)$order->attribute( 'id' ), 'orderNr' => (int)$order->attribute( 'order_nr' ), 'statusName' => (string)$order->attribute( 'status_name' ),
                      'account' => self::orderAccountAnswer( $order->attribute( 'account_identifier' ) === 'ez' ? $order->attribute( 'account_information' ) : null ),
                      'productItems' => $items, 'orderItems' => $extra,
                      'productTotalExVat' => $money( $order->attribute( 'product_total_ex_vat' ) ), 'productTotalIncVat' => $money( $order->attribute( 'product_total_inc_vat' ) ),
                      'totalExVat' => $money( $order->attribute( 'total_ex_vat' ) ), 'totalIncVat' => $money( $order->attribute( 'total_inc_vat' ) ),
                      'history' => $history );
    }

    /**
     * `|l10n( 'currency', $locale, $symbol )` with the locale and symbol of fetch( 'shop', 'currency', hash( 'code', $code ) ).
     *
     * @param string $code
     * @return callable amount => string
     */
    public function moneyFormatter( $code )
    {
        $localeString = false;
        $symbol = false;
        $currency = $code !== '' && class_exists( 'eZCurrencyData' ) ? eZCurrencyData::fetch( $code ) : null;
        if ( $currency )
        {
            $localeString = $currency->attribute( 'locale' );
            $symbol = $currency->attribute( 'symbol' );
        }
        $locale = $localeString ? eZLocale::instance( $localeString ) : eZLocale::instance();
        $method = $locale->getFormattingFunction( 'currency' );
        if ( $symbol === false )
            $symbol = $locale->attribute( 'currency_symbol' );
        return function ( $amount ) use ( $locale, $method, $symbol ) {
            return (string)$locale->$method( $amount, $symbol );
        };
    }

    /**
     * The values of shop/userregister as answered (pure).
     *
     * @param array $values expShopWebSteps::accountFormValues()
     * @param array $groups expCountryGroups::fetch()
     * @return array ShopAccountForm
     */
    public static function accountFormAnswer( array $values, array $groups )
    {
        $answer = array();
        foreach ( array( 'firstName' => 'first_name', 'lastName' => 'last_name', 'email' => 'email', 'street1' => 'street1', 'street2' => 'street2',
                         'zip' => 'zip', 'city' => 'place', 'state' => 'state', 'phone' => 'phone', 'country' => 'country', 'comment' => 'comment' ) as $key => $name )
            $answer[$key] = isset( $values[$name] ) ? (string)$values[$name] : '';
        $answer['countryGroups'] = array();
        foreach ( $groups as $group )
        {
            $countries = array();
            foreach ( isset( $group['countries'] ) ? (array)$group['countries'] : array() as $country )
                $countries[] = array( 'alpha2' => (string)$country['Alpha2'], 'name' => (string)$country['Name'], 'repeated' => isset( $country['Repeated'] ) );
            $answer['countryGroups'][] = array( 'label' => (string)$group['label'], 'countries' => $countries );
        }
        return $answer;
    }

    /**
     * The customer of an order as shop/accounthandlers/html/ez.tpl reads it (pure): city falls back to place.
     *
     * @param array|null $account eZOrder::accountInformation()
     * @return array|null ShopOrderAccount
     */
    public static function orderAccountAnswer( $account )
    {
        if ( !is_array( $account ) )
            return null;
        $read = function ( $key ) use ( $account ) { return isset( $account[$key] ) ? (string)$account[$key] : ''; };
        return array( 'firstName' => $read( 'first_name' ), 'lastName' => $read( 'last_name' ), 'email' => $read( 'email' ), 'phone' => $read( 'phone' ),
                      'street1' => $read( 'street1' ), 'street2' => $read( 'street2' ), 'zip' => $read( 'zip' ),
                      'city' => $read( 'city' ) !== '' ? $read( 'city' ) : $read( 'place' ), 'state' => $read( 'state' ), 'country' => $read( 'country' ),
                      'comment' => $read( 'comment' ) );
    }

    /**
     * The texts of a module result's path (pure).
     *
     * @param array $path
     * @return string[]
     */
    public static function pathTexts( array $path )
    {
        $texts = array();
        foreach ( $path as $element )
            if ( is_array( $element ) && isset( $element['text'] ) )
                $texts[] = (string)$element['text'];
        return $texts;
    }
}

?>
