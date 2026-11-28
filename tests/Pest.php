<?php

use Beebmx\KirbyXRay\Actions\GetHashBy;
use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function App(array $roots = [], array $options = [], array $props = []): App
{
    App::$enableWhoops = false;

    return new App([
        ...$props,
        'roots' => array_merge([
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__).'/tests/Fixtures',
            'site' => $base.'/site',
            'content' => $base.'/content',
        ], $roots),
        'options' => array_merge([
            'beebmx.x-ray' => require dirname(__DIR__).'/extensions/options.php',
        ], $options),
        'areas' => require dirname(__DIR__).'/extensions/areas.php',
    ]);
}

/**
 * The plugin isn't registered in the tests, so its cache
 * is enabled explicitly and stored in a temporary directory
 */
function CachedApp(string $tmp, array $options = [], array $props = []): App
{
    return App(
        roots: [
            'accounts' => $tmp.'/accounts',
            'cache' => $tmp.'/cache',
            'media' => $tmp.'/media',
            'sessions' => $tmp.'/sessions',
        ],
        options: ['cache.beebmx.x-ray' => true, ...$options],
        props: $props,
    );
}

function isCached(App $kirby, Site|Page $page, ?string $language = null): bool
{
    return $kirby->cache('beebmx.x-ray')->get((new GetHashBy)($page, $language)) !== null;
}
