# Extension points

Read this page if you extend Exponential with your own code and want to know where each kind of extension plugs in,
which INI line registers it, and which tool in **Setup > RAD** helps you build it. Exponential is extended in a
handful of ways that repeat: a class in a directory the kernel scans, a class named by an INI setting, a file in a
place found by convention, or a template in a design. Which of those applies, and which INI line registers it, used
to be discoverable only by reading the kernel.

<!-- generated: exp:rad:survey numbers (start) -->

## Extension points in numbers

**7,405 extension points** in a fresh default installation of Exponential 6.0.15, measured 30 December 2026 (siteaccess `admin`, database SQLite).
The total is the sum of the groups below. Each entry belongs to one group and is added once; a group that only repeats entries of another one is not added.

| Group | Number |
| --- | --- |
| settings that name a class | 1,454 |
| places the kernel looks | 331 |
| interfaces and abstract classes | 151 |
| module views | 677 |
| policy limitations | 182 |
| template operators and functions | 517 |
| events | 68 |
| template overrides | 127 |
| kernel classes replaced | 0 |
| commands, cronjob parts and views as classes | 784 |
| registry entries that name no class | 3,114 |
| **Total** | **7,405** |

Of these ways to extend the system, **81 are explained one by one** in [Extension points](rad-extension-points.md) and on **Setup > RAD**; **74 have a tool** that writes the code.

Every installation has its own numbers: each extension brings settings, views and templates. The page of each installation counts them live. Read yours with `./console exp:rad:survey` or on **Setup > RAD** (`/setup/rad`) in the administration.

