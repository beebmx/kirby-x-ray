<?php

namespace Beebmx\KirbyXRay\Actions;

use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Exception\InvalidArgumentException;

class ClearCache
{
    /**
     * @throws InvalidArgumentException
     */
    public function __invoke(App $kirby, Site|Page|string|null $page = null): array
    {
        $page = (new GetPageBy)(
            $page ?? $kirby->request()->get('id')
        );

        $success = $this->remove($kirby, $page);

        if ($page instanceof Page) {
            foreach ($page->parents() as $parent) {
                $this->remove($kirby, $parent);
            }

            $this->remove($kirby, $kirby->site());
        }

        return [
            'success' => $success,
        ];
    }

    protected function remove(App $kirby, Site|Page $page): bool
    {
        $cache = $kirby->cache('beebmx.x-ray');
        $languages = $kirby->multilang() ? $kirby->languages()->codes() : [null];
        $removed = false;

        foreach ($languages as $language) {
            $removed = $cache->remove((new GetHashBy)($page, $language)) || $removed;
        }

        return $removed;
    }
}
