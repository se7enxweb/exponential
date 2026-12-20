<?php
/**
 * The icon operators use the Size of the icon type's group (icon.ini [MimeIcons] Size, [ClassIcons] Size, ...) when the
 * template asks for no size.
 *
 * The per-type Size was read into the variable of the theme, which was set again right after, so it never applied and
 * every type used [IconSettings] Size. eZWordToImageOperator::sizeName() makes the choice now.
 *
 *  SIZE-01  a size given in the template wins
 *  SIZE-02  without one, the type's own Size is used
 *  SIZE-03  without either, [IconSettings] Size is used
 *  SIZE-04  the operator reaches the choice through sizeName(), not by its own reading of the settings
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/common/eZWordToImageOperatorSizeTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('templateoperators')]
class eZWordToImageOperatorSizeTest extends PHPUnit\Framework\TestCase
{
    private $ini;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        // a private instance of the shipped settings, so nothing is changed for other tests
        $this->ini = new eZINI( 'icon.ini', 'settings', null, false, null, true );
        $this->ini->setVariable( 'IconSettings', 'Size', 'normal' );
        $this->ini->setVariable( 'ClassIcons', 'Size', 'small' );
        if ( $this->ini->hasVariable( 'MimeIcons', 'Size' ) )
            $this->ini->removeSetting( 'MimeIcons', 'Size' );
    }

    public function testASizeGivenInTheTemplateWins()
    {
        $this->assertSame( 'large', eZWordToImageOperator::sizeName( $this->ini, 'ClassIcons', 'large' ) );
    }

    public function testTheTypesOwnSizeIsUsed()
    {
        $this->assertSame( 'small', eZWordToImageOperator::sizeName( $this->ini, 'ClassIcons' ) );
    }

    public function testTheGeneralSizeIsTheFallback()
    {
        $this->assertSame( 'normal', eZWordToImageOperator::sizeName( $this->ini, 'MimeIcons' ) );
    }

    public function testTheOperatorUsesSizeName()
    {
        $source = file_get_contents( 'kernel/common/ezwordtoimageoperator.php' );
        $this->assertStringContainsString( '$sizeName = self::sizeName( $ini, $configGroup,', $source );
        $this->assertStringNotContainsString( "\$theme = \$ini->variable( \$configGroup, 'Size' )", $source );
    }
}
