# Handlers and Content Types

## The Handler Pattern

XenForo uses a "handler" pattern to allow different content types to plug into shared systems. Instead of one class knowing about every content type, each content type provides its own handler for each system it participates in.

For example:
- The attachment system doesn't know how a post or conversation message works
- The post content type provides `XF\Attachment\PostHandler` that tells the system how to check permissions, count attachments, and clean up

This is how `post`, `thread`, `profile_post`, and any custom content type from add-ons all participate in the same alert, reaction, attachment, and report systems without those systems needing to be modified.

---

## Content Type Fields Table

The `xf_content_type_field` table maps content types to handler classes:

| Column | Description |
|--------|-------------|
| `content_type` | Content type identifier (e.g., `post`, `thread`, `demo_item`) |
| `field_name` | The handler system (e.g., `attachment_handler_class`) |
| `field_value` | Fully qualified handler class name |

Example row:

| content_type | field_name | field_value |
|---|---|---|
| `post` | `attachment_handler_class` | `XF\Attachment\PostHandler` |
| `post` | `alert_handler_class` | `XF\Alert\PostHandler` |
| `post` | `reaction_handler_class` | `XF\Reaction\PostHandler` |

---

## All Handler Systems

| System | field_name | Base class |
|--------|-----------|------------|
| Activity log | `activity_log_handler_class` | `XF\ActivityLog\AbstractHandler` |
| Alerts | `alert_handler_class` | `XF\Alert\AbstractHandler` |
| Approval queue | `approval_queue_handler_class` | `XF\ApprovalQueue\AbstractHandler` |
| Attachments | `attachment_handler_class` | `XF\Attachment\AbstractHandler` |
| Bookmarks | `bookmark_handler_class` | `XF\Bookmark\AbstractHandler` |
| Change log | `change_log_handler_class` | `XF\ChangeLog\AbstractHandler` |
| Content voting | `content_vote_handler_class` | `XF\ContentVote\AbstractHandler` |
| Edit history | `edit_history_handler_class` | `XF\EditHistory\AbstractHandler` |
| Featured content | `featured_content_handler_class` | `XF\FeaturedContent\AbstractHandler` |
| Find new | `find_new_handler_class` | `XF\FindNew\AbstractHandler` |
| Inline moderation | `inline_mod_handler_class` | `XF\InlineMod\AbstractHandler` |
| Moderator log | `moderator_log_handler_class` | `XF\ModeratorLog\AbstractHandler` |
| News feed | `news_feed_handler_class` | `XF\NewsFeed\AbstractHandler` |
| Polls | `poll_handler_class` | `XF\Poll\AbstractHandler` |
| Reactions | `reaction_handler_class` | `XF\Reaction\AbstractHandler` |
| Reports | `report_handler_class` | `XF\Report\AbstractHandler` |
| Search | `search_handler_class` | `XF\Search\Data\AbstractData` |
| Spam cleaner | `spam_handler_class` | `XF\Spam\Cleaner\AbstractHandler` |
| Sitemap | `sitemap_handler_class` | `XF\Sitemap\AbstractHandler` |
| Stats | `stats_handler_class` | `XF\Stats\AbstractHandler` |
| Tags | `tag_handler_class` | `XF\Tag\AbstractHandler` |
| Trending content | `trending_content_handler_class` | `XF\TrendingContent\AbstractHandler` |
| Warnings | `warning_handler_class` | `XF\Warning\AbstractHandler` |
| Webhook events | `webhook_handler_class` | `XF\Webhook\Event\AbstractHandler` |

