<?php
/**
 * File containing the expRADCatalogue class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */


if ( !class_exists( 'expRADCatalogue', false ) ) {
/**
 * Every point this system can be extended at, and what it takes to extend it.
 *
 * eZ is extended in a handful of ways that repeat: a class in a directory the
 * kernel scans, a class named by an ini setting, a file named by convention, or
 * a template in a design. Which of those applies, and which ini line registers
 * it, is the part nobody remembers - it is spread across the kernel, the lib and
 * a dozen settings files, and is discoverable only by reading the source.
 *
 * This is that knowledge, written down: for each point, what it is for, where
 * the code goes, what registers it, and which class or interface it has to
 * satisfy. Every entry was checked against this installation's own source
 * rather than remembered.
 *
 * The RAD tools page is drawn from it, so a tool that exists and a point that
 * has none are listed the same way and neither can be forgotten.
 */
class expRADCatalogue
{
    /**
     * The groups entries are listed under, in the order they are shown.
     *
     * @return array key => array( title, description )
     */
    public static function groups()
    {
        return array(
            'content' => array(
                'title' => 'Content',
                'description' => 'What content is made of, and how it is edited and stored.' ),
            'templates' => array(
                'title' => 'Templates and design',
                'description' => 'What a template can call, and what a design can replace.' ),
            'modules' => array(
                'title' => 'Modules and views',
                'description' => 'Addresses the site answers on, and who may reach them.' ),
            'workflow' => array(
                'title' => 'Workflow, events and jobs',
                'description' => 'What happens when something is published, and what runs on its own.' ),
            'storage' => array(
                'title' => 'Storage and infrastructure',
                'description' => 'Where things are kept, and how they get there.' ),
            'packaging' => array(
                'title' => 'Packaging and shop',
                'description' => 'Moving things between installations, and selling them.' ),
            'access' => array(
                'title' => 'Users, access and language',
                'description' => 'Who gets in, what they may do, and in what language.' ),
        );
    }

    /**
     * How a thing is registered, which is the part that is never obvious.
     *
     * @return array key => a sentence describing it.
     */
    public static function mechanisms()
    {
        return array(
            'directory' => 'A class in a directory the kernel scans. The directory is named by a RepositoryDirectories setting, and the class is found by its file name.',
            'handler'   => 'A class named by an ini setting and loaded through eZExtension::getHandlerClass. The setting gives an alias, the alias gives the class.',
            'autoload'  => 'A class reached through the extension autoload path, registered once in an ini and then available everywhere.',
            'file'      => 'A file in a place the kernel looks by name. Nothing registers it; being there is the registration.',
            'design'    => 'A template in a design, found through the design chain rather than by being named anywhere.',
            'ini'       => 'Settings only. Nothing is written but ini, and the behavior changes.',
            'override'  => 'A kernel class replaced by one of your own through the override autoload path. The heaviest of these mechanisms and the last resort: nothing registers the replacement by name, so two extensions replacing the same class is a fight neither of them knows it is in.',
            'runnable'  => 'A subclass of a command, cronjob part or view class, named in site.ini [RunnableSettings] Implementation[]. The file of the command, part or view stays as it is; Runnable::create() makes the subclass instead, and an entry that is not a subclass is ignored. A command reads it from settings/site.ini and settings/override only, because it starts before its siteaccess and extensions are loaded.',
            'registry'  => 'An entry of a registry that rad.ini declares: the kernel or an extension says which ini blocks, or which class list, hold the entries and what each must be, and the extension point survey counts and checks every entry without the kernel naming the extension.',
            'filter'    => 'A listener of a filter event in site.ini [Event] Listeners[]. The kernel passes a value and goes on with what the listener returns, so a listener that forgets to return it destroys the value.',
        );
    }

    /**
     * Every extension point, checked against this installation's source.
     *
     * @return array key => array with group, title, what, where, register,
     *         contract, mechanism, source and tool.
     */
    public static function points()
    {
        return array(

        // ── Content ──────────────────────────────────────────────────────────

        'datatype' => array(
            'group' => 'content',
            'title' => 'Datatype',
            'what'  => 'A kind of value a content class attribute can hold, with its own editing, validation, storage and display.',
            'where' => 'extension/<name>/datatypes/<datatype>/<datatype>type.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [DataTypeSettings] ExtensionDirectories[] and AvailableDataTypes[], plus design.ini [ExtensionSettings] DesignExtensions[] or it draws nothing' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZDataType' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezdatatype.php',
            'tool'  => 'setup/datatype' ),

        'contentclass' => array(
            'group' => 'content',
            'title' => 'Content class',
            'what'  => 'A type of content: its attributes, their datatypes, and how an instance of it is named.',
            'where' => 'extension/<name>/share/package/<name>/ezcontentclass/',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'Installed as a package, or created in the admin interface and exported.' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'eZContentClass definition, as a class package' ),
            'mechanism' => 'file',
            'source' => 'kernel/classes/ezcontentclass.php',
            'tool'  => 'setup/contentextension' ),

        'subitemscolumn' => array(
            'group' => 'content',
            'title' => 'Subitems table column',
            'what'  => 'A column the admin sub-items list offers under Table options, computed for the visible rows of the current page and exported with the CSV. One [Column_<key>] block per column, which names a class, a static method or a template; for example [Column_wordcount] with Handler=myExtColumns::wordCount adds a column whose value that method returns.',
            'where' => 'extension/<name>/classes/<class>.php (a subclass of expSubitemsColumn or a static method), or design/<design>/templates/subitems/columns/<name>.tpl',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'subitemscolumns.ini [Column_<key>] Class=<class>, Handler=<class>::<method> or Template=design:subitems/columns/<name>.tpl in extension/<name>/settings/subitemscolumns.ini.append.php; defaults and presets in subitems.ini' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends expSubitemsColumn (value; html and text to change how it is shown), or a static method ( node, settings, column ) returning the value, or a template getting $node, $column and $key' ),
            'mechanism' => 'autoload',
            'source' => 'kernel/classes/subitems/expsubitemscolumn.php',
            'tool'  => false ),

        'customtag' => array(
            'group' => 'content',
            'title' => 'XML custom tag (library tag)',
            'what'  => 'A tag authors can use in rich text. A section with a Label makes it a library tag: typed and validated attributes, nesting rules, an English id with aliases for old ids, a template for every output on the shared base templates, schema.org and search index declarations, and switched on per site, class attribute or role. The wizard writes it with expCustomTagScaffold, the generator the console scaffold shares.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [CustomTagSettings] AvailableCustomTags[] and a [<tag>] section with Label, AttributeType[], Contains and the rest of the library keys' ),
            'where' => 'extension/<name>/design/<design>/templates/content/datatype/view/ezxmltags/<tag>.tpl',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A template reading $customtag (escaped by default), plus ini describing the tag' ),
            'mechanism' => 'design',
            'source' => 'kernel/classes/customtags/expcustomtagregistry.php',
            'tool'  => 'setup/contentextension' ),

        'customtag_output' => array(
            'group' => 'content',
            'title' => 'Custom tag output template',
            'what'  => 'The form of a library tag in one output other than the web page: e-mail (static, for newsletters), print, feed or api. Listed in the tag\'s Outputs[]; without one, an interactive tag falls back to the shared static template.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [<tag>] Outputs[]=email|print|feed|api' ),
            'where' => 'extension/<name>/design/<design>/templates/content/datatype/view/ezxmltags/<output>/<tag>.tpl',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A template reading $customtag and $content; static outputs use no script and no style sheet' ),
            'mechanism' => 'design',
            'source' => 'kernel/classes/customtags/expcustomtagrenderer.php',
            'tool'  => 'setup/contentextension' ),

        'customtag_base' => array(
            'group' => 'templates',
            'title' => 'Custom tag shared base template',
            'what'  => 'The templates library tags are built on: the consent facade of third-party tags and the static fallback of interactive tags in e-mail and print. A design replaces one to change every tag that uses it.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'Nothing: a design that has the template replaces the standard one' ),
            'where' => 'extension/<name>/design/<design>/templates/content/datatype/view/ezxmltags/customtag/consent.tpl and fallback.tpl',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A template reading $customtag and $content' ),
            'mechanism' => 'design',
            'source' => 'design/standard/templates/content/datatype/view/ezxmltags/customtag/consent.tpl',
            'tool'  => 'setup/designextension' ),

        'customtag_alias' => array(
            'group' => 'content',
            'title' => 'Custom tag alias',
            'what'  => 'An old or translated tag id that keeps rendering through a library tag, with its old attribute names mapped to the new ones. Stored content is never rewritten; a site that still defines the old id keeps its own tag.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [<tag>] Aliases[]=<old id> and AttributeAliases[<old attribute>]=<attribute>' ),
            'where' => 'extension/<name>/settings/content.ini.append.php',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings only' ),
            'mechanism' => 'ini',
            'source' => 'kernel/classes/customtags/expcustomtagcompiler.php',
            'tool'  => 'setup/contentextension' ),

        'customtag_enabling' => array(
            'group' => 'access',
            'title' => 'Custom tag enabling and policies',
            'what'  => 'Which library tags editors are offered for new content: the curated default set, all or none, more or fewer per siteaccess, a list per class attribute, and the role policies customtag/use and customtag/trusted (raw HTML). Stored tags always render.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [CustomTagSettings] LibraryTagSet, EnabledLibraryTags[], DisabledLibraryTags[], ClassAttributeLibraryTags[], LibraryRolePolicy; [<tag>] InDefaultSet, Trusted' ),
            'where' => 'settings/siteaccess/<siteaccess>/content.ini.append.php or extension/<name>/settings/content.ini.append.php',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings and role policies' ),
            'mechanism' => 'ini',
            'source' => 'kernel/customtag/module.php',
            'tool'  => 'setup/settingsextension' ),

        'customtag_consent' => array(
            'group' => 'content',
            'title' => 'Custom tag consent facade kind',
            'what'  => 'A kind of third-party content (video, maps, posts) a library tag shows behind the consent facade: the page loads nothing from the provider until the reader chooses to, and only from allowed hosts.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [CustomTagSettings] ConsentHandlers[<kind>]=<class> and ConsentFrameHosts[]; a tag uses it with Consent=<kind>' ),
            'where' => 'extension/<name>/classes/<class>.php',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'implements expCustomTagConsentHandler' ),
            'mechanism' => 'autoload',
            'source' => 'kernel/classes/customtags/expcustomtagconsenthandler.php',
            'tool'  => false ),

        'customtag_schema' => array(
            'group' => 'content',
            'title' => 'Custom tag schema.org and search mapping',
            'what'  => 'What a library tag tells search engines and the search index: a schema.org JSON-LD type with properties taken from its attributes, its text or its consent facade, and the attributes the search index gets.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [<tag>] SchemaType, SchemaProperty[<property>]=<attribute>|@content|@link|@frame, SearchText[]' ),
            'where' => 'extension/<name>/settings/content.ini.append.php',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings only' ),
            'mechanism' => 'ini',
            'source' => 'kernel/classes/customtags/expcustomtagrenderer.php',
            'tool'  => 'setup/contentextension' ),

        'customtag_script' => array(
            'group' => 'templates',
            'title' => 'Custom tag script module',
            'what'  => 'The vanilla JavaScript of an interactive library tag (no jQuery), linked as a module through the ezjscore packer only on pages that render the tag. The tag should work without it where it can.',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [<tag>] Interactive=true and JavaScript[]=customtags/<tag>.js' ),
            'where' => 'extension/<name>/design/<design>/javascript/customtags/<tag>.js',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A script that runs once per page and finds its tags by data-exp-tag' ),
            'mechanism' => 'design',
            'source' => 'kernel/classes/customtags/expcustomtagassets.php',
            'tool'  => 'setup/contentextension' ),

        'xmlinput' => array(
            'group' => 'content',
            'title' => 'XML text input handler',
            'what'  => 'What turns what an author typed into the xml a rich text attribute stores.',
            'where' => 'extension/<name>/classes/<name>xmlinput.php',
            'register' => 'ezxml.ini [InputSettings] HandlerClass',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZXMLInputHandler' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/datatypes/ezxmltext/ezxmltext.php',
            'tool'  => 'setup/handlerextension/xmlinput' ),

        'xmloutput' => array(
            'group' => 'content',
            'title' => 'XML text output handler',
            'what'  => 'What turns stored rich text into what a visitor sees.',
            'where' => 'extension/<name>/classes/<name>xmloutput.php',
            'register' => 'ezxml.ini [OutputSettings] HandlerClass',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZXMLOutputHandler' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/datatypes/ezxmltext/ezxmltext.php',
            'tool'  => 'setup/handlerextension/xmloutput' ),

        'infocollector' => array(
            'group' => 'content',
            'title' => 'Information collection behavior',
            'what'  => 'What happens when a visitor fills in a form built out of content: what the submission is called, whether it is kept, whether it is emailed, and what the visitor is shown afterwards. Matched per content class, so a poll and a contact form built the same way behave differently.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'settings/override/collect.ini.append.php, and templates under content/collectedinfo/' ),
            'register' => 'collect.ini [InfoSettings] TypeList[<class>], [EmailSettings] SendEmailList[<class>], [CollectionSettings] CollectAnonymousDataList[<class>], [DisplaySettings] DisplayList[<class>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'No class to write: a setting per content class, and a template per type' ),
            'mechanism' => 'ini',
            'source' => 'kernel/classes/ezinformationcollection.php',
            'tool'  => 'setup/settingsextension' ),

        'viewcachecleanup' => array(
            'group' => 'content',
            'title' => 'View cache clearing rules',
            'what'  => 'Which other pages have to be rebuilt when one object is published. The default clears the object, its parents and what relates to it; a group named after a content class identifier says what else - a listing that has to change when a comment is posted, an object somewhere else entirely.',
            'where' => 'settings/override/viewcache.ini.append.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'viewcache.ini [ViewCacheSettings] SmartCacheClear=enabled, then a [<class_identifier>] group with ClearCacheMethod[], DependentClassIdentifier[] and AdditionalObjectIDs[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'No class to write: a group per content class identifier' ),
            'mechanism' => 'ini',
            'source' => 'kernel/classes/ezcontentcachemanager.php',
            'tool'  => 'setup/settingsextension' ),

        // ── Templates and design ────────────────────────────────────────────

        'operator' => array(
            'group' => 'templates',
            'title' => 'Template operator',
            'what'  => 'Something a template can pipe a value through: {$value|my_operator()}. One class may answer to many names, and what it promises the compiler decides whether it runs once at compile time or on every request for ever.',
            'where' => 'extension/<name>/autoloads/<name>operators.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'site.ini [TemplateSettings] ExtensionAutoloadPath[], through $eZTemplateOperatorArray in autoloads/eztemplateautoload.php - not an ini naming the class' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'operatorList(), namedParameterList(), operatorTemplateHints() and modify()' ),
            'mechanism' => 'autoload',
            'source' => 'lib/eztemplate/classes/eztemplate.php',
            'tool'  => 'setup/templateoperator' ),

        'fetchfunction' => array(
            'group' => 'templates',
            'title' => 'Template fetch function',
            'what'  => 'Something a template can ask a module for: fetch( \'module\', \'thing\', hash( ... ) ).',
            'where' => 'extension/<name>/modules/<module>/function_definition.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'Being in the module directory is the registration.' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A $FunctionList naming a class and method per function' ),
            'mechanism' => 'file',
            'source' => 'lib/ezutils/classes/ezfunctionhandler.php',
            'tool'  => 'setup/templateoperator' ),

        'attributeoperator' => array(
            'group' => 'templates',
            'title' => 'Attribute operator',
            'what'  => 'An operator that applies to a content attribute of a particular datatype.',
            'where' => 'extension/<name>/classes/<name>attributeoperator.php',
            'register' => 'template.ini [AttributeOperator] OutputFormatter[<format>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpAttributeOperatorFormatterInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/eztemplate/ezpattributeoperatorformatterinterface.php',
            'tool'  => 'setup/handlerextension/attributeoperator' ),

        'templatefunction' => array(
            'group' => 'templates',
            'title' => 'Template function',
            'what'  => 'Something a template calls rather than pipes through: {my_function arg=1}, optionally with a body it may draw none, one or many times. How {section} and {foreach} are built.',
            'where' => 'extension/<name>/autoloads/<name>functions.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'site.ini [TemplateSettings] ExtensionAutoloadPath[], through $eZTemplateFunctionArray in autoloads/eztemplateautoload.php' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'functionList(), attributeList(), hasChildren() and process()' ),
            'mechanism' => 'autoload',
            'source' => 'lib/eztemplate/classes/eztemplatesectionfunction.php',
            'tool'  => 'setup/templateoperator' ),

        'fetchalias' => array(
            'group' => 'templates',
            'title' => 'Fetch alias',
            'what'  => 'A name for a fetch that is written out in full somewhere else, so templates can be short.',
            'where' => 'extension/<name>/settings/fetchalias.ini.append.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'fetchalias.ini, one section per alias' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings only' ),
            'mechanism' => 'ini',
            'source' => 'settings/fetchalias.ini',
            'tool'  => 'setup/templateoperator' ),

        'design' => array(
            'group' => 'templates',
            'title' => 'Design extension',
            'what'  => 'The templates, stylesheets and images a site is drawn with.',
            'where' => 'extension/<name>/design/<name>/',
            'register' => 'design.ini [ExtensionSettings] DesignExtensions[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Templates, found through the design chain' ),
            'mechanism' => 'design',
            'source' => 'kernel/common/eztemplatedesignresource.php',
            'tool'  => 'setup/designextension' ),

        'override' => array(
            'group' => 'templates',
            'title' => 'Template override set',
            'what'  => 'A template used in place of another, for the content it matches and nothing else.',
            'where' => 'extension/<name>/design/<design>/override/templates/',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'override.ini, one section per override' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Source, MatchFile, Subdir and Match lines' ),
            'mechanism' => 'design',
            'source' => 'kernel/common/eztemplatedesignresource.php',
            'tool'  => 'setup/designextension' ),

        // ── Modules and views ───────────────────────────────────────────────

        'moduletable' => array(
            'group' => 'modules',
            'title' => 'Module table',
            'what'  => 'A new data table with its class, schema, administration, policies, fetch functions and JSON endpoint, from a list of fields, a content class or an import source.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'extension/<name>/classes/, modules/<module>/, share/db_schema.dba and sql/' ),
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'module.ini [ModuleSettings] ExtensionRepositories[] and ModuleList[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'eZPersistentObject, on the site\'s database or a named connection' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezpersistentobject.php',
            'tool'  => 'setup/moduletable' ),

        'moduletables' => array(
            'group' => 'modules',
            'title' => 'Module over existing tables',
            'what'  => 'Administration and a template API for tables that already exist, here or on another database.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'extension/<name>/modules/<module>/ and classes/' ),
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'module.ini [ModuleSettings] ExtensionRepositories[] and ModuleList[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'eZPersistentObject, or a class with the same methods' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezpersistentobject.php',
            'tool'  => 'setup/moduleextension' ),

        'module' => array(
            'group' => 'modules',
            'title' => 'Module',
            'what'  => 'A new address the site answers on, with its own views and its own policies.',
            'where' => 'extension/<name>/modules/<module>/module.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'module.ini [ModuleSettings] ExtensionRepositories[] and ModuleList[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', '$Module, $ViewList and $FunctionList' ),
            'mechanism' => 'directory',
            'source' => 'lib/ezutils/classes/ezmodule.php',
            'tool'  => 'setup/modulewizard' ),

        'view' => array(
            'group' => 'modules',
            'title' => 'View for an existing module',
            'what'  => 'One more thing an existing module can be asked to do.',
            'where' => 'extension/<name>/modules/<module>/<view>.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'The module\'s own module.php, extended by the extension' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A script setting $Result' ),
            'mechanism' => 'file',
            'source' => 'lib/ezutils/classes/ezmodule.php',
            'tool'  => 'setup/modulewizard' ),

        'policy' => array(
            'group' => 'modules',
            'title' => 'Policy function and limitation',
            'what'  => 'A thing a role can be granted, and what it can be narrowed by.',
            'where' => 'extension/<name>/modules/<module>/function_definition.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'The $FunctionList of the module' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Names, and a limitation description per function' ),
            'mechanism' => 'file',
            'source' => 'kernel/classes/ezrole.php',
            'tool'  => 'setup/modulewizard' ),

        'contentlimitation' => array(
            'group' => 'modules',
            'title' => 'Content policy limitation',
            'what'  => 'A limitation of your own for a content function such as content/read, next to Class, Section and Subtree: an extension adds it to the function, and its handler decides for objects, nodes and versions and gives the SQL condition of list and tree fetches. Without a handler the limitation denies everywhere.',
            'where' => 'extension/<name>/classes/<class>.php, e.g. class myExtLimitationHandler implements ezpContentLimitationHandler; the settings extension wizard writes a working one (MaxDepth) with a listener of module/functionlist',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'site.ini [RoleSettings] LimitationHandlers[<limitation>]=<class>; the limitation added to a function through the filter module/functionlist ([Event] Listeners[])' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'implements ezpContentLimitationHandler (checkAccess() for objects, nodes and versions, permissionSQL() for fetches); ezpContentLimitationSolrHandler adds solrFilter() for searches that filter by the policies themselves (eZ Find)' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/classes/ezpcontentlimitation.php',
            'tool'  => 'setup/settingsextension' ),

        'restprovider' => array(
            'group' => 'modules',
            'title' => 'REST provider',
            'what'  => 'A set of addresses answering outside the template system, for something else to call.',
            'where' => 'extension/<name>/classes/rest/<name>provider.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'rest.ini, through the rest provider registry' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpRestProviderInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/rest_provider.php',
            'tool'  => 'setup/handlerextension/restprovider' ),

        'urlaliasfilter' => array(
            'group' => 'access',
            'title' => 'URL alias filter',
            'what'  => 'Runs over every url this system generates, before it is stored, and may rewrite it. The nearest thing here to an output filter over addresses: every alias, for every object, in every language, passes through it as it is made.',
            'where' => 'extension/<name>/classes/<name>urlfilter.php',
            'register' => 'site.ini [URLTranslator] FilterClasses[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZURLAliasFilter, and implements process( $text, &$languageObject, &$caller )' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/ezurlaliasfilter.php',
            'tool'  => 'setup/handlerextension/urlfilter' ),

        'publishfilter' => array(
            'group' => 'content',
            'title' => 'Asynchronous publishing filter',
            'what'  => 'Decides whether a version is published in the request or handed to the queue. Publishing a large object blocks whoever pressed the button; a queue that takes everything makes small edits feel broken. This is where that line is drawn.',
            'where' => 'extension/<name>/classes/<name>publishfilter.php',
            'register' => 'content.ini [PublishingSettings] AsynchronousPublishingFilters[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpAsynchronousPublishingFilterInterface: one accept() method' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/interfaces/asynchronouspublishingfilter.php',
            'tool'  => 'setup/handlerextension/publishfilter' ),

        'mobilefilter' => array(
            'group' => 'access',
            'title' => 'Mobile device filter',
            'what'  => 'Decides whether a request came from a phone and what to do about it. The one that ships matches user agent strings against patterns, which ages badly; a filter of its own can use a header a proxy sets or a hint the browser gives.',
            'where' => 'extension/<name>/classes/<name>mobilefilter.php',
            'register' => 'site.ini [SiteAccessSettings] MobileDeviceFilterClass',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpMobileDeviceDetectFilterInterface: process, isMobileDevice, getUserAgentAlias, redirect' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/classes/ezpmobiledevicedetectfilterinterface.php',
            'tool'  => 'setup/handlerextension/mobilefilter' ),

        'restprerouting' => array(
            'group' => 'access',
            'title' => 'REST pre routing filter',
            'what'  => 'The earliest place there is to see a REST request. Nothing has been matched and no controller chosen, so a request can be rewritten or turned away before anything has committed to answering it - and before authentication, so about a caller nobody has identified.',
            'where' => 'extension/<name>/classes/<name>preroutingfilter.php',
            'register' => 'rest.ini [PreRoutingFilters] Filters[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpRestPreRoutingFilterInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/interfaces/prerouting_filter.php',
            'tool'  => 'setup/handlerextension/restprerouting' ),

        'restrequestfilter' => array(
            'group' => 'access',
            'title' => 'REST request filter',
            'what'  => 'Runs once the request object is built and the route is known, so it knows which controller is about to answer. Where a header is read, a parameter normalised, or a request refused on grounds that depend on what it asked for.',
            'where' => 'extension/<name>/classes/<name>requestfilter.php',
            'register' => 'rest.ini [RequestFilters] Filters[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpRestRequestFilterInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/interfaces/request_filter.php',
            'tool'  => 'setup/handlerextension/restrequestfilter' ),

        'restresultfilter' => array(
            'group' => 'access',
            'title' => 'REST result filter',
            'what'  => 'Runs after the controller has worked out its answer and before it becomes json or xml. The result is still ordinary php here, so it can be added to or reshaped once for every format rather than in each renderer.',
            'where' => 'extension/<name>/classes/<name>resultfilter.php',
            'register' => 'rest.ini [ResultFilters] Filters[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpRestResultFilterInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/interfaces/result_filter.php',
            'tool'  => 'setup/handlerextension/restresultfilter' ),

        'restresponsefilter' => array(
            'group' => 'access',
            'title' => 'REST response filter',
            'what'  => 'The output filter of the REST layer: the last thing that happens before an answer leaves. A header on every response, a body wrapped, a content type changed, without touching a controller.',
            'where' => 'extension/<name>/classes/<name>responsefilter.php',
            'register' => 'rest.ini [ResponseFilters] Filters[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpRestResponseFilterInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/interfaces/response_filter.php',
            'tool'  => 'setup/handlerextension/restresponsefilter' ),

        'restprefixfilter' => array(
            'group' => 'access',
            'title' => 'REST prefix filter',
            'what'  => 'What decides where the api lives and which version of it a request asked for. The one that ships reads a regular expression; replacing it is how the api moves off /api/ or takes its version from somewhere other than the path.',
            'where' => 'extension/<name>/classes/<name>prefixfilter.php',
            'register' => 'rest.ini [System] PrefixFilterClass',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Extends ezpRestPrefixFilterInterface: parseVersionValue() and filter()' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/prefix_filter.php',
            'tool'  => 'setup/handlerextension/restprefix' ),

        'restroutefilter' => array(
            'group' => 'modules',
            'title' => 'REST route filter',
            'what'  => 'Something that inspects or changes a REST request before it is routed.',
            'where' => 'extension/<name>/classes/rest/<name>routefilter.php',
            'register' => 'rest.ini [RouteSettings] RouteSettingImpl',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Extends ezpRestRouteFilterInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/rest/classes/interfaces/route_filter.php',
            'tool'  => 'setup/handlerextension/restroutefilter' ),

        'ajaxfunction' => array(
            'group' => 'modules',
            'title' => 'Server-side ajax function',
            'what'  => 'Something the browser can call and get json back from, without a page.',
            'where' => 'extension/<name>/classes/ezjscserverfunctions<name>.php',
            'register' => 'ezjscore.ini [ezjscServer] FunctionList[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Static methods taking an argument list' ),
            'mechanism' => 'handler',
            'source' => 'extension/ezjscore',
            'tool'  => 'setup/handlerextension/ajaxfunction' ),

        'runnable' => array(
            'group' => 'modules',
            'title' => 'Command, cronjob part or view re-implemented',
            'what'  => 'Every command in bin/, cronjob part in cronjobs/ and module view is a class; a subclass of one, named in site.ini, runs in its place, and listeners can act before and after any of them. For example a site override with Implementation[Exponential\View\Kernel\Content\History]=myHistoryView makes content/history run myHistoryView, which extends the kernel class and changes only what it overrides.',
            'where' => 'extension/<name>/classes/<subclass>.php, e.g. class myHistoryView extends \Exponential\View\Kernel\Content\History',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'site.ini [RunnableSettings] Implementation[<class>]=<subclass>; listeners of runnable/<kind>/before and runnable/<kind>/after in [RunnableSettings] Listeners[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends the class it replaces: Exponential\Runnable\Command, CronjobPart or ModuleView underneath' ),
            'mechanism' => 'runnable',
            'source' => 'kernel/private/classes/runnable/runnable.php',
            'tool'  => false ),

        'iniaction' => array(
            'group' => 'modules',
            'title' => 'exp:ini action or settings scope',
            'what'  => 'A word of the exp:ini command (console exp:ini <action> ...) or a place it can write settings. The kernel ships get, set, add, rem, clear, toggle, copy, where, list, scopes and actions; an extension adds its own, for example Actions[dump]=myExtIniActionDump makes "exp:ini dump" run that class, and ScopeProviders[]=myExtIniScopeProvider adds scopes such as a directory every cluster node shares.',
            'where' => 'extension/<name>/classes/<class>.php, e.g. class myExtIniActionDump extends expIniActionBase',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'ini.ini [IniCommandSettings] Actions[<name>]=<class>, ActionAliases[<alias>]=<name>, ScopeProviders[]=<class> in extension/<name>/settings/ini.ini.append.php' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'implements expIniAction (name, description, usage, run( expIniCommandContext )) or expIniScopeProvider (scopes( $root ))' ),
            'mechanism' => 'autoload',
            'source' => 'kernel/classes/ini/actions/expiniaction.php',
            'tool'  => false ),

        'declaredregistry' => array(
            'group' => 'modules',
            'title' => 'Registry declared in rad.ini',
            'what'  => 'A list of implementations that an extension reads from its own settings or from its own code, such as AI providers and tools, MCP tools or queue job types. Declared in rad.ini, it is counted and checked by the extension point survey like the kernel\'s own registries: every entry is listed, and one whose class, method, template or block is missing is shown as broken.',
            'where' => 'extension/<name>/settings/rad.ini.append.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'rad.ini [RegistrySettings] Registries[]=<key> and [Registry_<key>] with Title, Ini, Section and Entries[<variable>]=<check>, or List=<class>::<constant or method>' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Each entry passes its check: a class or interface, callable, listener, template, section:<prefix>, in:<class>::<list>, one-of:<words> or name' ),
            'mechanism' => 'registry',
            'source' => 'kernel/setup/expradsurvey.php',
            'tool'  => 'setup/radsurvey/(show)/registries' ),

        // ── Workflow, events and jobs ───────────────────────────────────────

        'contentjobtype' => array(
            'group' => 'workflow',
            'title' => 'Content job type',
            'what'  => 'A kind of large content operation that runs in the background in batches, with a progress page, cancel and resume (content/job/<id>, exp:expcontentjob). The kernel ships remove, copy, move, hide, reveal, section, state, addlocation and removelocation; an extension adds its own, for example JobTypes[republish]=myExtJobRepublish.',
            'where' => 'extension/<name>/classes/<class>.php, e.g. class myExtJobRepublish implements expContentJobType',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'content.ini [ContentJobSettings] JobTypes[<name>]=<class> in extension/<name>/settings/content.ini.append.php' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'implements expContentJobType (validate, countNodes, locks, describe, prepare, runBatch, afterBatch, finish)' ),
            'mechanism' => 'autoload',
            'source' => 'kernel/classes/contentjob/expcontentjobtype.php',
            'tool'  => false ),

        'workflowevent' => array(
            'group' => 'workflow',
            'title' => 'Workflow event type',
            'what'  => 'A step a workflow can take when something is published, moved or removed.',
            'where' => 'extension/<name>/eventtypes/event/<event>/<event>type.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'workflow.ini [EventSettings] ExtensionDirectories[] and AvailableEventTypes[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZWorkflowEventType' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezworkfloweventtype.php',
            'tool'  => 'setup/workflowevent' ),

        'trigger' => array(
            'group' => 'workflow',
            'title' => 'Trigger',
            'what'  => 'The point in an operation where a workflow is given the chance to run.',
            'where' => 'extension/<name>/settings/workflow.ini.append.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'workflow.ini, and the operation definition that declares the trigger' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings, and an operation body with a trigger in it' ),
            'mechanism' => 'ini',
            'source' => 'kernel/classes/eztrigger.php',
            'tool'  => 'setup/settingsextension' ),

        'notificationtype' => array(
            'group' => 'workflow',
            'title' => 'Notification event type',
            'what'  => 'A kind of thing people can be notified about.',
            'where' => 'extension/<name>/notification/event/<type>/<type>type.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'notification.ini [NotificationEventTypeSettings] RepositoryDirectories[] and AvailableNotificationEventTypes[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZNotificationEventType' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/notification/eznotificationeventtype.php',
            'tool'  => 'setup/handlerextension/notificationtype' ),

        'notificationhandler' => array(
            'group' => 'workflow',
            'title' => 'Notification handler',
            'what'  => 'What decides who is told, and how they are told.',
            'where' => 'extension/<name>/notification/handler/<handler>/<handler>handler.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'notification.ini [NotificationEventHandlerSettings] ExtensionDirectories[] and AvailableNotificationEventTypes[] (the kernel reads the Types variable in the Handler section too)' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZNotificationEventHandler' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/notification/eznotificationeventhandler.php',
            'tool'  => 'setup/handlerextension/notificationhandler' ),

        'cronjob' => array(
            'group' => 'workflow',
            'title' => 'Cronjob script and part',
            'what'  => 'Something that runs on its own, on a schedule, outside any request.',
            'where' => 'extension/<name>/cronjobs/<script>.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'cronjob.ini [CronjobSettings] ExtensionDirectories[] and Scripts[], or a part of its own' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A script run by runcronjobs.php, with $cli and $sys available' ),
            'mechanism' => 'directory',
            'source' => 'runcronjobs.php',
            'tool'  => 'setup/cronjobs' ),

        'cronjobpartfilter' => array(
            'group' => 'workflow',
            'title' => 'Cronjob part left out',
            'what'  => 'Something that decides whether a cronjob part runs at all, for example a stop switch while a release is deployed. runcronjobs.php asks the filter cronjob/part/run with the part, the siteaccess and the scripts before the first script starts; only true runs the part.',
            'where' => 'extension/<name>/classes/<name>listener.php',
            'register' => 'site.ini [RunnableSettings] Listeners[]=cronjob/part/run@<callback>',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A callable taking ( $run, $part, $siteaccess, $scripts, $single ) and returning true to run the part' ),
            'mechanism' => 'ini',
            'source' => 'kernel/private/classes/commands/runcronjobs.php',
            'tool'  => false ),

        'eventlistener' => array(
            'group' => 'workflow',
            'title' => 'Kernel event listener',
            'what'  => 'Something called when the kernel reaches a named point, such as a request arriving.',
            'where' => 'extension/<name>/classes/<name>listener.php',
            'register' => 'site.ini [Event] Listeners[]=<event>@<callback>',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A callable taking whatever the event passes' ),
            'mechanism' => 'ini',
            'source' => 'kernel/private/classes/ezpevent.php',
            'tool'  => 'setup/settingsextension' ),

        'filterlistener' => array(
            'group' => 'workflow',
            'title' => 'Filter event listener',
            'what'  => 'A listener of a filter event, whose return value replaces what the kernel passed: for example httpcache/store/headers, the headers an HTTP cache keeps with a page. A notify event such as package/install/drafts, after a package was installed as drafts, ignores what its listeners return.',
            'where' => 'extension/<name>/classes/<name>listener.php',
            'register' => 'site.ini [Event] Listeners[]=<filter>@<callback>',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A callable that returns the value it was given, changed or not' ),
            'mechanism' => 'filter',
            'source' => 'kernel/private/classes/ezpevent.php',
            'tool'  => 'setup/radsurvey/(show)/events' ),

        // ── Storage and infrastructure ──────────────────────────────────────

        'dbhandler' => array(
            'group' => 'storage',
            'title' => 'Database handler',
            'what'  => 'A kind of database the whole system can run on.',
            'where' => 'extension/<name>/classes/<name>db.php',
            'register' => 'site.ini [DatabaseSettings] ImplementationAlias[<alias>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZDBInterface' ),
            'mechanism' => 'handler',
            'source' => 'lib/ezdb/classes/ezdb.php',
            'tool'  => 'setup/handlerextension/dbhandler' ),

        'clusterhandler' => array(
            'group' => 'storage',
            'title' => 'Cluster file handler',
            'what'  => 'Where files live when more than one server serves the same site. Everything the kernel reads or writes under var/ goes through this, so it is the widest reaching of the storage points and the one most worth extending from eZFSFileHandler rather than from the bare interface.',
            'where' => 'extension/<name>/classes/<name>filehandler.php',
            'register' => 'file.ini [ClusteringSettings] FileHandler',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements eZClusterFileHandlerInterface, or extends eZFSFileHandler which already does' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/ezclusterfilehandler.php',
            'tool'  => 'setup/handlerextension/cluster' ),

        'dfsbackend' => array(
            'group' => 'storage',
            'title' => 'DFS backend',
            'what'  => 'Where the DFS cluster handler puts the bytes: a mounted share, an object store, anywhere reachable. The index of what exists stays in the database; this only moves file contents.',
            'where' => 'extension/<name>/classes/<name>dfsbackend.php',
            'register' => 'file.ini [eZDFSClusteringSettings] DFSBackend',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements eZDFSFileHandlerDFSBackendInterface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/classes/clusterfilehandlers/dfsbackends/ezdfsfilehandlerdfsbackendinterface.php',
            'tool'  => 'setup/handlerextension/dfsbackend' ),

        'dfsdbbackend' => array(
            'group' => 'storage',
            'title' => 'DFS database backend',
            'what'  => 'The other half of DFS: the index of which files exist, how big they are and which are being generated. It is what stops two servers building the same cache entry at once, so it is the harder half to replace.',
            'where' => 'extension/<name>/classes/<name>dfsdbbackend.php',
            'register' => 'file.ini [eZDFSClusteringSettings] DBBackend',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Follows the shape of eZDFSFileHandlerMySQLiBackend' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php',
            'tool'  => 'setup/handlerextension/dfsdbbackend' ),

        'binaryhandler' => array(
            'group' => 'storage',
            'title' => 'Binary file handler',
            'what'  => 'How an uploaded file is stored and handed back.',
            'where' => 'extension/<name>/classes/<name>binaryfilehandler.php',
            'register' => 'file.ini [BinaryFileSettings] Handler',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements the binary file handler interface' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/ezbinaryfilehandler.php',
            'tool'  => 'setup/handlerextension/binaryfile' ),

        'searchengine' => array(
            'group' => 'storage',
            'title' => 'Search engine',
            'what'  => 'What indexes content as it is published, and what answers when somebody searches.',
            'where' => 'extension/<name>/classes/<name>searchengine.php',
            'register' => 'site.ini [SearchSettings] SearchEngine',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'implements ezpSearchEngine' ),
            'mechanism' => 'handler',
            'source' => 'kernel/private/interfaces/ezpsearchengine.php',
            'tool'  => 'setup/handlerextension/search' ),

        'sessionhandler' => array(
            'group' => 'storage',
            'title' => 'Session handler',
            'what'  => 'Where sessions are kept and how they are cleaned up.',
            'where' => 'extension/<name>/classes/<name>sessionhandler.php',
            'register' => 'site.ini [Session] Handler',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends ezpSessionHandler' ),
            'mechanism' => 'handler',
            'source' => 'lib/ezsession/classes/ezsession.php',
            'tool'  => 'setup/handlerextension/session' ),

        'mailtransport' => array(
            'group' => 'storage',
            'title' => 'Mail transport',
            'what'  => 'How mail leaves the system.',
            'where' => 'extension/<name>/classes/<name>transport.php',
            'register' => 'site.ini [MailSettings] TransportAlias[<alias>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZMailTransport' ),
            'mechanism' => 'handler',
            'source' => 'lib/ezutils/classes/ezmailtransport.php',
            'tool'  => 'setup/handlerextension/mail' ),

        'staticcache' => array(
            'group' => 'storage',
            'title' => 'Static cache handler',
            'what'  => 'What writes pages to disk so the web server can serve them without php.',
            'where' => 'extension/<name>/classes/<name>staticcache.php',
            'register' => 'site.ini [ContentSettings] StaticCacheHandler',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements ezpStaticCache' ),
            'mechanism' => 'handler',
            'source' => 'kernel/setup/expstaticcacherunner.php',
            'tool'  => 'setup/handlerextension/staticcache' ),

        'imagehandler' => array(
            'group' => 'storage',
            'title' => 'Image handler and aliases',
            'what'  => 'How an image is scaled and what sizes exist.',
            'where' => 'extension/<name>/settings/image.ini.append.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'image.ini [AliasSettings] AliasList[] and a section per alias' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings, and optionally an eZImageHandler class' ),
            'mechanism' => 'ini',
            'source' => 'lib/ezimage/classes/ezimagemanager.php',
            'tool'  => 'setup/settingsextension' ),

        // ── Packaging and shop ──────────────────────────────────────────────

        'packagehandler' => array(
            'group' => 'packaging',
            'title' => 'Package handler',
            'what'  => 'A kind of thing that can be put in a package and taken out again.',
            'where' => 'extension/<name>/packagehandlers/<handler>/<handler>packagehandler.php',
            'register' => 'package.ini [PackageSettings] HandlerAlias[<alias>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZPackageHandler' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/ezpackagehandler.php',
            'tool'  => 'setup/handlerextension/packagehandler' ),

        'packagecreation' => array(
            'group' => 'packaging',
            'title' => 'Package creation handler',
            'what'  => 'The steps the admin interface walks through when a package is made.',
            'where' => 'extension/<name>/packagehandlers/<handler>/<handler>creationhandler.php',
            'register' => 'package.ini [CreationSettings] HandlerAlias[<alias>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZPackageCreationHandler' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/ezpackagecreationhandler.php',
            'tool'  => 'setup/handlerextension/packagecreation' ),

        'packageinstall' => array(
            'group' => 'packaging',
            'title' => 'Package installation handler',
            'what'  => 'What happens when a package is installed or taken back out.',
            'where' => 'extension/<name>/packagehandlers/<handler>/<handler>installhandler.php',
            'register' => 'package.ini [InstallerSettings] HandlerAlias[<alias>]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZPackageInstallationHandler' ),
            'mechanism' => 'handler',
            'source' => 'kernel/classes/ezpackageinstallationhandler.php',
            'tool'  => 'setup/handlerextension/packageinstall' ),

        'paymentgateway' => array(
            'group' => 'packaging',
            'title' => 'Payment gateway',
            'what'  => 'Takes a basket to somewhere money can be paid and brings the answer back. The shop prices, taxes and delivers a basket and stops at taking money: this is the piece that does not ship. It is called twice for one order - once to send the buyer away, once when they return - and the two visits are joined by the payment row it stores in between.',
            'where' => 'extension/<name>/paymentgateways/<alias>/classes/<alias>gateway.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'paymentgateways.ini [GatewaysSettings] AvailableGateways[] and GatewaysDirectories[], plus eZPaymentGatewayType::registerGateway() at the foot of the class file, plus a workflow with a Payment Gateway event bound to shop_confirmorder' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZRedirectGateway, or eZPaymentGateway for one that takes payment without leaving the site' ),
            'mechanism' => 'directory',
            'source' => 'kernel/shop/classes/ezredirectgateway.php',
            'tool'  => 'setup/handlerextension/paymentgateway' ),

        'paymentgatewaydirect' => array(
            'group' => 'packaging',
            'title' => 'Payment gateway, transparent',
            'what'  => 'Takes the payment without the buyer ever leaving the site: the card is exchanged for a token in the browser, and the charge is made server to server while they wait. The common shape now, and a different job from the redirect kind - one call decides the order, so there is no second visit in which to correct a wrong answer, and a timeout is a genuinely ambiguous state that has to be asked about rather than guessed at.',
            'where' => 'extension/<name>/paymentgateways/<alias>/classes/<alias>gateway.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'paymentgateways.ini [GatewaysSettings] AvailableGateways[] and GatewaysDirectories[], plus eZPaymentGatewayType::registerGateway() at the foot of the class file, plus a workflow with a Payment Gateway event bound to shop_confirmorder' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZPaymentGateway' ),
            'mechanism' => 'directory',
            'source' => 'kernel/shop/classes/ezpaymentgateway.php',
            'tool'  => 'setup/handlerextension/paymentgatewaydirect' ),

        'vathandler' => array(
            'group' => 'packaging',
            'title' => 'VAT handler',
            'what'  => 'What rate of tax applies to what, for whom.',
            'where' => 'extension/<name>/classes/<name>vathandler.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'shop.ini [VATSettings] Handler and RepositoryDirectories[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements the VAT handler interface' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezvatmanager.php',
            'tool'  => 'setup/handlerextension/vat' ),

        'shippinghandler' => array(
            'group' => 'packaging',
            'title' => 'Shipping handler',
            'what'  => 'What delivery costs, and what the options are.',
            'where' => 'extension/<name>/classes/<name>shippinghandler.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'shop.ini [ShippingSettings] Handler and RepositoryDirectories[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements the shipping handler interface' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezshippingmanager.php',
            'tool'  => 'setup/handlerextension/shipping' ),

        'basketinfo' => array(
            'group' => 'packaging',
            'title' => 'Basket info handler',
            'what'  => 'What a basket line says about itself: name, price, and what it is.',
            'where' => 'extension/<name>/classes/<name>basketinfohandler.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'shop.ini [BasketInfoSettings] Handler and RepositoryDirectories[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements the basket info handler interface' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/basketinfohandlers/ezdefaultbasketinfohandler.php',
            'tool'  => 'setup/handlerextension/basketinfo' ),

        'exchangerate' => array(
            'group' => 'packaging',
            'title' => 'Exchange rate handler',
            'what'  => 'Where the rate between two currencies comes from.',
            'where' => 'extension/<name>/classes/<name>exchangeratehandler.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'shop.ini [ExchangeRatesSettings] Handler and RepositoryDirectories[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements the exchange rate handler interface' ),
            'mechanism' => 'directory',
            'source' => 'kernel/shop/classes/exchangeratehandlers/ezexchangeratesupdatehandler.php',
            'tool'  => 'setup/handlerextension/exchangerate' ),

        // ── Users, access and language ──────────────────────────────────────

        'loginhandler' => array(
            'group' => 'access',
            'title' => 'User login handler',
            'what'  => 'Where a user is checked against when they log in - a directory, another system, anything.',
            'where' => 'extension/<name>/user/<handler>/<handler>user.php',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'site.ini [UserSettings] LoginHandler[] and ExtensionDirectory[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'extends eZUser and implements loginUser()' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/datatypes/ezuser',
            'tool'  => 'setup/handlerextension/login' ),

        'extensionroot' => array(
            'group' => 'access',
            'title' => 'Additional extension roots',
            'what'  => 'Where extensions may live, beyond extension/. A second root - extension_src/ is the usual name - separates what a project wrote from what it took from elsewhere, so ownership is readable off the directory layout rather than off a list somebody maintains. An extension of the same name in a later root shadows the one before it, which is how a vendor package is forked without being edited.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'settings/override/site.ini.append.php, and the root directory itself' ),
            'register' => 'site.ini [ExtensionSettings] AdditionalExtensionDirectories[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings only. Every consumer goes through eZExtension::extensionPath() and expandedPathList(), so nothing needs changing to see a new root' ),
            'mechanism' => 'ini',
            'source' => 'lib/ezutils/classes/ezextension.php',
            'tool'  => 'setup/settingsextension' ),

        'extensionrootfilter' => array(
            'group' => 'access',
            'title' => 'Extension root filter',
            'what'  => 'The last word on which roots are searched, in code rather than in settings. Redefining it is how a root is worked out at runtime - from an environment variable, from which machine this is, from what a deployment put on disk - rather than written into an ini that has to differ per installation.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'A kernel override of lib/ezutils/classes/ezextension.php' ),
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'Nothing registers it: the kernel calls eZExtension::filterExtensionRootDirectories() and uses what comes back' ),
            'contract' => 'static filterExtensionRootDirectories( array $roots ) : array',
            'mechanism' => 'override',
            'source' => 'lib/ezutils/classes/ezextension.php',
            'tool'  => 'setup/kerneloverride' ),

        'siteextension' => array(
            'group' => 'access',
            'title' => 'Site extension',
            'what'  => 'One extension carrying a whole site: its design, its siteaccesses, its grouped settings overrides, its modules and its code. What makes this possible rather than merely tidy is that an extension can now hold settings/siteaccess/<name>/ of its own, so the siteaccess travels with the thing that defines it instead of living in settings/ on one machine.',
            'where' => 'extension/<name>/{design,settings/siteaccess/<sa>,modules,classes,autoloads}/',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'site.ini [ExtensionSettings] ActiveExtensions[] and ActiveAccessExtensions[], plus AdditionalExtensionDirectories[] when it lives outside extension/' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'No class: a directory laid out the way the kernel looks' ),
            'mechanism' => 'directory',
            'source' => 'doc/eng-us/bc/6.0/AdditionalExtensionDirectories.md',
            'tool'  => 'setup/settingsextension' ),

        'iconextension' => array(
            'group' => 'templates',
            'title' => 'Icon theme in an extension',
            'what'  => 'A set of icons an extension brings with it, searched before the ones that ship. The whole chain falls back: the current theme, then any additional themes, then the standard one; and within each, extension directories before share/icons. A missing icon takes the theme default rather than drawing a broken image.',
            'where' => 'extension/<name>/icons/<theme>/',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'icon.ini [ExtensionSettings] IconExtensions[], and [IconSettings] Theme or AdditionalThemeList[]' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Image files named after what they illustrate. Served as static files, so no php runs per image' ),
            'mechanism' => 'ini',
            'source' => 'kernel/common/ezwordtoimageoperator.php',
            'tool'  => 'setup/settingsextension' ),

        'inicache' => array(
            'group' => 'storage',
            'title' => 'Compiled settings and view cache in Redis',
            'what'  => 'Two places the kernel will hand its caches to Redis or Valkey if something answers for them: the compiled ini cache, and the content view cache. Neither is an ini setting - the kernel asks whether a class exists and uses it if it does, so an installation without the extension behaves exactly as before.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'A class named sevenxValkeyINICache or sevenxValkeyCacheBlock, anywhere the autoloader can see it' ),
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'Nothing registers them: class_exists() decides' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'instance(), then get() and put() for the block cache; instance() and the compiled file interface for the ini cache' ),
            'mechanism' => 'handler',
            'source' => 'lib/ezutils/classes/ezini.php',
            'tool'  => 'setup/handlerextension/inicache' ),

        'debugbarpanel' => array(
            'group' => 'storage',
            'title' => 'Debug bar panel',
            'what'  => 'A tab of the Exp Debug bar from an extension, after Memory, with an optional chip in the summary and data in the page\'s JSON: what the extension knows about the page, such as the layout it was built from. The panel decides who may see it, since the bar also shows to anonymous visitors by IP.',
            'where' => 'extension/<name>/classes/<name>debugbarpanel.php',
            'register' => 'debugbar.ini [DebugBarSettings] Panels[]=<id> and [Panel_<id>] Class=<class>',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'implements expDebugBarPanelInterface: visible(), title(), chip(), html() and data()' ),
            'mechanism' => 'ini',
            'source' => 'lib/ezutils/classes/expdebugbarreport.php',
            'tool'  => false ),

        'inisave' => array(
            'group' => 'access',
            'title' => 'Writing settings from code',
            'what'  => 'Changing an ini file from php rather than by hand: what the settings editor in the admin does, and what an installer or an upgrade script needs. Since 6.0 a direct access write keeps the comments and the ordering of the file it edits rather than rewriting it as bare key and value, so a generated change can be read afterwards by whoever has to maintain it.',
            'where' => ezpI18n::tr( 'design/admin/setup/rad', 'Any script or module view' ),
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'Nothing to register: eZINI with directAccess true, then setVariable() and save()' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'setVariable( $section, $name, $value ) then save(); the file keeps its comments' ),
            'mechanism' => 'file',
            'source' => 'lib/ezutils/classes/ezini.php',
            'tool'  => 'setup/settingsextension' ),

        'accessextension' => array(
            'group' => 'access',
            'title' => 'Siteaccess settings extension',
            'what'  => 'Settings that apply to one siteaccess only, kept with the extension rather than in settings/.',
            'where' => 'extension/<name>/settings/siteaccess/<siteaccess>/',
            'register' => 'site.ini [ExtensionSettings] ActiveAccessExtensions[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Settings only' ),
            'mechanism' => 'ini',
            'source' => 'lib/ezutils/classes/ezini.php',
            'tool'  => 'setup/settingsextension' ),

        'translation' => array(
            'group' => 'access',
            'title' => 'Translation',
            'what'  => 'The words the interface uses, in another language.',
            'where' => 'extension/<name>/translations/<locale>/translation.ts',
            'register' => ezpI18n::tr( 'design/admin/setup/rad', 'i18n.ini, and the locale being available' ),
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'A ts file of contexts and messages' ),
            'mechanism' => 'file',
            'source' => 'lib/ezi18n/classes/eztranslationcache.php',
            'tool'  => 'setup/contentextension' ),

        'rssimporthandler' => array(
            'group' => 'access',
            'title' => 'RSS import handler',
            'what'  => 'What an imported feed item becomes once it has been fetched.',
            'where' => 'extension/<name>/rss/ezrssimporthandler.php',
            'register' => 'site.ini [RSSSettings] ActiveExtensions[]',
            'contract' => ezpI18n::tr( 'design/admin/setup/rad', 'Implements the RSS import handler interface' ),
            'mechanism' => 'directory',
            'source' => 'kernel/classes/ezrssimport.php',
            'tool'  => 'rss/list' ),

        );
    }

    /**
     * The points of one group, in the order they are declared.
     *
     * @param string $group
     * @return array
     */
    public static function pointsOf( $group )
    {
        $points = array();
        foreach ( self::points() as $key => $point )
            if ( $point['group'] === $group )
                $points[$key] = $point;

        return $points;
    }

    /**
     * How many points have a tool, and how many there are.
     *
     * @return array covered, total
     */
    public static function coverage()
    {
        $covered = 0;
        $points  = self::points();

        foreach ( $points as $point )
            if ( $point['tool'] !== false )
                $covered++;

        return array( 'covered' => $covered, 'total' => count( $points ) );
    }

    /**
     * The ways the list can be narrowed.
     *
     * @return array key => label
     */
    public static function filters()
    {
        return array( 'all'   => 'Everything',
                      'tools' => 'With a tool',
                      'docs'  => 'Documentation only' );
    }

    /**
     * The filter to apply, from what the address asked for.
     *
     * Anything that is not one of the three is everything, because a list that
     * silently shows nothing because of a typo is worse than one that ignores it.
     *
     * @param mixed $show
     * @return string
     */
    public static function filter( $show )
    {
        $filters = self::filters();

        return is_string( $show ) && isset( $filters[$show] ) ? $show : 'all';
    }

    /**
     * How many points each filter would show.
     *
     * @return array key => count
     */
    public static function filterCounts()
    {
        $coverage = self::coverage();

        return array( 'all'   => $coverage['total'],
                      'tools' => $coverage['covered'],
                      'docs'  => $coverage['total'] - $coverage['covered'] );
    }

    /**
     * Whether one point belongs in a filtered list.
     *
     * @param array $point
     * @param string $filter
     * @return bool
     */
    public static function matches( array $point, $filter )
    {
        switch ( $filter )
        {
            case 'tools': return $point['tool'] !== false;
            case 'docs':  return $point['tool'] === false;
        }

        return true;
    }
}
}

