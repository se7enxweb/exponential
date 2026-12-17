<?php
/**
 * The admin4 collaboration pages (the group list and every item handler, the kernel's and those of extensions) show
 * the page breadcrumb only. They used to repeat it inside the page as a "Collaboration / <type>" line.
 *
 *   vendor/bin/phpunit --no-coverage --testsuite design --filter AdminCollaborationCrumbTest
 *
 * Read as text, no kernel.
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
class AdminCollaborationCrumbTest extends PHPUnit\Framework\TestCase
{
    /** @return string[] the admin4 collaboration templates of the kernel and of all extensions */
    private static function templates(): array
    {
        $root = dirname( __DIR__, 3 );
        $dirs = array_merge( array( $root . '/design/admin4/templates/collaboration' ),
                             glob( $root . '/extension/*/design/admin4/templates/collaboration', GLOB_ONLYDIR ) ?: array() );
        $files = array();
        foreach ( $dirs as $dir )
        {
            // An extension Composer installs (its own composer.json, e.g. cjw_newsletter) ships its templates from its
            // own repository and is changed there; only the kernel and the extensions it carries are checked here.
            if ( !is_dir( $dir ) || ( $dir !== $dirs[0] && is_file( dirname( $dir, 4 ) . '/composer.json' ) ) )
                continue;
            $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
            foreach ( $it as $file )
            {
                if ( $file->getExtension() === 'tpl' )
                    $files[] = $file->getPathname();
            }
        }
        sort( $files );
        return $files;
    }

    public function testTheKernelHasCollaborationTemplates(): void
    {
        $this->assertNotEmpty( self::templates() );
    }

    public function testNoCollaborationPageRepeatsTheBreadcrumb(): void
    {
        $found = array();
        foreach ( self::templates() as $file )
        {
            if ( strpos( (string)file_get_contents( $file ), 'a4-collaboration-crumb' ) !== false )
                $found[] = substr( $file, strlen( dirname( __DIR__, 3 ) ) + 1 );
        }
        $this->assertSame( array(), $found, 'the page breadcrumb already names "Collaboration" and the item' );
    }
}
