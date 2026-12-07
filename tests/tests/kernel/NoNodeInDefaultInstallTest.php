<?php
/**
 * Headless stays optional (doc/eng-us/headless/rest-and-openapi.md): the default installation installs and runs
 * without Node.js or npm. Node is for front ends at build time, never a requirement of the kernel. This test reads the
 * install path (Composer's scripts and requirements, the kickstarter, the install command, the setup wizard, the site
 * installers, the container image, the front controller) and fails when any of it would call node, npm, npx, yarn, pnpm
 * or bun, or when the root needs a package.json.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class NoNodeInDefaultInstallTest extends PHPUnit\Framework\TestCase
{
    /** A call of a JavaScript tool as a command: npm, npx, yarn, pnpm, bun or nodejs as a word followed by a space or a
     *  quote; node only with an option or a script (node build.js, node -e), since "node" is a word of the kernel. */
    const TOOL = '/(?<![\w.\/@$-])(?:(?:nodejs|npm|npx|yarn|pnpm|bun)(?=[\s"\'])|node\s+(?:-{1,2}\w|[\w.\/-]+\.(?:m?js|cjs|ts)\b))/';

    /**
     * @return string the root of the installation
     */
    protected static function root()
    {
        return dirname( __DIR__, 3 );
    }

    /**
     * @return string[] the files of the default install path, relative to the root
     */
    protected static function installPath()
    {
        $root = self::root();
        $files = array( 'index.php', 'bin/php/kickstarter.php', 'kernel/private/classes/commands/kickstarter.php',
                        'kernel/private/classes/commands/install.php', 'kernel/classes/ezsiteinstaller.php', 'docker/Dockerfile' );
        foreach ( array( 'kernel/classes/expkickstarter*.php', 'kernel/classes/expsetup*.php' ) as $pattern )
        {
            foreach ( (array)glob( $root . '/' . $pattern ) as $file )
                $files[] = substr( $file, strlen( $root ) + 1 );
        }
        foreach ( array( 'kernel/setup', 'kernel/classes/packageinstallers' ) as $dir )
        {
            $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $dir, FilesystemIterator::SKIP_DOTS ) );
            foreach ( $iterator as $file )
            {
                if ( in_array( $file->getExtension(), array( 'php', 'sh', 'tpl' ), true ) )
                    $files[] = substr( $file->getPathname(), strlen( $root ) + 1 );
            }
        }
        return array_values( array_filter( $files, function ( $file ) use ( $root ) { return is_file( $root . '/' . $file ); } ) );
    }

    public function testComposerNeedsNoJavaScriptTooling()
    {
        $composer = json_decode( (string)file_get_contents( self::root() . '/composer.json' ), true );
        $this->assertIsArray( $composer );
        foreach ( isset( $composer['scripts'] ) ? $composer['scripts'] : array() as $name => $commands )
        {
            foreach ( (array)$commands as $command )
                $this->assertDoesNotMatchRegularExpression( self::TOOL, (string)$command . ' ', "composer script $name calls a JavaScript tool" );
        }
        foreach ( array( 'require', 'require-dev' ) as $section )
        {
            foreach ( array_keys( isset( $composer[$section] ) ? $composer[$section] : array() ) as $package )
                $this->assertDoesNotMatchRegularExpression( '#^(npm-asset|bower-asset)/#', $package, "$section needs a package from npm: $package" );
        }
    }

    public function testTheRootHasNoPackageJson()
    {
        $this->assertFileDoesNotExist( self::root() . '/package.json', 'the kernel must not need npm to install or run' );
    }

    public function testTheInstallPathNeverCallsNode()
    {
        $files = self::installPath();
        $this->assertGreaterThan( 20, count( $files ), 'the install path was found' );
        foreach ( $files as $file )
        {
            $text = (string)file_get_contents( self::root() . '/' . $file );
            foreach ( preg_split( '/\R/', $text ) as $n => $line )
            {
                // comments may name the tools ("Node is not needed")
                $code = preg_replace( '#^\s*(/?\*|//|\#).*$#', '', $line );
                $this->assertDoesNotMatchRegularExpression( self::TOOL, $code, "$file:" . ( $n + 1 ) . ' calls a JavaScript tool' );
            }
        }
    }

    public function testTheToolPatternFindsACall()
    {
        $this->assertMatchesRegularExpression( self::TOOL, "exec( 'npm install' );" );
        $this->assertMatchesRegularExpression( self::TOOL, 'RUN npx vite build' );
        $this->assertMatchesRegularExpression( self::TOOL, "shell_exec( \"node build.js\" );" );
        $this->assertMatchesRegularExpression( self::TOOL, 'node --version' );
        $this->assertDoesNotMatchRegularExpression( self::TOOL, '$node = eZContentObjectTreeNode::fetch( 2 );' );
        $this->assertDoesNotMatchRegularExpression( self::TOOL, "'node_id' => 2, 'bundle.npm.js'" );
        $this->assertDoesNotMatchRegularExpression( self::TOOL, 'the object of the content root (node 2)' );
    }
}

?>
