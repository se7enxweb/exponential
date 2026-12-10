# The event content/hide and the filters content/show and content/relocate

Read this page if your extension has to react when a node is hidden or shown (publish something prepared below a
hidden page, notify someone, warm a cache), or has to keep a hidden node hidden until something else is done. Before,
the hide operation told listeners only through `content/cache`, which carries node and object IDs but not the new
state, and a reaction needed a workflow on the `pre_hide`/`post_hide` triggers of every site.

## In short

| Name | Kind | Arguments | Raised or asked by |
|---|---|---|---|
| `content/hide` | event (`ezpEvent::notify()`) | `int $nodeId`, `bool $hidden`: the node's new state, `false` when it was shown | the hide operation (`content/hide`, `eZContentOperationCollection::changeHideStatus()`), and the content jobs hide and reveal (`expContentJobHideSubtree`) |
| `content/relocate` | filter (`ezpEvent::filter()`) | `true`, the node, the new parent node | before a node is moved (`eZContentObjectTreeNodeOperations::move()`) or gets another location (`eZContentOperationCollection::addAssignment()`) |
| `content/show` | filter (`ezpEvent::filter()`) | `true`, the node (`eZContentObjectTreeNode`) | the edit form's visibility choice, and the reveal content job when it is created and when it runs |

Without listeners nothing changes.

## content/hide

The event is raised once per call, after the subtree was updated and after `eZSearch::updateNodeVisibility()`, and
only when the node exists. `ezpEvent::notify()` does not catch exceptions: a listener handles its own errors, or the
request that hid the node ends with them.

## content/show

Asked before a hidden node is shown without the hide operation. A listener that returns `false` keeps the node hidden:

- the edit form leaves the node as it is, as if "unchanged" had been chosen;
- the reveal content job is refused when it is created ("The node … is kept hidden: it may not be shown this way."),
  and asked again when the worker runs it.

Only `false` keeps the node hidden; return the first argument when the listener has no opinion. The hide operation
itself does not ask the filter: whoever may hide a node may show it there.

The worker process of the content jobs does not attach the listeners of web requests, which is why the reveal job is
also checked when it is created. Register a listener for cronjobs in `[RunnableSettings] Listeners[]` as well (see
[Access and view cache filters](access-and-cache-filters.md#register-a-listener)).

## content/relocate

A filter asked before a node is moved below another parent or gets an additional location there. A listener that answers
`false` refuses the placement (the move returns `false`, the location is not added); with no listener nothing changes.
Return the first argument when the listener has no opinion.

## Register a listener

In `extension/<name>/settings/site.ini.append.php`:

```ini
[Event]
Listeners[]=content/hide@myExtVisibility::hidden
Listeners[]=content/show@myExtVisibility::mayShow
```

```php
class myExtVisibility
{
    public static function hidden( $nodeId, $hidden )
    {
        if ( !$hidden )
        {
            // the node is visible now
        }
    }

    public static function mayShow( $allowed, eZContentObjectTreeNode $node )
    {
        return $allowed;
    }
}
```

## References

- Code: `kernel/content/ezcontentoperationcollection.php` (`changeHideStatus()`),
  `kernel/classes/ezcontentobjecttreenodeoperations.php` (`move()`), `kernel/classes/contentjob/expcontentjobhidesubtree.php`, `kernel/private/classes/views/content/edit.php`;
  `settings/site.ini [Event]` lists the kernel's events.
- Test: `tests/tests/kernel/content/eZContentHideEventTest.php` (database group).
