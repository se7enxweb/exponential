<?php
/**
 * The code of kernel/content/upload.php, moved into a class (#207 stage 1). The file kernel/content/upload.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/upload.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Content
{

class Upload extends \Exponential\Runnable\ModuleView
{
    /**
     * The address a cancelled upload goes back to: the cancel URI, else the result URI, else the result module's
     * address, else the front page. Only computes the address; the caller redirects once.
     *
     * @param \eZContentUpload $upload
     * @param \eZModule $module
     * @return string|false
     */
    public static function cancelURI( \eZContentUpload $upload, \eZModule $module )
    {
        if ( $upload->attribute( 'cancel_uri' ) )
        {
            return $upload->attribute( 'cancel_uri' );
        }
        if ( $upload->attribute( 'result_uri' ) )
        {
            return $upload->attribute( 'result_uri' );
        }
        if ( $upload->attribute( 'result_module' ) )
        {
            $info = $upload->attribute( 'result_module' );
            $moduleName = isset( $info[0] ) ? $info[0] : false;
            $viewName = isset( $info[1] ) ? $info[1] : false;
            $parameters = isset( $info[2] ) ? $info[2] : false;
            $unorderedParameters = isset( $info[3] ) ? $info[3] : false;
            $userParameters = isset( $info[4] ) ? $info[4] : false;
            $anchor = isset( $info[5] ) ? $info[5] : false;
            return $module->redirectionURI( $moduleName, $viewName, $parameters,
                                            $unorderedParameters, $userParameters, $anchor );
        }
        return '/';
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $tpl = \eZTemplate::factory();
        $http = \eZHTTPTool::instance();
        $module = $Params['Module'];

        $upload = new \eZContentUpload();

        $errors = array();

        if ( $module->isCurrentAction( 'CancelUpload' ) )
        {
            $url = self::cancelURI( $upload, $module );
            $http = \eZHTTPTool::instance();
            $http->removeSessionVariable( 'ContentUploadParameters' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $url ) );
        }

        if ( $module->isCurrentAction( 'UploadFile' ) )
        {
            $location = false;
            $objectName = false;
            if ( $module->hasActionParameter( 'UploadLocation' ) )
                $location = $module->actionParameter( 'UploadLocation' );

            if ( $module->hasActionParameter( 'ObjectName' ) )
                $objectName = $module->actionParameter( 'ObjectName' );

            if ( $upload->handleUpload( $result, 'UploadFile', $location, false, $objectName ) )
            {
                $object = $result['contentobject'];
                $mainNode = $result['contentobject_main_node'];
                if ( $result['redirect_url'] )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $result['redirect_url'] ) );
                }
                if ( $result['result'] )
                {
                    $resultData = $result['result'];
                    $resultContent = false;
                    if ( is_array( $resultData ) )
                    {
                        if ( isset( $resultData['content'] ) )
                            $resultContent = $resultData['content'];
                        if ( isset( $resultData['path'] ) )
                            $Result['path'] = $resultData['path'];
                    }
                    else
                    {
                        $resultContent = $resultData;
                    }
                    $Result['content'] = $resultContent;
                }

                // Redirect to request URI if it is set, if not view the new object in main node
                if ( $upload->attribute( 'result_uri' ) )
                {
                    $uri = $upload->attribute( 'result_uri' );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $uri ) );
                }
                else if ( $upload->attribute( 'result_module' ) )
                {
                    $data = $upload->attribute( 'result_module' );
                    $moduleName = $data[0];
                    $view = $data[1];
                    $parameters = isset( $data[2] ) ? $data[2] : array();
                    $userParameters = isset( $data[3] ) ? $data[3] : array();
                    $resultModule = \eZModule::findModule( $moduleName, $module );
                    $resultModule->setCurrentAction( $upload->attribute( 'result_action_name' ), $view );
                    $actionParameters = false;
                    if ( $upload->hasAttribute( 'result_action_parameters' ) )
                    {
                        $actionParameters = $upload->attribute( 'result_action_parameters' );
                    }

                    if ( $actionParameters )
                    {
                        foreach ( $actionParameters as $actionParameterName => $actionParameter )
                        {
                            $resultModule->setActionParameter( $actionParameterName, $actionParameter, $view );
                        }
                    }
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $resultModule->run( $view, $parameters, false, $userParameters ) );
                }
                else
                {
                    $mainNode = $object->mainNode();
                    $upload->cleanupAll();
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( '/' . $mainNode->attribute( 'url' ) ) );
                }
            }
            else
            {
                $errors = $result['errors'];
            }
        }


        $res = \eZTemplateDesignResource::instance();
        $keyArray = array();
        $attributeKeys = $upload->attribute( 'keys' );

        if ( is_array( $attributeKeys ) )
        {
            foreach ( $attributeKeys as $attributeKey => $attributeValue )
            {
                $keyArray[] = array( $attributeKey, $attributeValue );
            }
        }
        $res->setKeys( $keyArray );

        $tpl->setVariable( 'upload', $upload );
        $tpl->setVariable( 'errors', $errors );

        $Result = array();

        $navigationPart = $upload->attribute( 'navigation_part_identifier' );
        if ( $navigationPart )
            $Result['navigation_part'] = $navigationPart;
        $uiContext = $upload->attribute( 'ui_context' );
        if ( $uiContext )
        {
            $module->setUIContextName( $uiContext );
            $tpl->setVariable( 'ui_context', $uiContext );
        }
        // setting keys for override
        $res = \eZTemplateDesignResource::instance();

        $Result['content'] = $tpl->fetch( 'design:content/upload.tpl' );

        $Result['path'] = array( array( 'text' => 'Upload',
                                        'url' => false ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
