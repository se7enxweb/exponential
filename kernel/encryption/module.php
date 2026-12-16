<?php
/**
 * The encryption module (expEncryption, doc/eng-us/guides/encryption): the policies of the kernel's encryption
 * system, Setup > Encryption (encryption/setup) and its audit (encryption/audit).
 *
 *   encryption/decrypt   see the decrypted values of encrypted attributes (limitations Class, Section, Subtree, as
 *                        content/read) and decrypted form submissions
 *   encryption/manage    Setup > Encryption: settings, keys, rotation, self-test
 *   encryption/userkeys  upload and remove one's own public keys
 *   encryption/audit     the audit of the encryption system
 *
 * Only Administrator has them in a new installation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'Encryption',
                 'variable_params' => false );

$ViewList = array();

// Setup > Encryption: state, drivers, keys, encrypted attributes, self-test, making and retiring keys
$ViewList['setup'] = array(
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'setup.php',
    'functions' => array( 'manage' ),
    'single_post_actions' => array( 'SelfTestButton' => 'SelfTest', 'GenerateKeyButton' => 'GenerateKey', 'InstallTablesButton' => 'InstallTables',
                                    'BackupDoneButton' => 'BackupDone' ),
    'params' => array() );

// Shop encryption per shop siteaccess: /(siteaccess)/<name>
$ViewList['shop'] = array(
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'shop.php',
    'functions' => array( 'manage' ),
    'params' => array(),
    'unordered_params' => array( 'siteaccess' => 'SiteAccess' ) );

// The signed-in user's public keys (OpenPGP, SSH, X.509): mail and values for them are encrypted to them
$ViewList['userkeys'] = array(
    'default_navigation_part' => 'ezmynavigationpart',
    'script' => 'userkeys.php',
    'functions' => array( 'userkeys' ),
    'params' => array() );

// The audit, newest first: /(operation)/<operation>/(offset)/<n>
$ViewList['audit'] = array(
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'audit.php',
    'functions' => array( 'audit' ),
    'params' => array(),
    'unordered_params' => array( 'operation' => 'Operation', 'offset' => 'Offset' ) );

$ClassID = array(
    'name' => 'Class',
    'values' => array(),
    'class' => 'eZContentClass',
    'function' => 'fetchList',
    'parameter' => array( 0, false, false, array( 'name' => 'asc' ) )
    );

$SectionID = array(
    'name' => 'Section',
    'values' => array(),
    'class' => 'eZSection',
    'function' => 'fetchList',
    'parameter' => array( false )
    );

$Subtree = array(
    'name' => 'Subtree',
    'values' => array()
    );

// the shop siteaccesses whose encrypted orders a user with shop/administrate may read (expEncryptionShop)
$SiteAccess = array(
    'name' => 'SiteAccess',
    'values' => array(),
    'class' => 'eZSiteAccess',
    'function' => 'siteAccessList',
    'parameter' => array()
    );

$FunctionList = array();
// See decrypted values: of the classes, sections and subtrees the limitations name
$FunctionList['decrypt'] = array( 'Class' => $ClassID,
                                  'Section' => $SectionID,
                                  'Subtree' => $Subtree,
                                  'SiteAccess' => $SiteAccess );
// Setup > Encryption: settings, keys, rotation, self-test
$FunctionList['manage'] = array();
// One's own public keys (OpenPGP, SSH, X.509) in the user profile
$FunctionList['userkeys'] = array();
// The audit of the encryption system
$FunctionList['audit'] = array();

?>
