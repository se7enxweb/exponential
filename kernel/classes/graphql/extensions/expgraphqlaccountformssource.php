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
}

?>
