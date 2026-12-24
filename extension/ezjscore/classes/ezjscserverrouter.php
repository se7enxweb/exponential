<?php
//
// Definition of ezjscServerRouter class
//
// Created on: <1-Jul-2008 12:42:08 ar>
//
// ## BEGIN COPYRIGHT, LICENSE AND WARRANTY NOTICE ##
// SOFTWARE NAME: eZ JSCore extension for eZ Publish
// SOFTWARE RELEASE: 1.x
// COPYRIGHT NOTICE: Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
// COPYRIGHT NOTICE: Copyright (C) 1999-2014 eZ Systems AS
// SOFTWARE LICENSE: GNU General Public License v2.0
// NOTICE: >
//   This program is free software; you can redistribute it and/or
//   modify it under the terms of version 2.0  of the GNU General
//   Public License as published by the Free Software Foundation.
//
//   This program is distributed in the hope that it will be useful,
//   but WITHOUT ANY WARRANTY; without even the implied warranty of
//   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
//   GNU General Public License for more details.
//
//   You should have received a copy of version 2.0 of the GNU General
//   Public License along with this program; if not, write to the Free
//   Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
//   MA 02110-1301, USA.
//
//
// ## END COPYRIGHT, LICENSE AND WARRANTY NOTICE ##
//
// Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit aa307a7ff3), Copyright (C) Mugo Web, GPL v2
//

/*
  Perfoms calls to custom functions or templates depending on arguments and ini settings
*/


class ezjscServerRouter
{
    /**
     * Joins several calls in one ezjscore/call request, and their answers in its response. The jQuery
     * plugin ($.ez) and ezjscore/call both read it from here, so the two cannot drift apart again.
     */
    const CALL_SEPARATOR = '@SEPARATOR$';

    /**
     * The separator the jQuery plugin sent up to ezjscore 1.8.7. Still accepted in a request, so a page
     * or a packed script cached before the update keeps working.
     */
    const LEGACY_CALL_SEPARATOR = '@SEPERATOR$';

    /**
     * ezjscore/call/<calls>/stream/<interval>: the shortest interval between two rounds of the calls, in
     * milliseconds (a smaller or missing interval is raised to it), and how long one stream runs at most, in seconds.
     */
    const STREAM_MIN_INTERVAL = 1000;
    const STREAM_MAX_DURATION = 29;

    /**
     * Public static methods a server function class has for the router itself, never called as a server function.
     */
    const NOT_CALLABLE = array( 'getcachetime' );

    protected $className = null;
    protected $functionName = null;
    protected $functionArguments = array();
    protected $isTemplateFunction = false;

    protected function __construct( $className, $functionName = 'call', array $functionArguments = array(), $isTemplateFunction = false )
    {
        $this->className = $className;
        $this->functionName = $functionName;
        $this->functionArguments = $functionArguments;
        $this->isTemplateFunction = $isTemplateFunction;
    }

    /**
     * Gets instance of ezjscServerRouter, IF arguments validates and user has access
     *
     * @param array $arguments
     * @param bool $requireIniGroupe Make sure this is true if $arguments comes from user input
     * @param bool $checkFunctionExistence
     * @param string|null $refusal set to why null was returned: 'invalid' (arguments, ini group or
     *                    function), 'access' (the Functions[] policy check failed) or 'policy-required'
     *                    (the same, for a group with RequirePolicy=enabled, which ezjscore/call answers
     *                    with 403); null when an instance is returned
     * @return ezjscServerRouter|null
     */
    public static function getInstance( $arguments, $requireIniGroupe = true, $checkFunctionExistence = false, &$refusal = null )
    {
        $refusal = 'invalid';
        if ( !is_array( $arguments ) || !isset( $arguments[1] ) )
        {
            // return null if arguments are invalid
            return null;
        }

        $className = $callClassName = array_shift( $arguments );
        $functionName = array_shift( $arguments );
        $isTemplateFunction = false;
        $permissionFunctions = false;
        $permissionPrFunction = false;
        $requirePolicy = false;
        $ezjscoreIni = eZINI::instance( 'ezjscore.ini' );

        if ( $ezjscoreIni->hasGroup( 'ezjscServer_' . $callClassName ) )
        {
           // load file if defined, else use autoload
           if ( $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'File' ) )
                include_once( $ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'File' ) );

