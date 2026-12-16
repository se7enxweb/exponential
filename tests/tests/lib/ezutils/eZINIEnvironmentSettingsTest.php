<?php
/**
 * eZINI::environmentSettings(): EXP_INI__<file>__<section>__<setting> environment variables as injected settings, JSON
 * for arrays, malformed names ignored, and their place above the settings files. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZINIEnvironmentSettingsTest extends ezpTestCase
{
    public function testVariablesBecomeSettings()
    {
        $settings = eZINI::environmentSettings( array(
            'EXP_INI__site__DatabaseSettings__Server' => 'db.example.com',
            'EXP_INI__valkey__ValkeySettings__Seeds' => '["a:6379","b:6379"]',
            'EXP_INI__file__eZDFSS3Settings__Bucket' => 'files',
            'EXP_INI__bad' => 'x',
            'EXP_INI__site__OnlyTwo' => 'x',
            'EXP_INI__site____Empty' => 'x',
            'OTHER' => 'y',
        ) );
        $this->assertSame( array(
            'site.ini' => array( 'DatabaseSettings' => array( 'Server' => 'db.example.com' ) ),
            'valkey.ini' => array( 'ValkeySettings' => array( 'Seeds' => array( 'a:6379', 'b:6379' ) ) ),
            'file.ini' => array( 'eZDFSS3Settings' => array( 'Bucket' => 'files' ) ),
        ), $settings );
    }

    public function testAnInvalidJsonValueStaysText()
    {
        $settings = eZINI::environmentSettings( array( 'EXP_INI__site__X__Y' => '[not json' ) );
        $this->assertSame( '[not json', $settings['site.ini']['X']['Y'] );
    }
}
