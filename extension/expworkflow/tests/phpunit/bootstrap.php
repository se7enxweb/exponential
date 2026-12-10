<?php
/**
 * PHPUnit bootstrap for expworkflow. Kernel-free: the classes under test need no eZ kernel.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

declare( strict_types=1 );

require_once dirname( __DIR__, 4 ) . '/vendor/autoload.php';

// Stand-ins for kernel classes go here, each guarded by class_exists( ..., false ): the root autoloader
// pulls in the kernel's, and with autoload the real class would win over the stand-in.

// expai may be absent from the tree: the applier implements its interface. D:add-workflow-integrations/5
if ( !interface_exists( 'expAiRequestApplier' ) )
{
    eval( 'interface expAiRequestApplier { public function apply( expQueueJob $job, array $answer, array $params, expQueueContext $context ); }' );
}

$classes = dirname( __DIR__, 2 ) . '/classes';
// Load on demand by lower-cased class name: a glob order would load an implementation before its interface.
// expqueue and ezjscore too: classes here extend expQueueHandlerBase and ezjscServerFunctions, and without a generated
// extension autoload (CI) the root autoloader knows neither.
$directories = array( $classes, dirname( __DIR__, 3 ) . '/expqueue/classes', dirname( __DIR__, 3 ) . '/ezjscore/classes' );
spl_autoload_register( function ( $class ) use ( $directories )
{
    foreach ( $directories as $directory )
    {
        $file = $directory . '/' . strtolower( $class ) . '.php';
        if ( is_file( $file ) )
        {
            require_once $file;
            return;
        }
    }
} );
foreach ( glob( $classes . '/*.php' ) ?: array() as $file )
{
    require_once $file;
}