Non-handler fields most content types also need: `entity` (the entity short name,
used by `getContent()` everywhere), `phrase` and `phrase_plural` (the type's name).

---

## Registering a Content Type Field

In Admin CP: Development > Execution manipulation > Content types (requires development mode).

Add:
- **Content type**: your content type identifier (e.g., `demo_item`)
- **Field name**: the handler system field (e.g., `attachment_handler_class`)
- **Field value**: your handler class (e.g., `Demo\Addon\Attachment\ItemHandler`)

The development output is written to `_output/content_type_fields/`:

```json
{
    "content_type": "demo_item",
    "field_name": "attachment_handler_class",
    "field_value": "Demo\\Addon\\Attachment\\ItemHandler"
}
```

Your entity must also declare `contentType`:

```php
$structure->contentType = 'demo_item';
```

### Discovering Handlers at Runtime

```php
// All attachment handler classes keyed by content type
$handlers = \XF::app()->getContentTypeField('attachment_handler_class');

// Single handler class for a specific content type
$handlerClass = \XF::app()->getContentTypeFieldValue('demo_item', 'attachment_handler_class');

// Instantiate with extension support
$handlerClass = \XF::extendClass($handlerClass);
$handler = new $handlerClass('demo_item');
```

---

## Signatures: copy them from the core base class

Every handler below extends a core `AbstractHandler` whose methods have **untyped
parameters and no return types**. Keep the parent's signature exactly:

- Narrowing a parameter (`getContent(int $id)` where the parent has `getContent($id)`,
  or `canViewContent(Item $item)` where the parent has `Entity $entity`) is a PHP
  fatal error: "Declaration ... must be compatible with ...".
- Adding a return type to a method the parent leaves untyped is legal PHP, but it
  breaks any other add-on that extends your handler without one. Leave them off.
- Most handlers already load content for you: `getContent($id)` finds your entity
  through the content type's `entity` field, using `getEntityWith()` for relations.
  You rarely override it.

Your content type therefore needs an `entity` field (for example `Demo\Addon:Item`)
next to its handler fields, and usually `phrase` / `phrase_plural` for its name.

---

## Writing an Attachment Handler

Attachments are tied to a **container** (your item) through a **context** array that
travels with the upload form. Before the item exists, the context says where the
upload belongs (for example a category); afterwards it holds the item ID.

```php
<?php

namespace Demo\Addon\Attachment;

use XF\Attachment\AbstractHandler;
use XF\Entity\Attachment;
use XF\Mvc\Entity\Entity;
use XF\Repository\AttachmentRepository;

class ItemHandler extends AbstractHandler
{
    public function getContainerWith()
    {
        return ['Category'];
    }

    // May the visitor see an attachment on this item?
    public function canView(Attachment $attachment, Entity $container, &$error = null)
    {
        /** @var \Demo\Addon\Entity\Item $container */
        return $container->canView($error);
    }

    // May the visitor upload to / remove attachments from this context?
    public function canManageAttachments(array $context, &$error = null)
    {
        $em = \XF::em();

        if (!empty($context['item_id']))
        {
            $item = $em->find('Demo\Addon:Item', (int) $context['item_id']);
            return $item && $item->canEdit($error);
        }

        if (!empty($context['category_id']))
        {
            $category = $em->find('Demo\Addon:Category', (int) $context['category_id']);
            return $category && $category->canAddItem($error);
        }

        return false;
    }

    public function onAttachmentDelete(Attachment $attachment, ?Entity $container = null)
    {
        if ($container)
        {
            $container->attach_count = max(0, $container->attach_count - 1);
            $container->save();
        }
    }

    // Size, count, extension and dimension limits: start from the board defaults
    public function getConstraints(array $context)
    {
        return \XF::repository(AttachmentRepository::class)->getDefaultAttachmentConstraints();
    }

    public function getContainerIdFromContext(array $context)
    {
        return isset($context['item_id']) ? (int) $context['item_id'] : null;
    }

    // Build the context for an upload form: from the item when editing,
    // from the category when creating
    public function getContext(?Entity $entity = null, array $extraContext = [])
    {
        if ($entity instanceof \Demo\Addon\Entity\Item)
        {
            $extraContext['item_id'] = $entity->item_id;
        }
        else if ($entity instanceof \Demo\Addon\Entity\Category)
        {
            $extraContext['category_id'] = $entity->category_id;
        }
        else
        {
            throw new \InvalidArgumentException('Entity must be an item or a category');
        }

        return $extraContext;
    }
}
```

Uploads made before the item exists are stored against a temporary hash; when the
item is saved, associate them (the `XF:Attachment` editor service does this from the
`attachment_hash` input). `getContainerLink()` and `getContainerTitle()` have working
defaults if your entity implements `getContentUrl()` / `getContentTitle()`.

---

## Writing an Alert Handler

```php
<?php

namespace Demo\Addon\Alert;

use XF\Alert\AbstractHandler;
use XF\Mvc\Entity\Entity;

class ItemHandler extends AbstractHandler
{
    public function getEntityWith()
    {
        return ['Category'];
    }

    public function canViewContent(Entity $entity, &$error = null)
    {
        /** @var \Demo\Addon\Entity\Item $entity */
        return $entity->canView($error);
    }

    // Actions a member can switch off under Preferences → Alerts.
    // Each needs the phrase alert_opt_out.demo_item_{action}.
    public function getOptOutActions()
    {
        return ['reply'];
    }
}
```

The text of an alert is the public template `alert_{content_type}_{action}`, here
`alert_demo_item_reply`. It is a plain template (not a macro) and receives `$alert`,
`$user`, `$extra` (the alert's extra data) and `$content`. Follow the core pattern:
the link's attributes go in as one parameter and the phrase holds the markup, for
example `{name} replied to your item <a {itemParams}>{title}</a>.`

```html
{{ phrase('demo_addon_x_replied_to_your_item_y', {
    'name': username_link($user, false, {'defaultname': $alert.username}),
    'itemParams': 'href="' . link('demo-items', $content) . '" class="fauxBlockLink-blockLink"',
    'title': $content.title
}) }}
```

A push notification uses `push_{content_type}_{action}` and must be plain text.

Sending an alert:

```php
/** @var \XF\Repository\UserAlertRepository $alertRepo */
$alertRepo = \XF::repository('XF:UserAlert');

$alertRepo->alertFromUser(
    $item->User,       // receiver (User entity)
    \XF::visitor(),    // sender (User entity or null)
    'demo_item',       // content type
    $item->item_id,    // content ID
    'reply',           // action
    []                 // extra data, available to the template as $extra
);
```

`alertFromUser()` respects the receiver's opt-outs and ignore list. The lower-level
`alert($receiver, $senderId, $senderName, ...)` takes the sender as an ID and name.

---

## Writing a Report Handler

The report keeps its own copy of what moderators need, in `content_info`, because
the item may be edited or deleted after it was reported.

```php
<?php

namespace Demo\Addon\Report;

use XF\Entity\Report;
use XF\Mvc\Entity\Entity;
use XF\Report\AbstractHandler;

class ItemHandler extends AbstractHandler
{
    protected function canViewContent(Report $report)
    {
        return \XF::visitor()->hasPermission('demoItem', 'view');
    }

    protected function canActionContent(Report $report)
    {
        return \XF::visitor()->hasPermission('demoItem', 'editAny');
    }

    public function setupReportEntityContent(Report $report, Entity $content)
    {
        /** @var \Demo\Addon\Entity\Item $content */
        $report->content_user_id = $content->user_id;
        $report->content_info = [
            'item_id' => $content->item_id,
            'title' => $content->title,
            'message' => $content->description,
            'user_id' => $content->user_id,
            'username' => $content->username,
        ];
    }

    public function getContentTitle(Report $report)
    {
        return \XF::phrase('demo_addon_item_x', ['title' => $report->content_info['title']]);
    }

    public function getContentMessage(Report $report)
    {
        return $report->content_info['message'];
    }

    public function getContentLink(Report $report)
    {
        return \XF::app()->router('public')->buildLink('canonical:demo-items', $report->content_info);
    }
}
```

Whether a member may report an item is decided by the entity (`canReport()`), checked
in your controller before calling the `XF:Report` controller plugin. The report centre
renders the content with the public template `report_content_{content_type}`.

---

## Writing an Approval Queue Handler

Moderators pick an action per item; the queue calls `action{Action}()` on your
handler with the entity. The default choices are "do nothing", approve and delete.

```php
<?php

namespace Demo\Addon\ApprovalQueue;

use XF\ApprovalQueue\AbstractHandler;
use XF\Mvc\Entity\Entity;

class ItemHandler extends AbstractHandler
{
    protected function canActionContent(Entity $content, &$error = null)
    {
        /** @var \Demo\Addon\Entity\Item $content */
        return $content->canApproveUnapprove($error);
    }

    public function actionApprove(\Demo\Addon\Entity\Item $item)
    {
        $this->quickUpdate($item, 'item_state', 'visible');
    }

    public function actionDelete(\Demo\Addon\Entity\Item $item)
    {
        $this->quickUpdate($item, 'item_state', 'deleted');
    }

    public function getEntityWith()
    {
        return ['Category', 'User'];
    }
}
```

The queue renders each item with the public template `approval_item_{content_type}`.
A row in `xf_approval_queue` is not added for you: when the item is saved as
`moderated`, create one (core entities use an `ApprovalQueue` relation and
`getRelationOrDefault('ApprovalQueue', false)` in `_postSave()`), and delete it when
the item leaves the moderated state.

---

## Writing a News Feed Handler

```php
<?php

namespace Demo\Addon\NewsFeed;

use XF\Mvc\Entity\Entity;
use XF\NewsFeed\AbstractHandler;

class ItemHandler extends AbstractHandler
{
    public function getEntityWith()
    {
        return ['Category', 'User'];
    }

    public function canViewContent(Entity $entity, &$error = null)
    {
        /** @var \Demo\Addon\Entity\Item $entity */
        return $entity->canView($error);
    }
}
```

The entry is rendered by the public template `news_feed_item_{content_type}_{action}`.
Publish when content is created:

```php
/** @var \XF\Repository\NewsFeedRepository $newsFeedRepo */
$newsFeedRepo = \XF::repository('XF:NewsFeed');

$newsFeedRepo->publish(
    'demo_item',      // content type
    $item->item_id,   // content ID
    'insert',         // action
    $item->user_id,   // user ID
    $item->username   // username
);

// and remove the entries when the item is deleted:
$newsFeedRepo->unpublish('demo_item', $item->item_id);
```

---

## Writing a Search Handler

Search handlers are not `AbstractHandler` subclasses: they extend
`XF\Search\Data\AbstractData` and are registered with the content type field
`search_handler_class`.

```php
<?php

namespace Demo\Addon\Search\Data;

use XF\Mvc\Entity\Entity;
use XF\Search\Data\AbstractData;
use XF\Search\IndexRecord;
use XF\Search\MetadataStructure;

class Item extends AbstractData
{
    public function getEntityWith($forView = false)
    {
        $with = ['Category'];
        if ($forView)
        {
            $with[] = 'User';
        }
        return $with;
    }

    public function getIndexData(Entity $entity)
    {
        /** @var \Demo\Addon\Entity\Item $entity */
        $index = IndexRecord::create('demo_item', $entity->item_id, [
            'title' => $entity->title_,
            'message' => $entity->description_,
            'date' => $entity->created_date,
            'user_id' => $entity->user_id,
            'discussion_id' => $entity->item_id,
            'metadata' => ['category' => $entity->category_id],
        ]);

        // keep the record but hide it while the item isn't visible
        if ($entity->item_state != 'visible')
        {
            $index->setHidden();
        }

        return $index;
    }

    public function setupMetadataStructure(MetadataStructure $structure)
    {
        $structure->addField('category', MetadataStructure::INT);
    }

    public function getResultDate(Entity $entity)
    {
        return $entity->created_date;
    }

    public function getTemplateData(Entity $entity, array $options = [])
    {
        return [
            'item' => $entity,
            'options' => $options,
        ];
    }
}
```

Results render with the public template `search_result_{content_type}`. Add the
`Indexable` behavior (`'XF:Indexable' => ['checkForUpdates' => ['title', 'description', 'item_state']]`)
to the entity so saves and deletes update the index.

---

## Writing a Sitemap Handler

The builder calls `getRecords($start)` in batches; `getIds()` returns the next IDs
after `$start`, and the builder keeps going until a batch comes back empty.

```php
<?php

namespace Demo\Addon\Sitemap;

use XF\Sitemap\AbstractHandler;
use XF\Sitemap\Entry;

class ItemHandler extends AbstractHandler
{
    public function getRecords($start)
    {
        $ids = $this->getIds('xf_demo_item', 'item_id', $start);

        return \XF::finder('Demo\Addon:Item')
            ->where('item_id', $ids)
            ->with('Category')
            ->order('item_id')
            ->fetch();
    }

    public function getEntry($record)
    {
        /** @var \Demo\Addon\Entity\Item $record */
        return Entry::create(
            \XF::app()->router('public')->buildLink('canonical:demo-items', $record),
            ['lastmod' => $record->last_edit_date ?: $record->created_date]
        );
    }

    // Runs as a guest: only include what a guest may see
    public function isIncluded($record)
    {
        return $record->item_state == 'visible' && $record->canView();
    }
}
```

The sitemap is built as a guest, so `canView()` here answers "can a guest see it".

---

## Writing a Reaction Handler

The base class does the work (counts, caches, alerts, news feed). You say when
reactions count towards the author's reaction score:

```php
<?php

namespace Demo\Addon\Reaction;

use XF\Mvc\Entity\Entity;
use XF\Reaction\AbstractHandler;

class ItemHandler extends AbstractHandler
{
    public function reactionsCounted(Entity $entity)
    {
        /** @var \Demo\Addon\Entity\Item $entity */
        return $entity->item_state == 'visible';
    }

    public function getEntityWith()
    {
        return ['Category'];
    }
}
```

The entity needs the `XF:Reactable` behavior (`'XF:Reactable' => ['stateField' => 'item_state']`),
the columns `reaction_score`, `reactions` and `reaction_users`, and a `canReact()`
method. In your controller, `$this->plugin('XF:Reaction')->actionReactSimple($item, 'demo-items')`
handles the react action; templates show the summary with `reactions($item, 'demo-items/reactions')` (the link is the "who reacted" list).
