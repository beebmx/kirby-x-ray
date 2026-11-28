<?php

use Beebmx\KirbyXRay\Actions\ClearCache;
use Kirby\Cms\Event;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Cms\Site;

// `:before` hooks must not return anything: Kirby would use
// the returned value as the model of the action
return [
    'file.*:before' => function (Event $event, ?File $file = null): void {
        if ($this->option('beebmx.x-ray.cache', true)
         && $this->option('beebmx.x-ray.autoclean.files', true)
         && in_array($event->action(), ['changeTemplate', 'changeSort']) !== true
         && $file) {
            $parent = $file->parent();

            // user files (e.g. avatars) are not part of X-Ray
            if ($parent instanceof Page || $parent instanceof Site) {
                // clears the parents and the site too
                (new ClearCache)($this, $parent);
            }
        }
    },
    'page.*:before' => function (Event $event, ?Page $page = null, ?Page $originalPage = null, Page|Site|null $parent = null): void {
        if ($this->option('beebmx.x-ray.cache', true)
         && $this->option('beebmx.x-ray.autoclean.pages', true)
         && in_array($event->action(), ['changeTemplate', 'changeNum', 'render']) !== true) {
            // `page.duplicate:before` passes the copied page as `originalPage`,
            // and the duplicate is created next to it
            if ($page ??= $originalPage) {
                // clears the parents and the site too
                (new ClearCache)($this, $page);
            }

            // `page.move:before` passes the new `parent`
            if ($event->action() === 'move' && $parent) {
                (new ClearCache)($this, $parent);
            }
        }
    },
];
