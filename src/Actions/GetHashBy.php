<?php

namespace Beebmx\KirbyXRay\Actions;

use Kirby\Cms\Page;
use Kirby\Cms\Site;

class GetHashBy
{
    public function __invoke(Site|Page $page, ?string $language = null): string
    {
        $key = $page->id() ? "page:{$page->id()}" : 'site';

        return hash('sha256', $language ? "{$key}:{$language}" : $key);
    }
}