           if ( $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'TemplateFunction' ) )
                $isTemplateFunction = $ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'TemplateFunction' ) === 'true';

           // check permissions
           if ( $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'Functions' ) )
                $permissionFunctions = $ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'Functions' );

           // RequirePolicy: not set, Functions[] is checked as always; disabled, Functions[] is
           // not checked (the upgrade default of ezjscnode); enabled, it is checked and a refusal
           // is reported as 'policy-required'
           if ( $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'RequirePolicy' ) )
           {
                $requirePolicy = $ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'RequirePolicy' );
                if ( $requirePolicy === 'disabled' )
                    $permissionFunctions = false;
                $requirePolicy = $requirePolicy === 'enabled';
           }

           // PublicFunctions[]: functions of the group that Functions[] does not apply to (public data such as
           // the translations of a script, which the packer also generates for visitors without the policy)
           if ( $permissionFunctions !== false
             && $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'PublicFunctions' )
             && in_array( $functionName, (array)$ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'PublicFunctions' ), true ) )
                $permissionFunctions = false;

           // check permissions
           if ( $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'PermissionPrFunction' ) )
                $permissionPrFunction = $ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'PermissionPrFunction' ) === 'enabled';

           // get class name if defined, else use first argument as class name
           if ( $ezjscoreIni->hasVariable( 'ezjscServer_' . $callClassName, 'Class' ) )
                $className = $ezjscoreIni->variable( 'ezjscServer_' . $callClassName, 'Class' );
        }
        else if ( $requireIniGroupe )
        {
            // return null if ini is not defined as a safety measure
            // to avoid letting user call all eZ Publish classes
            return null;
        }

        if ( $checkFunctionExistence && !self::staticHasFunction( $className, $functionName, $isTemplateFunction  ) )
        {
            return null;
        }

        if ( $permissionFunctions !== false )
        {
            if ( !static::hasAccess( $permissionFunctions, ( $permissionPrFunction ? $functionName : null ) ) )
            {
                $refusal = $requirePolicy ? 'policy-required' : 'access';
                return null;
            }
        }

        $refusal = null;
        return new ezjscServerRouter( $className, $functionName, $arguments, $isTemplateFunction );
    }

    /**
     * Splits the ezjscServer_function_arguments of an ezjscore/call request into its calls. Both
     * separators are accepted: CALL_SEPARATOR, and LEGACY_CALL_SEPARATOR for clients built before
     * the two sides were made to agree.
     *
     * @param string $arguments
     * @return string[] one "class::function::arg..." string per call, empty for an empty request
     */
    public static function splitCallList( $arguments )
    {
        $arguments = (string)$arguments;
        if ( $arguments === '' )
            return array();

        return explode( self::CALL_SEPARATOR, str_replace( self::LEGACY_CALL_SEPARATOR, self::CALL_SEPARATOR, $arguments ) );
    }

    /**
     * The HTTP status ezjscore/call answers with for the refusals getInstance() reported, one per
     * call (null for a call that was accepted): 403 when there was at least one call and every one
     * was refused by a server function with RequirePolicy=enabled, else 200.
     *
     * @param array $refusals
     * @return int
     */
    public static function refusedStatus( array $refusals )
    {
        if ( !$refusals )
            return 200;
        foreach ( $refusals as $refusal )
        {
            if ( $refusal !== 'policy-required' )
                return 200;
        }
        return 403;
    }

    /**
     * Gets the name of the current class+function
     *
     * @return string
     */
    public function getName()
    {
        return $this->className . '::' . $this->functionName;
    }

    /**
     * Gets the cache time ( modified time ) for use when chaching the response.
     *
     * @param array $environmentArguments Optionall hash of environment variables
     * @return int
     */
    public function getCacheTime( $environmentArguments = array()  )
    {
        if ( $this->isTemplateFunction )
        {
            return 0;
        }
        else if ( method_exists( $this->className, 'getCacheTime' ) )
        {
            return call_user_func( array( $this->className, 'getCacheTime' ), $this->functionName );
        }
        else
        {
            return 0;
        }
    }

    /**
     * Checks if current user has access based on $requiredFunctions
     *
     * @param array $requiredFunctions
     * @param null|string $functionName
     * @return bool
     */
    public static function hasAccess( $requiredFunctions, $functionName = null )
    {
        // Build limitation array
        $functionName = $functionName !== null ? '_' . $functionName : '';
        $ezjscoreIni = eZINI::instance( 'ezjscore.ini' );
        $ezjscoreFunctionList = $ezjscoreIni->variable( 'ezjscServer', 'FunctionList' );
        $limitationList = array();
        foreach( $requiredFunctions as $requiredFunction )
        {
            $permissionName = $requiredFunction . $functionName;
            if ( !in_array( $permissionName, $ezjscoreFunctionList ) )
            {
                eZDebug::writeWarning( "'$permissionName' is not defined in ezjscore.ini[ezjscServer]FunctionList", __METHOD__ );
                return false;
            }
            $limitationList[] = $permissionName;
        }
        return ezjscAccessTemplateFunctions::hasAccessToLimitation( 'ezjscore', 'call', array( 'FunctionList' => $limitationList ) );
    }

    /**
     * Checks if function actually exits on the requested ezjscServerFunctions
     *
     * @return bool
     */
    public function hasFunction()
    {
        return self::staticHasFunction( $this->className, $this->functionName, $this->isTemplateFunction  );
    }

    /**
     * Checks if function actually exits on the requested ezjscServerFunctions
     *
     * A server function is a public static method declared by the configured class itself (or by a trait it uses).
     * A public static method it inherits, such as a helper of a base class, is not one, and neither is
     * getCacheTime(), which the router and the packer ask for themselves. The services of expservices
     * (expServiceBase) are the methods their class declares in its $services list, which
     * expServiceBase::invoke() enforces.
     *
     * @param string $className
     * @param string $functionName
     * @param bool $isTemplateFunction
     * @return bool
     */
    public static function staticHasFunction( $className, $functionName, $isTemplateFunction = false )
    {
        if ( $isTemplateFunction )
        {
            return true;//@todo: find a way to look for templates
        }
        if ( !is_string( $className ) || !is_string( $functionName ) || $functionName === '' || !class_exists( $className ) )
        {
            return false;
        }
        if ( in_array( strtolower( $functionName ), self::NOT_CALLABLE, true ) )
        {
            return false;
        }
        if ( class_exists( 'expServiceBase' ) && is_subclass_of( $className, 'expServiceBase' ) )
        {
            return isset( $className::$services ) && is_array( $className::$services )
                && isset( $className::$services[$functionName] ) && is_callable( array( $className, $functionName ) );
        }
        try
        {
            $class = new ReflectionClass( $className );
            if ( !$class->hasMethod( $functionName ) )
            {
                return false;
            }
            $method = $class->getMethod( $functionName );
        }
        catch ( ReflectionException $e )
        {
            return false;
        }
        return $method->isPublic() && $method->isStatic() && !$method->isAbstract()
            && $method->getDeclaringClass()->getName() === $class->getName();
    }

    /**
     * The interval between two rounds of a stream (ezjscore/call/<calls>/stream/<interval>), in milliseconds: the
     * requested one when it is a number from STREAM_MIN_INTERVAL to the whole STREAM_MAX_DURATION, else
     * STREAM_MIN_INTERVAL (a smaller one or none) or STREAM_MAX_DURATION (a larger one).
     *
     * @param mixed $requested
     * @return int
     */
    public static function streamInterval( $requested )
    {
        if ( !is_numeric( $requested ) || (float)$requested < self::STREAM_MIN_INTERVAL )
        {
            return self::STREAM_MIN_INTERVAL;
        }
        return (int)min( (float)$requested, self::STREAM_MAX_DURATION * 1000 );
    }

    /**
     * How many rounds a stream with this interval runs at most: as many as fit into STREAM_MAX_DURATION.
     *
     * @param int $interval milliseconds, as streamInterval() returns it
     * @return int
     */
    public static function streamRounds( $interval )
    {
        $interval = max( self::STREAM_MIN_INTERVAL, (int)$interval );
        return max( 1, (int)floor( self::STREAM_MAX_DURATION * 1000 / $interval ) );
    }

    /**
     * Whether the current user may open a stream: a registered (signed-in) user only. A stream repeats every call
     * of the request for up to STREAM_MAX_DURATION seconds on one connection.
     *
     * @param eZUser|null $user null for the current user
     * @return bool
     */
    public static function canStream( $user = null )
    {
        $user = $user ?: eZUser::currentUser();
        return $user instanceof eZUser && $user->isRegistered();
    }

    /**
     * Call the defined function on requested ezjscServerFunctions class
     *
     * @param array $environmentArguments
     * @return mixed
     */
    public function call( &$environmentArguments = array(), $isPackeStage = false  )
    {
        if ( $this->isTemplateFunction )
        {
            $tpl = eZTemplate::factory();
            $tpl->setVariable( 'arguments', $this->functionArguments );
            $tpl->setVariable( 'environment', $environmentArguments );
            return $tpl->fetch( 'design:' . $this->className . '/' . $this->functionName . '.tpl' );
        }
        else
        {
            // expservices domain classes answer in the { ok, data, meta | error } envelope, errors included
            if ( class_exists( 'expServiceBase' ) && is_subclass_of( $this->className, 'expServiceBase' ) )
                return expServiceBase::invoke( $this->className, $this->functionName, $this->functionArguments );
            return call_user_func_array( array( $this->className, $this->functionName ), array( $this->functionArguments, &$environmentArguments, $isPackeStage ) );
        }
    }

}

?>
