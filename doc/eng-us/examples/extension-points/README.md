---
title: Extension points
audience: developer, admin
category: examples
order: 0
summary: INI-driven handler, class and directory lists an extension can add to (found by name, a heuristic).
keywords: Extension points, examples, reference
type: generated
generated: exp:help:examples
---
# Extension points

Where an extension plugs into the kernel through settings: INI settings that name handler classes, filters, providers, listeners, repositories or extension directories. They are **found by the setting's name (a heuristic)**, one page per INI file, each with an override an extension can ship. Other ways to extend: [template operators](../template-operators/README.md), [modules](../module-views/README.md), [datatypes](../datatypes/README.md), [workflow events](../workflow-events/README.md), [cronjobs](../cronjobs/README.md) and [design overrides](../cookbook/template-override.md).

| INI file | From | Settings | Examples |
|---|---|---|---|
| [expservices.ini](expservices-expservices.md) | expservices | 7 | ForumClass, ForumContainerClass, TopicClass, ReplyClass, CommentClass, PollClass ... |
| [ezjscore.ini](ezjscore-ezjscore.md) | ezjscore | 8 | Class, Class, Class, Class, Class, Class ... |
| [ezoe.ini](ezoe-ezoe.md) | ezoe | 3 | UploadExtensionCheck, Plugins, ExternalPlugins |
| [admininterface.ini](admininterface.md) | kernel | 1 | PageHitClasses |
| [audit.ini](audit.md) | kernel | 25 | Sinks, Sinks, Sinks, Sinks, Sinks, Classes ... |
| [binaryfile.ini](binaryfile.md) | kernel | 2 | Repositories, ExtensionRepositories |
| [bookmark.ini](bookmark.md) | kernel | 1 | TypeClass |
| [browse.ini](browse.md) | kernel | 3 | Class, Class, Class |
| [collaboration.ini](collaboration.md) | kernel | 1 | Repositories |
| [content.ini](content.md) | kernel | 34 | VersionHistoryClass, ExtensionDirectories, ExtensionDirectories, ExtensionDirectories, AvailableClasses, AvailableClasses ... |
| [contentcheck.ini](contentcheck.md) | kernel | 3 | AssetClassList, StorageParentClassList, Handlers |
| [contentstructuremenu.ini](contentstructuremenu.md) | kernel | 2 | ShowClasses, ChapterClasses |
| [cronjob.ini](cronjob.md) | kernel | 2 | LockHandler, ExtensionDirectories |
| [datatable.ini](datatable.md) | kernel | 1 | IgnoreClasses |
| [dbschema.ini](dbschema.md) | kernel | 1 | SchemaHandlerClasses |
| [editorpolicies.ini](editorpolicies.md) | kernel | 1 | Classes |
| [encryption.ini](encryption.md) | kernel | 2 | DriverClass, KmsProvider |
| [error.ini](error.md) | kernel | 3 | DefaultErrorHandler, ErrorHandler, ErrorHandler |
| [exphelp.ini](exphelp.md) | kernel | 2 | Providers, BookChecks |
| [expqueue.ini](expqueue.md) | kernel | 10 | Handler, Class, Handler, Class, Handler, Class ... |
| [ezxml.ini](ezxml.md) | kernel | 4 | HandlerClass, AliasClasses, HandlerClass, AliasClasses |
| [file.ini](file.md) | kernel | 7 | Handler, SystemUserCheck, Handlers, FileHandler, CacheHandler, StorageHandler ... |
| [graphql.ini](graphql.md) | kernel | 2 | ClassList, ExcludedClassList |
| [i18n.ini](i18n.md) | kernel | 1 | EngineClass |
| [image.ini](image.md) | kernel | 16 | PreferredConverter, Filters, Filters, Filters, Filters, Filters ... |
| [ini.ini](ini.md) | kernel | 1 | ScopeProviders |
| [kernelservices.ini](kernelservices.md) | kernel | 25 | Class, Factory, Class, Factory, Class, Factory ... |
| [layout.ini](layout.md) | kernel | 6 | Handler, DefaultHandler, StripClasses, StripClasses, SubtreeClasses, StripClasses |
| [ldap.ini](ldap.md) | kernel | 2 | LDAPSearchFilters, LDAPGroupClass |
| [mailpreferences.ini](mailpreferences.md) | kernel | 11 | HandlerClass, HandlerClass, HandlerClass, HandlerClass, HandlerClass, HandlerClass ... |
| [membermanagement.ini](membermanagement.md) | kernel | 1 | GuardedClasses |
| [migration.ini](migration.md) | kernel | 3 | ExtensionDirectory, PhpCheck, ExtensionCheck |
| [module.ini](module.md) | kernel | 2 | ModuleRepositories, ExtensionRepositories |
| [notification.ini](notification.md) | kernel | 5 | IncludeClasses, ExtensionDirectories, ExtensionDirectories, ExtensionDirectories, DefaultTransport |
| [package.ini](package.md) | kernel | 3 | ExtensionDirectories, HandlerList, HandlerList |
| [requestclassifier.ini](requestclassifier.md) | kernel | 6 | Listeners, Class, Class, Class, Class, Class |
| [requestrules.ini](requestrules.md) | kernel | 4 | RuleProviders, FactProviders, ConditionHandlers, ActionHandlers |
| [rest.ini](rest.md) | kernel | 8 | PrefixFilterClass, ProviderClass, RendererClass, SkipFilter, Filters, Filters ... |
| [setup.ini](setup.md) | kernel | 1 | TestClass |
| [shop.ini](shop.md) | kernel | 7 | MathHandler, ExchangeRatesUpdateHandler, ExtensionDirectories, ExtensionDirectories, Handler, ExtensionDirectories ... |
| [shopaccount.ini](shopaccount.md) | kernel | 4 | Repositories, ExtensionRepositories, Handler, Handler |
| [site.ini](site.md) | kernel | 38 | ClearListeners, purgeClass, purgeClass, ExcludeClasses, IncludeClasses, DatabaseImplementation ... |
| [smarty.ini](smarty.md) | kernel | 2 | CompileCheck, SecurityStaticClassList |
| [subitemscolumns.ini](subitemscolumns.md) | kernel | 112 | Class, Class, Class, Class, Class, Class ... |
| [syscard.ini](syscard.md) | kernel | 1 | ProviderClasses |
| [template.ini](template.md) | kernel | 2 | DefaultFormatter, OutputFormatter |
| [twig.ini](twig.md) | kernel | 1 | SecurityAllowedFilterList |
| [uiswitch.ini](uiswitch.md) | kernel | 2 | Class, Class |
| [upload.ini](upload.md) | kernel | 2 | ClassList, DefaultClass |
| [usernotification.ini](usernotification.md) | kernel | 1 | Class |
| [webdav.ini](webdav.md) | kernel | 2 | FolderClasses, FolderClass |
| [workflow.ini](workflow.md) | kernel | 1 | ExtensionDirectories |

- [All examples](../README.md)

---

Generated by `./console exp:help:examples` from the sources named on each page. Do not edit this page: change the source and generate again ([how](../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../help/free-documentation.md).
