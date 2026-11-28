<?php

use Beebmx\KirbyXRay\Actions\MakeXRayArea;
use Beebmx\KirbyXRay\Actions\MakeXRayView;
use Beebmx\KirbyXRay\Enums\FilterType;
use Kirby\Cms\App;
use Kirby\Panel\Area;
use Kirby\Panel\Areas;

beforeEach(function () {
    $this->kirby = App();
});

it('defines the x-ray area', function () {
    expect((new MakeXRayArea)($this->kirby))
        ->toHaveKeys(['buttons', 'icon', 'label', 'link', 'menu', 'views'])
        ->toHaveKey('icon', 'x-ray-icon')
        ->toHaveKey('label', 'X Ray')
        ->toHaveKey('link', 'x-ray')
        ->toHaveKey('menu', true)
        ->and((new MakeXRayArea)($this->kirby)['buttons'])
        ->toHaveKey('x-ray');
});

it('can be built as a kirby panel area', function () {
    $area = Areas::area('x-ray', (new MakeXRayArea)($this->kirby));

    expect($area)
        ->toBeInstanceOf(Area::class)
        ->id()->toBe('x-ray')
        ->label()->toBe('X Ray')
        ->link()->toBe('x-ray')
        ->and($area->buttons())->toHaveKey('x-ray')
        ->and($area->views())->toHaveCount(1);
});

it('registers the x-ray view routes', function () {
    $routes = Areas::area('x-ray', (new MakeXRayArea)($this->kirby))->routes();

    expect($routes)->toHaveCount(1)
        ->and($routes[0])
        ->toHaveKey('area', 'x-ray')
        ->toHaveKey('type', 'view')
        ->toHaveKey('pattern', ['x-ray', 'x-ray/(:all)']);
});

it('renders the x-ray view for the site', function () {
    $view = (new MakeXRayView)($this->kirby)[0]['action']();

    expect($view)
        ->toHaveKey('component', 'k-x-ray-view')
        ->toHaveKey('title', 'X Ray')
        ->toHaveKey('props.cache', true)
        ->toHaveKey('props.overview', 5)
        ->toHaveKey('props.resource', 10)
        ->toHaveKey('props.view', 'page')
        ->toHaveKey('props.page.title', 'Site Title')
        ->and($view['props'])->toHaveKeys(['page', 'pages', 'files', 'breadcrumb'])
        ->and($view['breadcrumb']())->toBe([]);
});

it('renders the x-ray view for a page', function () {
    $view = (new MakeXRayView)($this->kirby)[0]['action']('hidden/nested');

    expect($view)
        ->toHaveKey('props.page.id', 'hidden/nested')
        ->and($view['breadcrumb']())
        ->toHaveCount(2)
        ->toHaveKey('1.link', 'x-ray/hidden/nested');
});

it('uses the configured overview type and limits', function () {
    App(options: [
        'beebmx.x-ray' => [
            ...require dirname(__DIR__, 2).'/extensions/options.php',
            'limit' => ['overview' => 3, 'resource' => 20],
            'overview' => FilterType::Files,
        ],
    ]);

    expect((new MakeXRayView)(App::instance())[0]['action']())
        ->toHaveKey('props.overview', 3)
        ->toHaveKey('props.resource', 20)
        ->toHaveKey('props.view', 'files');
});

it('accepts the overview type as a string', function (string $overview, string $view) {
    App(options: [
        'beebmx.x-ray' => [
            ...require dirname(__DIR__, 2).'/extensions/options.php',
            'overview' => $overview,
        ],
    ]);

    expect((new MakeXRayView)(App::instance())[0]['action']())
        ->toHaveKey('props.view', $view);
})->with([
    ['files', 'files'],
    ['Pages', 'pages'],
    ['page', 'page'],
    ['unknown', 'page'],
    ['', 'page'],
]);