The same numbers for programs and AI assistants: [`share/extension-points.json`](https://raw.githubusercontent.com/se7enxweb/exponential/main/share/extension-points.json).

Also counted, **not added to the total**:

| Figure | Number |
| --- | --- |
| ini files read | 632 |
| settings whose value is an alias, inside the settings that name a class | 132 |
| settings whose value looks like a class and is not one, inside the settings that name a class | 2 |
| interfaces and abstract classes something implements, inside the interfaces and abstract classes | 114 |
| modules | 96 |
| policy functions | 331 |
| template operators, inside the template operators and functions | 467 |
| template functions, inside the template operators and functions | 50 |
| commands, inside the commands, cronjob parts and views as classes | 231 |
| cronjob parts, inside the commands, cronjob parts and views as classes | 54 |
| views, inside the commands, cronjob parts and views as classes | 499 |
| actions of exp:ini, inside the settings that name a class | 13 |
| scope providers of exp:ini, inside the settings that name a class | 2 |
| content job types, inside the settings that name a class | 18 |
| entries of all registries: in the total as settings or as registry entries, or only listed | 3,592 |
| registries declared in rad.ini | 37 |
| sources that declare registries (the kernel and extensions) | 5 |
| entries of the registries declared in rad.ini, inside the entries of all registries | 2,225 |
| registry entries waiting for an extension that is not active | 8 |
| registry entries that cannot work | 0 |

<!-- generated: exp:rad:survey numbers (end) -->

## In short

| | |
|---|---|
| What changed | `kernel/setup/expradcatalogue.php` (`expRADCatalogue::points()`) lists every extension point, and **Setup > RAD** is drawn from it. `exp:rad:survey` counts everything that can be extended and keeps the numbers above true. |
| Who is affected | Nobody is forced to change. Extension developers get one place to look. |
| How to check | Open **Setup > RAD** (`/setup/rad`) in the admin. |
| How to fix | Nothing to fix. Prefer a registered mechanism over a kernel class override (see **override** below). |

Every entry was checked against the source; the *Kernel* column names the file the mechanism lives in.

## How things are registered

- **directory** — A class in a directory the kernel scans. The directory is named by a RepositoryDirectories setting, and the class is found by its file name.
- **handler** — A class named by an ini setting and loaded through eZExtension::getHandlerClass. The setting gives an alias, the alias gives the class.
- **autoload** — A class reached through the extension autoload path, registered once in an ini and then available everywhere.
- **file** — A file in a place the kernel looks by name. Nothing registers it; being there is the registration.
- **design** — A template in a design, found through the design chain rather than by being named anywhere.
- **ini** — Settings only. Nothing is written but ini, and the behavior changes.
- **override** — A kernel class replaced by one of your own through the override autoload path. The heaviest of these mechanisms and the last resort: nothing registers the replacement by name, so two extensions replacing the same class is a fight neither of them knows it is in.
- **registry** — An entry of a registry that rad.ini declares: the kernel or an extension says which ini blocks, or which class list, hold the entries and what each must be, and the extension point survey counts and checks every entry without the kernel naming the extension.
- **filter** — A listener of a filter event in site.ini [Event] Listeners[]. The kernel passes a value and goes on with what the listener returns, so a listener that forgets to return it destroys the value.

## Content

What content is made of, and how it is edited and stored.

### Datatype  
*Tool:* `/setup/datatype`

A kind of value a content class attribute can hold, with its own editing, validation, storage and display.

| | |
|---|---|
| Code | `extension/<name>/datatypes/<datatype>/<datatype>type.php` |
| Registered by | content.ini [DataTypeSettings] ExtensionDirectories[] and AvailableDataTypes[], plus design.ini [ExtensionSettings] DesignExtensions[] or it draws nothing |
| Contract | `extends eZDataType` |
| Mechanism | directory |
| Kernel | `kernel/classes/ezdatatype.php` |

### Content class  
*Tool:* `/setup/contentextension`

A type of content: its attributes, their datatypes, and how an instance of it is named.

| | |
|---|---|
| Code | `extension/<name>/share/package/<name>/ezcontentclass/` |
| Registered by | Installed as a package, or created in the admin interface and exported. |
| Contract | `eZContentClass definition, as a class package` |
| Mechanism | file |
| Kernel | `kernel/classes/ezcontentclass.php` |

### XML custom tag (library tag)  
*Tool:* `/setup/contentextension`

A tag authors can use in rich text. A section with a Label makes it a library tag: typed and validated attributes, nesting rules, an English id with aliases for old ids, a template for every output on the shared base templates, schema.org and search index declarations, and switched on per site, class attribute or role. The wizard writes it with expCustomTagScaffold, the generator the console scaffold shares.

| | |
|---|---|
| Code | `extension/<name>/design/<design>/templates/content/datatype/view/ezxmltags/<tag>.tpl` |
| Registered by | content.ini [CustomTagSettings] AvailableCustomTags[] and a [<tag>] section with Label, AttributeType[], Contains and the rest of the library keys |
| Contract | `A template reading $customtag (escaped by default), plus ini describing the tag` |
| Mechanism | design |
| Kernel | `kernel/classes/customtags/expcustomtagregistry.php` |

### Custom tag output template  
*Tool:* `/setup/contentextension`

The form of a library tag in one output other than the web page: e-mail (static, for newsletters), print, feed or api. Listed in the tag's Outputs[]; without one, an interactive tag falls back to the shared static template.

| | |
|---|---|
| Code | `extension/<name>/design/<design>/templates/content/datatype/view/ezxmltags/<output>/<tag>.tpl` |
| Registered by | content.ini [<tag>] Outputs[]=email\|print\|feed\|api |
| Contract | `A template reading $customtag and $content; static outputs use no script and no style sheet` |
| Mechanism | design |
| Kernel | `kernel/classes/customtags/expcustomtagrenderer.php` |

### Custom tag shared base template  
*Tool:* `/setup/designextension`

The templates library tags are built on: the consent facade of third-party tags and the static fallback of interactive tags in e-mail and print. A design replaces one to change every tag that uses it.

| | |
|---|---|
| Code | `extension/<name>/design/<design>/templates/content/datatype/view/ezxmltags/customtag/consent.tpl and fallback.tpl` |
| Registered by | Nothing: a design that has the template replaces the standard one |
| Contract | `A template reading $customtag and $content` |
| Mechanism | design |
| Kernel | `design/standard/templates/content/datatype/view/ezxmltags/customtag/consent.tpl` |

### Custom tag alias  
*Tool:* `/setup/contentextension`

An old or translated tag id that keeps rendering through a library tag, with its old attribute names mapped to the new ones. Stored content is never rewritten; a site that still defines the old id keeps its own tag.

| | |
|---|---|
| Code | `extension/<name>/settings/content.ini.append.php` |
| Registered by | content.ini [<tag>] Aliases[]=<old id> and AttributeAliases[<old attribute>]=<attribute> |
| Contract | `Settings only` |
| Mechanism | ini |
| Kernel | `kernel/classes/customtags/expcustomtagcompiler.php` |

### Custom tag enabling and policies  
*Tool:* `/setup/settingsextension`

Which library tags editors are offered for new content: the curated default set, all or none, more or fewer per siteaccess, a list per class attribute, and the role policies customtag/use and customtag/trusted (raw HTML). Stored tags always render.

| | |
|---|---|
| Code | `settings/siteaccess/<siteaccess>/content.ini.append.php or extension/<name>/settings/content.ini.append.php` |
| Registered by | content.ini [CustomTagSettings] LibraryTagSet, EnabledLibraryTags[], DisabledLibraryTags[], ClassAttributeLibraryTags[], LibraryRolePolicy; [<tag>] InDefaultSet, Trusted |
| Contract | `Settings and role policies` |
| Mechanism | ini |
| Kernel | `kernel/customtag/module.php` |

### Custom tag consent facade kind  
*Tool:* none, written by hand

A kind of third-party content (video, maps, posts) a library tag shows behind the consent facade: the page loads nothing from the provider until the reader chooses to, and only from allowed hosts.

| | |
|---|---|
| Code | `extension/<name>/classes/<class>.php` |
| Registered by | content.ini [CustomTagSettings] ConsentHandlers[<kind>]=<class> and ConsentFrameHosts[]; a tag uses it with Consent=<kind> |
| Contract | `implements expCustomTagConsentHandler` |
| Mechanism | autoload |
| Kernel | `kernel/classes/customtags/expcustomtagconsenthandler.php` |

### Custom tag schema.org and search mapping  
*Tool:* `/setup/contentextension`

What a library tag tells search engines and the search index: a schema.org JSON-LD type with properties taken from its attributes, its text or its consent facade, and the attributes the search index gets.

| | |
|---|---|
| Code | `extension/<name>/settings/content.ini.append.php` |
| Registered by | content.ini [<tag>] SchemaType, SchemaProperty[<property>]=<attribute>\|@content\|@link\|@frame, SearchText[] |
| Contract | `Settings only` |
| Mechanism | ini |
| Kernel | `kernel/classes/customtags/expcustomtagrenderer.php` |

### Custom tag script module  
*Tool:* `/setup/contentextension`

The vanilla JavaScript of an interactive library tag (no jQuery), linked as a module through the ezjscore packer only on pages that render the tag. The tag should work without it where it can.

| | |
|---|---|
| Code | `extension/<name>/design/<design>/javascript/customtags/<tag>.js` |
| Registered by | content.ini [<tag>] Interactive=true and JavaScript[]=customtags/<tag>.js |
| Contract | `A script that runs once per page and finds its tags by data-exp-tag` |
| Mechanism | design |
| Kernel | `kernel/classes/customtags/expcustomtagassets.php` |

### XML text input handler  
*Tool:* `/setup/handlerextension/xmlinput`

What turns what an author typed into the xml a rich text attribute stores.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>xmlinput.php` |
| Registered by | ezxml.ini [InputSettings] HandlerClass |
| Contract | `extends eZXMLInputHandler` |
| Mechanism | handler |
| Kernel | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |

### XML text output handler  
*Tool:* `/setup/handlerextension/xmloutput`

What turns stored rich text into what a visitor sees.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>xmloutput.php` |
| Registered by | ezxml.ini [OutputSettings] HandlerClass |
| Contract | `extends eZXMLOutputHandler` |
| Mechanism | handler |
| Kernel | `kernel/classes/datatypes/ezxmltext/ezxmltext.php` |

### Information collection behavior  
*Tool:* `/setup/settingsextension`

What happens when a visitor fills in a form built out of content: what the submission is called, whether it is kept, whether it is emailed, and what the visitor is shown afterwards. Matched per content class, so a poll and a contact form built the same way behave differently.

| | |
|---|---|
| Code | `settings/override/collect.ini.append.php, and templates under content/collectedinfo/` |
| Registered by | collect.ini [InfoSettings] TypeList[<class>], [EmailSettings] SendEmailList[<class>], [CollectionSettings] CollectAnonymousDataList[<class>], [DisplaySettings] DisplayList[<class>] |
| Contract | `No class to write: a setting per content class, and a template per type` |
| Mechanism | ini |
| Kernel | `kernel/classes/ezinformationcollection.php` |

### View cache clearing rules  
*Tool:* `/setup/settingsextension`

Which other pages have to be rebuilt when one object is published. The default clears the object, its parents and what relates to it; a group named after a content class identifier says what else - a listing that has to change when a comment is posted, an object somewhere else entirely.

| | |
|---|---|
| Code | `settings/override/viewcache.ini.append.php` |
| Registered by | viewcache.ini [ViewCacheSettings] SmartCacheClear=enabled, then a [<class_identifier>] group with ClearCacheMethod[], DependentClassIdentifier[] and AdditionalObjectIDs[] |
| Contract | `No class to write: a group per content class identifier` |
| Mechanism | ini |
| Kernel | `kernel/classes/ezcontentcachemanager.php` |

### Asynchronous publishing filter  
*Tool:* `/setup/handlerextension/publishfilter`

Decides whether a version is published in the request or handed to the queue. Publishing a large object blocks whoever pressed the button; a queue that takes everything makes small edits feel broken. This is where that line is drawn.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>publishfilter.php` |
| Registered by | content.ini [PublishingSettings] AsynchronousPublishingFilters[] |
| Contract | `Implements ezpAsynchronousPublishingFilterInterface: one accept() method` |
| Mechanism | handler |
| Kernel | `kernel/private/interfaces/asynchronouspublishingfilter.php` |

## Templates and design

What a template can call, and what a design can replace.

### Template operator  
*Tool:* `/setup/templateoperator`

Something a template can pipe a value through: {$value|my_operator()}. One class may answer to many names, and what it promises the compiler decides whether it runs once at compile time or on every request for ever.

| | |
|---|---|
| Code | `extension/<name>/autoloads/<name>operators.php` |
| Registered by | site.ini [TemplateSettings] ExtensionAutoloadPath[], through $eZTemplateOperatorArray in autoloads/eztemplateautoload.php - not an ini naming the class |
| Contract | `operatorList(), namedParameterList(), operatorTemplateHints() and modify()` |
| Mechanism | autoload |
| Kernel | `lib/eztemplate/classes/eztemplate.php` |

### Template fetch function  
*Tool:* `/setup/templateoperator`

Something a template can ask a module for: fetch( 'module', 'thing', hash( ... ) ).

| | |
|---|---|
| Code | `extension/<name>/modules/<module>/function_definition.php` |
| Registered by | Being in the module directory is the registration. |
| Contract | `A $FunctionList naming a class and method per function` |
| Mechanism | file |
| Kernel | `lib/ezutils/classes/ezfunctionhandler.php` |

### Attribute operator  
*Tool:* `/setup/handlerextension/attributeoperator`

An operator that applies to a content attribute of a particular datatype.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>attributeoperator.php` |
| Registered by | template.ini [AttributeOperator] OutputFormatter[<format>] |
| Contract | `Implements ezpAttributeOperatorFormatterInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/eztemplate/ezpattributeoperatorformatterinterface.php` |

### Template function  
*Tool:* `/setup/templateoperator`

Something a template calls rather than pipes through: {my_function arg=1}, optionally with a body it may draw none, one or many times. How {section} and {foreach} are built.

| | |
|---|---|
| Code | `extension/<name>/autoloads/<name>functions.php` |
| Registered by | site.ini [TemplateSettings] ExtensionAutoloadPath[], through $eZTemplateFunctionArray in autoloads/eztemplateautoload.php |
| Contract | `functionList(), attributeList(), hasChildren() and process()` |
| Mechanism | autoload |
| Kernel | `lib/eztemplate/classes/eztemplatesectionfunction.php` |

### Fetch alias  
*Tool:* `/setup/templateoperator`

A name for a fetch that is written out in full somewhere else, so templates can be short.

| | |
|---|---|
| Code | `extension/<name>/settings/fetchalias.ini.append.php` |
| Registered by | fetchalias.ini, one section per alias |
| Contract | `Settings only` |
| Mechanism | ini |
| Kernel | `settings/fetchalias.ini` |

### Design extension  
*Tool:* `/setup/designextension`

The templates, stylesheets and images a site is drawn with.

| | |
|---|---|
| Code | `extension/<name>/design/<name>/` |
| Registered by | design.ini [ExtensionSettings] DesignExtensions[] |
| Contract | `Templates, found through the design chain` |
| Mechanism | design |
| Kernel | `kernel/common/eztemplatedesignresource.php` |

### Template override set  
*Tool:* `/setup/designextension`

A template used in place of another, for the content it matches and nothing else.

| | |
|---|---|
| Code | `extension/<name>/design/<design>/override/templates/` |
| Registered by | override.ini, one section per override |
| Contract | `Source, MatchFile, Subdir and Match lines` |
| Mechanism | design |
| Kernel | `kernel/common/eztemplatedesignresource.php` |

### Icon theme in an extension  
*Tool:* `/setup/settingsextension`

A set of icons an extension brings with it, searched before the ones that ship. The whole chain falls back: the current theme, then any additional themes, then the standard one; and within each, extension directories before share/icons. A missing icon takes the theme default rather than drawing a broken image.

| | |
|---|---|
| Code | `extension/<name>/icons/<theme>/` |
| Registered by | icon.ini [ExtensionSettings] IconExtensions[], and [IconSettings] Theme or AdditionalThemeList[] |
| Contract | `Image files named after what they illustrate. Served as static files, so no php runs per image` |
| Mechanism | ini |
| Kernel | `kernel/common/ezwordtoimageoperator.php` |

## Modules and views

Addresses the site answers on, and who may reach them.

### Module over existing tables  
*Tool:* `/setup/moduleextension`

Administration and a template API for tables that already exist, here or on another database.

| | |
|---|---|
| Code | `extension/<name>/modules/<module>/ and classes/` |
| Registered by | module.ini [ModuleSettings] ExtensionRepositories[] and ModuleList[] |
| Contract | `eZPersistentObject, or a class with the same methods` |
| Mechanism | directory |
| Kernel | `kernel/classes/ezpersistentobject.php` |

### Module  
*Tool:* `/setup/modulewizard`

A new address the site answers on, with its own views and its own policies.

| | |
|---|---|
| Code | `extension/<name>/modules/<module>/module.php` |
| Registered by | module.ini [ModuleSettings] ExtensionRepositories[] and ModuleList[] |
| Contract | `$Module, $ViewList and $FunctionList` |
| Mechanism | directory |
| Kernel | `lib/ezutils/classes/ezmodule.php` |

### View for an existing module  
*Tool:* `/setup/modulewizard`

One more thing an existing module can be asked to do.

| | |
|---|---|
| Code | `extension/<name>/modules/<module>/<view>.php` |
| Registered by | The module's own module.php, extended by the extension |
| Contract | `A script setting $Result` |
| Mechanism | file |
| Kernel | `lib/ezutils/classes/ezmodule.php` |

### Policy function and limitation  
*Tool:* `/setup/modulewizard`

A thing a role can be granted, and what it can be narrowed by.

| | |
|---|---|
| Code | `extension/<name>/modules/<module>/function_definition.php` |
| Registered by | The $FunctionList of the module |
| Contract | `Names, and a limitation description per function` |
| Mechanism | file |
| Kernel | `kernel/classes/ezrole.php` |

### Content policy limitation  
*Tool:* `/setup/settingsextension` (choose the event module/functionlist: it writes the listener and a working handler)

A limitation of your own for a content function such as content/read, next to Class, Section and Subtree: an extension adds it to the function, and its handler decides for objects, nodes and versions and gives the SQL condition of list and tree fetches. Without a handler the limitation denies everywhere. See [Content policy limitations of extensions](../../features/6.0/content-limitation-handlers.md).

| | |
|---|---|
| Code | `extension/<name>/classes/<class>.php, e.g. class myExtLimitationHandler implements ezpContentLimitationHandler; the settings extension wizard writes a working one (MaxDepth) with a listener of module/functionlist` |
| Registered by | site.ini [RoleSettings] LimitationHandlers[<limitation>]=<class>; the limitation added to a function through the filter module/functionlist ([Event] Listeners[]) |
| Contract | `implements ezpContentLimitationHandler (checkAccess() for objects, nodes and versions, permissionSQL() for fetches); ezpContentLimitationSolrHandler adds solrFilter() for searches that filter by the policies themselves (exp_find)` |
| Mechanism | handler |
| Kernel | `kernel/private/classes/ezpcontentlimitation.php` |

### REST provider  
*Tool:* `/setup/handlerextension/restprovider`

A set of addresses answering outside the template system, for something else to call.

| | |
|---|---|
| Code | `extension/<name>/classes/rest/<name>provider.php` |
| Registered by | rest.ini, through the rest provider registry |
| Contract | `Implements ezpRestProviderInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/rest_provider.php` |

### REST route filter  
*Tool:* `/setup/handlerextension/restroutefilter`

Something that inspects or changes a REST request before it is routed.

| | |
|---|---|
| Code | `extension/<name>/classes/rest/<name>routefilter.php` |
| Registered by | rest.ini [RouteSettings] RouteSettingImpl |
| Contract | `Extends ezpRestRouteFilterInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/interfaces/route_filter.php` |

### Server-side ajax function  
*Tool:* `/setup/handlerextension/ajaxfunction`

Something the browser can call and get json back from, without a page.

| | |
|---|---|
| Code | `extension/<name>/classes/ezjscserverfunctions<name>.php` |
| Registered by | ezjscore.ini [ezjscServer] FunctionList[] |
| Contract | `Static methods taking an argument list` |
| Mechanism | handler |
| Kernel | `extension/ezjscore` |

### Registry declared in rad.ini  
*Tool:* `/setup/radsurvey/(show)/registries`

A list of implementations that an extension reads from its own settings or from its own code, such as AI providers
and tools, MCP tools or queue job types. Declared in rad.ini, it is counted and checked by the extension point survey
like the kernel's own registries: every entry is listed, and one whose class, method, template or block is missing is
shown as broken. How to declare one: [The extension surface](rad-extension-surface.md#registries-declared-in-radini).

| | |
|---|---|
| Code | `extension/<name>/settings/rad.ini.append.php` |
| Registered by | rad.ini [RegistrySettings] Registries[]=<key> and [Registry_<key>] with Title, Ini, Section and Entries[<variable>]=<check>, or List=<class>::<constant or method> |
| Contract | `Each entry passes its check: a class or interface, callable, listener, template, section:<prefix>, in:<class>::<list>, one-of:<words> or name` |
| Mechanism | registry |
| Kernel | `kernel/setup/expradsurvey.php` |

## Workflow, events and jobs

What happens when something is published, and what runs on its own.

### Workflow event type  
*Tool:* `/setup/workflowevent`

A step a workflow can take when something is published, moved or removed.

| | |
|---|---|
| Code | `extension/<name>/eventtypes/event/<event>/<event>type.php` |
| Registered by | workflow.ini [EventSettings] ExtensionDirectories[] and AvailableEventTypes[] |
| Contract | `extends eZWorkflowEventType` |
| Mechanism | directory |
| Kernel | `kernel/classes/ezworkfloweventtype.php` |

### Trigger  
*Tool:* `/setup/settingsextension`

The point in an operation where a workflow is given the chance to run.

| | |
|---|---|
| Code | `extension/<name>/settings/workflow.ini.append.php` |
| Registered by | workflow.ini, and the operation definition that declares the trigger |
| Contract | `Settings, and an operation body with a trigger in it` |
| Mechanism | ini |
| Kernel | `kernel/classes/eztrigger.php` |

### Notification event type  
*Tool:* `/setup/handlerextension/notificationtype`

A kind of thing people can be notified about.

| | |
|---|---|
| Code | `extension/<name>/notification/event/<type>/<type>type.php` |
| Registered by | notification.ini [NotificationEventTypeSettings] RepositoryDirectories[] and AvailableNotificationEventTypes[] |
| Contract | `extends eZNotificationEventType` |
| Mechanism | directory |
| Kernel | `kernel/classes/notification/eznotificationeventtype.php` |

### Notification handler  
*Tool:* `/setup/handlerextension/notificationhandler`

What decides who is told, and how they are told.

| | |
|---|---|
| Code | `extension/<name>/notification/handler/<handler>/<handler>handler.php` |
| Registered by | notification.ini [NotificationEventHandlerSettings] ExtensionDirectories[] and AvailableNotificationEventTypes[] (the kernel reads the Types variable in the Handler section too) |
| Contract | `extends eZNotificationEventHandler` |
| Mechanism | directory |
| Kernel | `kernel/classes/notification/eznotificationeventhandler.php` |

### Cronjob script and part  
*Tool:* `/setup/cronjobs`

Something that runs on its own, on a schedule, outside any request.

| | |
|---|---|
| Code | `extension/<name>/cronjobs/<script>.php` |
| Registered by | cronjob.ini [CronjobSettings] ExtensionDirectories[] and Scripts[], or a part of its own |
| Contract | `A script run by runcronjobs.php, with $cli and $sys available` |
| Mechanism | directory |
| Kernel | `runcronjobs.php` |

### Cronjob part left out  
*Tool:* none (the settings extension wizard writes `[Event] Listeners[]`, which the command line does not read)

Something that decides whether a cronjob part runs at all, for example a stop switch while a release is deployed.
runcronjobs.php asks the filter cronjob/part/run with the part, the siteaccess and the scripts before the first
script starts; only true runs the part. Guide: [Leaving out a cronjob part](../../features/6.0/cronjob-part-filter.md).

| | |
|---|---|
| Code | `extension/<name>/classes/<name>listener.php` |
| Registered by | site.ini [RunnableSettings] Listeners[]=cronjob/part/run@<callback> |
| Contract | `A callable taking ( $run, $part, $siteaccess, $scripts, $single ) and returning true to run the part` |
| Mechanism | ini |
| Kernel | `kernel/private/classes/commands/runcronjobs.php` |

### Kernel event listener  
*Tool:* `/setup/settingsextension`

Something called when the kernel reaches a named point, such as a request arriving.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>listener.php` |
| Registered by | site.ini [Event] Listeners[]=<event>@<callback> |
| Contract | `A callable taking whatever the event passes` |
| Mechanism | ini |
| Kernel | `kernel/private/classes/ezpevent.php` |

### Filter event listener  
*Tool:* `/setup/radsurvey/(show)/events`

A listener of a filter event, whose return value replaces what the kernel passed: for example
`httpcache/store/headers`, the headers an HTTP cache keeps with a page. A notify event such as
`package/install/drafts`, after a package was installed as drafts, ignores what its listeners return.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>listener.php` |
| Registered by | site.ini [Event] Listeners[]=<filter>@<callback> |
| Contract | `A callable that returns the value it was given, changed or not` |
| Mechanism | filter |
| Kernel | `kernel/private/classes/ezpevent.php` |

## Storage and infrastructure

Where things are kept, and how they get there.

### Database handler  
*Tool:* `/setup/handlerextension/dbhandler`

A kind of database the whole system can run on.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>db.php` |
| Registered by | site.ini [DatabaseSettings] ImplementationAlias[<alias>] |
| Contract | `extends eZDBInterface` |
| Mechanism | handler |
| Kernel | `lib/ezdb/classes/ezdb.php` |

### Cluster file handler  
*Tool:* `/setup/handlerextension/cluster`

Where files live when more than one server serves the same site. Everything the kernel reads or writes under var/ goes through this, so it is the widest reaching of the storage points and the one most worth extending from eZFSFileHandler rather than from the bare interface.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>filehandler.php` |
| Registered by | file.ini [ClusteringSettings] FileHandler |
| Contract | `Implements eZClusterFileHandlerInterface, or extends eZFSFileHandler which already does` |
| Mechanism | handler |
| Kernel | `kernel/classes/ezclusterfilehandler.php` |

### DFS backend  
*Tool:* `/setup/handlerextension/dfsbackend`

Where the DFS cluster handler puts the bytes: a mounted share, an object store, anywhere reachable. The index of what exists stays in the database; this only moves file contents.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>dfsbackend.php` |
| Registered by | file.ini [eZDFSClusteringSettings] DFSBackend |
| Contract | `Implements eZDFSFileHandlerDFSBackendInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/classes/clusterfilehandlers/dfsbackends/ezdfsfilehandlerdfsbackendinterface.php` |

### DFS database backend  
*Tool:* `/setup/handlerextension/dfsdbbackend`

The other half of DFS: the index of which files exist, how big they are and which are being generated. It is what stops two servers building the same cache entry at once, so it is the harder half to replace.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>dfsdbbackend.php` |
| Registered by | file.ini [eZDFSClusteringSettings] DBBackend |
| Contract | `Follows the shape of eZDFSFileHandlerMySQLiBackend` |
| Mechanism | handler |
| Kernel | `kernel/private/classes/clusterfilehandlers/dfsbackends/mysqli.php` |

### Binary file handler  
*Tool:* `/setup/handlerextension/binaryfile`

How an uploaded file is stored and handed back.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>binaryfilehandler.php` |
| Registered by | file.ini [BinaryFileSettings] Handler |
| Contract | `Implements the binary file handler interface` |
| Mechanism | handler |
| Kernel | `kernel/classes/ezbinaryfilehandler.php` |

### Search engine  
*Tool:* `/setup/handlerextension/search`

What indexes content as it is published, and what answers when somebody searches.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>searchengine.php` |
| Registered by | site.ini [SearchSettings] SearchEngine |
| Contract | `implements ezpSearchEngine` |
| Mechanism | handler |
| Kernel | `kernel/private/interfaces/ezpsearchengine.php` |

### Session handler  
*Tool:* `/setup/handlerextension/session`

Where sessions are kept and how they are cleaned up.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>sessionhandler.php` |
| Registered by | site.ini [Session] Handler |
| Contract | `extends ezpSessionHandler` |
| Mechanism | handler |
| Kernel | `lib/ezsession/classes/ezsession.php` |

### Mail transport  
*Tool:* `/setup/handlerextension/mail`

How mail leaves the system.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>transport.php` |
| Registered by | site.ini [MailSettings] TransportAlias[<alias>] |
| Contract | `extends eZMailTransport` |
| Mechanism | handler |
| Kernel | `lib/ezutils/classes/ezmailtransport.php` |

### Static cache handler  
*Tool:* `/setup/handlerextension/staticcache`

What writes pages to disk so the web server can serve them without php.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>staticcache.php` |
| Registered by | site.ini [ContentSettings] StaticCacheHandler |
| Contract | `Implements ezpStaticCache` |
| Mechanism | handler |
| Kernel | `kernel/setup/expstaticcacherunner.php` |

A handler that keeps no page by URL (a cache keyed by node, such as the Valkey cache handler) may add a public method
`needsCacheURLs()` that returns `false`. When content is published, `eZContentCacheManager::generateObjectViewCache()`
then skips the URL alias lookup of every node it clears and the `cacheURL()` calls, and only calls
`generateAlwaysUpdatedCache()`. A handler without the method is treated as before.

### Image handler and aliases  
*Tool:* `/setup/settingsextension`

How an image is scaled and what sizes exist.

| | |
|---|---|
| Code | `extension/<name>/settings/image.ini.append.php` |
| Registered by | image.ini [AliasSettings] AliasList[] and a section per alias |
| Contract | `Settings, and optionally an eZImageHandler class` |
| Mechanism | ini |
| Kernel | `lib/ezimage/classes/ezimagemanager.php` |

### Compiled settings and view cache in Redis  
*Tool:* `/setup/handlerextension/inicache`

Two places the kernel will hand its caches to Redis or Valkey if something answers for them: the compiled ini cache, and the content view cache. Neither is an ini setting - the kernel asks whether a class exists and uses it if it does, so an installation without the extension behaves exactly as before.

| | |
|---|---|
| Code | `A class named sevenxValkeyINICache or sevenxValkeyCacheBlock, anywhere the autoloader can see it` |
| Registered by | Nothing registers them: class_exists() decides |
| Contract | `instance(), then get() and put() for the block cache; instance() and the compiled file interface for the ini cache` |
| Mechanism | handler |
| Kernel | `lib/ezutils/classes/ezini.php` |

### Debug bar panel  

A tab of the Exp Debug bar from an extension, after Memory, with an optional chip in the summary and data in the page's JSON: what the extension knows about the page, such as the layout it was built from. The panel decides who may see it, since the bar also shows to anonymous visitors by IP.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>debugbarpanel.php` |
| Registered by | debugbar.ini [DebugBarSettings] Panels[]=<id> and [Panel_<id>] Class=<class> |
| Contract | `implements expDebugBarPanelInterface: visible(), title(), chip(), html() and data()` |
| Mechanism | ini |
| Kernel | `lib/ezutils/classes/expdebugbarreport.php` |

## Packaging and shop

Moving things between installations, and selling them.

### Package handler  
*Tool:* `/setup/handlerextension/packagehandler`

A kind of thing that can be put in a package and taken out again.

| | |
|---|---|
| Code | `extension/<name>/packagehandlers/<handler>/<handler>packagehandler.php` |
| Registered by | package.ini [PackageSettings] HandlerAlias[<alias>] |
| Contract | `extends eZPackageHandler` |
| Mechanism | handler |
| Kernel | `kernel/classes/ezpackagehandler.php` |

### Package creation handler  
*Tool:* `/setup/handlerextension/packagecreation`

The steps the admin interface walks through when a package is made.

| | |
|---|---|
| Code | `extension/<name>/packagehandlers/<handler>/<handler>creationhandler.php` |
| Registered by | package.ini [CreationSettings] HandlerAlias[<alias>] |
| Contract | `extends eZPackageCreationHandler` |
| Mechanism | handler |
| Kernel | `kernel/classes/ezpackagecreationhandler.php` |

### Package installation handler  
*Tool:* `/setup/handlerextension/packageinstall`

What happens when a package is installed or taken back out.

| | |
|---|---|
| Code | `extension/<name>/packagehandlers/<handler>/<handler>installhandler.php` |
| Registered by | package.ini [InstallerSettings] HandlerAlias[<alias>] |
| Contract | `extends eZPackageInstallationHandler` |
| Mechanism | handler |
| Kernel | `kernel/classes/ezpackageinstallationhandler.php` |

### Payment gateway  
*Tool:* `/setup/handlerextension/paymentgateway`

Takes a basket to somewhere money can be paid and brings the answer back. The shop prices, taxes and delivers a basket and stops at taking money: this is the piece that does not ship. It is called twice for one order - once to send the buyer away, once when they return - and the two visits are joined by the payment row it stores in between.

The kernel looks for a gateway at `<GatewaysDirectories>/<gateway>/classes/<gateway>gateway.php`, for each name in
`AvailableGateways[]`, so the class file sits in a directory named after its alias. Before 6.0.15 the tool wrote
`paymentgateways/<alias>gateway.php`, where nothing looked, and registered the class under `<alias>gateway` rather
than its own name: a gateway made with an earlier version has to be moved to the path above, and the second argument
of its `registerGateway()` call changed to the class name.

| | |
|---|---|
| Code | `extension/<name>/paymentgateways/<alias>/classes/<alias>gateway.php` |
| Registered by | paymentgateways.ini [GatewaysSettings] AvailableGateways[] and GatewaysDirectories[], plus eZPaymentGatewayType::registerGateway() at the foot of the class file, plus a workflow with a Payment Gateway event bound to shop_confirmorder |
| Contract | `extends eZRedirectGateway, or eZPaymentGateway for one that takes payment without leaving the site` |
| Mechanism | directory |
| Kernel | `kernel/shop/classes/ezredirectgateway.php` |

### Payment gateway, transparent  
*Tool:* `/setup/handlerextension/paymentgatewaydirect`

Takes the payment without the buyer ever leaving the site: the card is exchanged for a token in the browser, and the charge is made server to server while they wait. The common shape now, and a different job from the redirect kind - one call decides the order, so there is no second visit in which to correct a wrong answer, and a timeout is a genuinely ambiguous state that has to be asked about rather than guessed at.

| | |
|---|---|
| Code | `extension/<name>/paymentgateways/<alias>/classes/<alias>gateway.php` |
| Registered by | paymentgateways.ini [GatewaysSettings] AvailableGateways[] and GatewaysDirectories[], plus eZPaymentGatewayType::registerGateway() at the foot of the class file, plus a workflow with a Payment Gateway event bound to shop_confirmorder |
| Contract | `extends eZPaymentGateway` |
| Mechanism | directory |
| Kernel | `kernel/shop/classes/ezpaymentgateway.php` |

### VAT handler  
*Tool:* `/setup/handlerextension/vat`

What rate of tax applies to what, for whom.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>vathandler.php` |
| Registered by | shop.ini [VATSettings] Handler and RepositoryDirectories[] |
| Contract | `Implements the VAT handler interface` |
| Mechanism | directory |
| Kernel | `kernel/classes/ezvatmanager.php` |

### Shipping handler  
*Tool:* `/setup/handlerextension/shipping`

What delivery costs, and what the options are.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>shippinghandler.php` |
| Registered by | shop.ini [ShippingSettings] Handler and RepositoryDirectories[] |
| Contract | `Implements the shipping handler interface` |
| Mechanism | directory |
| Kernel | `kernel/classes/ezshippingmanager.php` |

### Basket info handler  
*Tool:* `/setup/handlerextension/basketinfo`

What a basket line says about itself: name, price, and what it is.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>basketinfohandler.php` |
| Registered by | shop.ini [BasketInfoSettings] Handler and RepositoryDirectories[] |
| Contract | `Implements the basket info handler interface` |
| Mechanism | directory |
| Kernel | `kernel/classes/basketinfohandlers/ezdefaultbasketinfohandler.php` |

### Exchange rate handler  
*Tool:* `/setup/handlerextension/exchangerate`

Where the rate between two currencies comes from.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>exchangeratehandler.php` |
| Registered by | shop.ini [ExchangeRatesSettings] Handler and RepositoryDirectories[] |
| Contract | `Implements the exchange rate handler interface` |
| Mechanism | directory |
| Kernel | `kernel/shop/classes/exchangeratehandlers/ezexchangeratesupdatehandler.php` |

## Users, access and language

Who gets in, what they may do, and in what language.

### URL alias filter  
*Tool:* `/setup/handlerextension/urlfilter`

Runs over every url this system generates, before it is stored, and may rewrite it. The nearest thing here to an output filter over addresses: every alias, for every object, in every language, passes through it as it is made.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>urlfilter.php` |
| Registered by | site.ini [URLTranslator] FilterClasses[] |
| Contract | `extends eZURLAliasFilter, and implements process( $text, &$languageObject, &$caller )` |
| Mechanism | handler |
| Kernel | `kernel/classes/ezurlaliasfilter.php` |

### Mobile device filter  
*Tool:* `/setup/handlerextension/mobilefilter`

Decides whether a request came from a phone and what to do about it. The one that ships matches user agent strings against patterns, which ages badly; a filter of its own can use a header a proxy sets or a hint the browser gives.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>mobilefilter.php` |
| Registered by | site.ini [SiteAccessSettings] MobileDeviceFilterClass |
| Contract | `Implements ezpMobileDeviceDetectFilterInterface: process, isMobileDevice, getUserAgentAlias, redirect` |
| Mechanism | handler |
| Kernel | `kernel/private/classes/ezpmobiledevicedetectfilterinterface.php` |

### REST pre routing filter  
*Tool:* `/setup/handlerextension/restprerouting`

The earliest place there is to see a REST request. Nothing has been matched and no controller chosen, so a request can be rewritten or turned away before anything has committed to answering it - and before authentication, so about a caller nobody has identified.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>preroutingfilter.php` |
| Registered by | rest.ini [PreRoutingFilters] Filters[] |
| Contract | `Implements ezpRestPreRoutingFilterInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/interfaces/prerouting_filter.php` |

### REST request filter  
*Tool:* `/setup/handlerextension/restrequestfilter`

Runs once the request object is built and the route is known, so it knows which controller is about to answer. Where a header is read, a parameter normalised, or a request refused on grounds that depend on what it asked for.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>requestfilter.php` |
| Registered by | rest.ini [RequestFilters] Filters[] |
| Contract | `Implements ezpRestRequestFilterInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/interfaces/request_filter.php` |

### REST result filter  
*Tool:* `/setup/handlerextension/restresultfilter`

Runs after the controller has worked out its answer and before it becomes json or xml. The result is still ordinary php here, so it can be added to or reshaped once for every format rather than in each renderer.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>resultfilter.php` |
| Registered by | rest.ini [ResultFilters] Filters[] |
| Contract | `Implements ezpRestResultFilterInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/interfaces/result_filter.php` |

### REST response filter  
*Tool:* `/setup/handlerextension/restresponsefilter`

The output filter of the REST layer: the last thing that happens before an answer leaves. A header on every response, a body wrapped, a content type changed, without touching a controller.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>responsefilter.php` |
| Registered by | rest.ini [ResponseFilters] Filters[] |
| Contract | `Implements ezpRestResponseFilterInterface` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/interfaces/response_filter.php` |

### REST prefix filter  
*Tool:* `/setup/handlerextension/restprefix`

What decides where the api lives and which version of it a request asked for. The one that ships reads a regular expression; replacing it is how the api moves off /api/ or takes its version from somewhere other than the path.

| | |
|---|---|
| Code | `extension/<name>/classes/<name>prefixfilter.php` |
| Registered by | rest.ini [System] PrefixFilterClass |
| Contract | `Extends ezpRestPrefixFilterInterface: parseVersionValue() and filter()` |
| Mechanism | handler |
| Kernel | `kernel/private/rest/classes/prefix_filter.php` |

### User login handler  
*Tool:* `/setup/handlerextension/login`

Where a user is checked against when they log in - a directory, another system, anything.

| | |
|---|---|
| Code | `extension/<name>/user/<handler>/<handler>user.php` |
| Registered by | site.ini [UserSettings] LoginHandler[] and ExtensionDirectory[] |
| Contract | `extends eZUser and implements loginUser()` |
| Mechanism | directory |
| Kernel | `kernel/classes/datatypes/ezuser` |

### Additional extension roots  
*Tool:* `/setup/settingsextension`

Where extensions may live, beyond extension/. A second root - extension_src/ is the usual name - separates what a project wrote from what it took from elsewhere, so ownership is readable off the directory layout rather than off a list somebody maintains. An extension of the same name in a later root shadows the one before it, which is how a vendor package is forked without being edited.

| | |
|---|---|
| Code | `settings/override/site.ini.append.php, and the root directory itself` |
| Registered by | site.ini [ExtensionSettings] AdditionalExtensionDirectories[] |
| Contract | `Settings only. Every consumer goes through eZExtension::extensionPath() and expandedPathList(), so nothing needs changing to see a new root` |
| Mechanism | ini |
| Kernel | `lib/ezutils/classes/ezextension.php` |

### Extension root filter  
*Tool:* `/setup/kerneloverride`

The last word on which roots are searched, in code rather than in settings. Redefining it is how a root is worked out at runtime - from an environment variable, from which machine this is, from what a deployment put on disk - rather than written into an ini that has to differ per installation.

| | |
|---|---|
| Code | `A kernel override of lib/ezutils/classes/ezextension.php` |
| Registered by | Nothing registers it: the kernel calls eZExtension::filterExtensionRootDirectories() and uses what comes back |
| Contract | `static filterExtensionRootDirectories( array $roots ) : array` |
| Mechanism | override |
| Kernel | `lib/ezutils/classes/ezextension.php` |

### Site extension  
*Tool:* `/setup/settingsextension`

One extension carrying a whole site: its design, its siteaccesses, its grouped settings overrides, its modules and its code. What makes this possible rather than merely tidy is that an extension can now hold settings/siteaccess/<name>/ of its own, so the siteaccess travels with the thing that defines it instead of living in settings/ on one machine.

| | |
|---|---|
| Code | `extension/<name>/{design,settings/siteaccess/<sa>,modules,classes,autoloads}/` |
| Registered by | site.ini [ExtensionSettings] ActiveExtensions[] and ActiveAccessExtensions[], plus AdditionalExtensionDirectories[] when it lives outside extension/ |
| Contract | `No class: a directory laid out the way the kernel looks` |
| Mechanism | directory |
| Kernel | `doc/eng-us/bc/6.0/AdditionalExtensionDirectories.md` |

### Writing settings from code  
*Tool:* `/setup/settingsextension`

Changing an ini file from php rather than by hand: what the settings editor in the admin does, and what an installer or an upgrade script needs. Since 6.0 a direct access write keeps the comments and the ordering of the file it edits rather than rewriting it as bare key and value, so a generated change can be read afterwards by whoever has to maintain it.

| | |
|---|---|
| Code | `Any script or module view` |
| Registered by | Nothing to register: eZINI with directAccess true, then setVariable() and save() |
| Contract | `setVariable( $section, $name, $value ) then save(); the file keeps its comments` |
| Mechanism | file |
| Kernel | `lib/ezutils/classes/ezini.php` |

### Siteaccess settings extension  
*Tool:* `/setup/settingsextension`

Settings that apply to one siteaccess only, kept with the extension rather than in settings/.

| | |
|---|---|
| Code | `extension/<name>/settings/siteaccess/<siteaccess>/` |
| Registered by | site.ini [ExtensionSettings] ActiveAccessExtensions[] |
| Contract | `Settings only` |
| Mechanism | ini |
| Kernel | `lib/ezutils/classes/ezini.php` |

### Translation  
*Tool:* `/setup/contentextension`

The words the interface uses, in another language.

| | |
|---|---|
| Code | `extension/<name>/translations/<locale>/translation.ts` |
| Registered by | i18n.ini, and the locale being available |
| Contract | `A ts file of contexts and messages` |
| Mechanism | file |
| Kernel | `lib/ezi18n/classes/eztranslationcache.php` |

### RSS import handler  
*Tool:* `/rss/list`

What an imported feed item becomes once it has been fetched.

| | |
|---|---|
| Code | `extension/<name>/rss/ezrssimporthandler.php` |
| Registered by | site.ini [RSSSettings] ActiveExtensions[] |
| Contract | `Implements the RSS import handler interface` |
| Mechanism | directory |
| Kernel | `kernel/classes/ezrssimport.php` |

## Keeping it true

The catalogue is data, not prose: `expRADCatalogue::points()`. A point added there appears on the RAD page without
the page being edited. This document is generated from the same catalogue; when the two differ, **Setup > RAD** is
current.

## Related pages

- [RAD extension surface: the survey](rad-extension-surface.md)
- [RAD tool security](rad-security.md)
- [Commands, cronjob parts and module views as classes](cli_cronjob_view_abstractions.md)
- [Extensions guide](../../guides/extensions.md)
