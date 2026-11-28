<?php

use Beebmx\KirbyXRay\Actions\MakeXRayArea;
use Beebmx\KirbyXRay\Actions\RenderXRayButton;
use Kirby\Cms\App;
use Kirby\Panel\Ui\Button\ViewButton;

beforeEach(function () {
    App(props: [
        'roles' => [
            ['name' => 'admin'],
            ['name' => 'editor', 'permissions' => ['access' => ['x-ray' => false]]],
        ],
        'users' => [
            ['email' => 'admin@example.com', 'role' => 'admin'],
            ['email' => 'editor@example.com', 'role' => 'editor'],
        ],
    ]);
});

it('extends the kirby view button', function () {
    expect(new RenderXRayButton(page: App::instance()->page('hidden/nested')))
        ->toBeInstanceOf(ViewButton::class);
});

it('links to the x-ray view of the given page', function () {
    $button = new RenderXRayButton(page: App::instance()->page('hidden/nested'));

    expect($button)
        ->link->toBe('x-ray/hidden/nested')
        ->icon->toBe('x-ray-icon')
        ->text->toBe('X Ray')
        ->disabled->toBeFalse();
});

it('links to the site x-ray view without a page', function () {
    expect(new RenderXRayButton(page: null))
        ->link->toBe('x-ray');
});

it('uses the configured title and icon', function () {
    App(options: [
        'beebmx.x-ray' => [
            ...require dirname(__DIR__, 2).'/extensions/options.php',
            'icon' => 'bolt',
            'title' => 'Inspector',
        ],
    ]);

    expect(new RenderXRayButton(page: null))
        ->icon->toBe('bolt')
        ->text->toBe('Inspector');
});

it('renders as a view button component', function () {
    expect((new RenderXRayButton(page: App::instance()->page('hidden/nested')))->render())
        ->toHaveKey('component', 'k-view-button')
        ->toHaveKey('props.link', 'x-ray/hidden/nested')
        ->toHaveKey('props.text', 'X Ray');
});

it('resolves the area button for a page through kirby', function () {
    $kirby = App::instance();
    $kirby->impersonate('admin@example.com');

    $button = ViewButton::factory(
        button: (new MakeXRayArea)($kirby)['buttons']['x-ray'],
        name: 'x-ray',
        view: 'page',
        model: $page = $kirby->page('hidden/nested'),
    );

    expect($button)
        ->toBeInstanceOf(RenderXRayButton::class)
        ->link->toBe('x-ray/hidden/nested')
        ->disabled->toBeFalse();
});

it('disables the area button for users without x-ray access', function () {
    $kirby = App::instance();
    $kirby->impersonate('editor@example.com');

    $button = ViewButton::factory(
        button: (new MakeXRayArea)($kirby)['buttons']['x-ray'],
        name: 'x-ray',
        view: 'page',
        model: $kirby->page('hidden/nested'),
    );

    expect($button)->disabled->toBeTrue();
});
