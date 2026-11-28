<?php

use Beebmx\KirbyXRay\Actions\RequestXRayContent;
use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Filesystem\Dir;
use Kirby\Toolkit\I18n;

beforeEach(function () {
    App();
    $this->xray = (new RequestXRayContent)();
});

it('can request all files')
    ->expect(fn () => $this->xray)
    ->toBeArray()
    ->not->toBeEmpty();

test('main path should contain summary files structure')
    ->expect(fn () => $this->xray)
    ->toHaveKeys(['page', 'pages', 'files', 'breadcrumb']);

test('nested paths should contain x-ray files structure')
    ->expect(fn () => $this->xray['pages'])
    ->each
    ->toHaveKeys(['page', 'pages', 'files', 'breadcrumb']);

test('a root page should contain basic page structure')
    ->expect(fn () => $this->xray['page'])
    ->toHaveKeys([
        'files', 'id', 'nice', 'pages', 'size', 'slug', 'status', 'title', 'label', 'icon', 'types', 'uid', 'url', 'panel', 'type',
    ]);

it('should load pages with drafts')
    ->expect(fn () => $this->xray['pages'])
    ->toHaveCount(6);

test('main children size can not be 0')
    ->expect(fn () => $this->xray['page']['pages']['size'])
    ->toBeGreaterThan(0);

test('main files size can not be 0')
    ->expect(fn () => $this->xray['page']['files']['size'])
    ->toBeGreaterThan(0);

test('main page contains file types')
    ->expect(fn () => $this->xray['page']['types'])
    ->toHaveKeys([
        'archive', 'audio', 'code', 'document', 'image', 'other', 'video',
    ]);

test('main page calculate file types sizes', function () {
    expect($this->xray['page']['types']['image'])
        ->toBeGreaterThan(222)
        ->and($this->xray['page']['types']['video'])
        ->toBeGreaterThan(0)
        ->and($this->xray['page']['types']['other'])
        ->toBeGreaterThan(0);
});

test('site breadcrumb should be empty')
    ->expect(fn () => $this->xray['breadcrumb'])
    ->toBeArray()
    ->toEqual([]);

test('requesting x-ray content does not change the collections of the pages', function () {
    $kirby = App::instance();
    (new RequestXRayContent)();

    expect($kirby->site()->childrenAndDrafts())->each->toBeInstanceOf(Page::class)
        ->and($kirby->site()->files())->each->toBeInstanceOf(File::class)
        ->and($kirby->page('1-one')->childrenAndDrafts())->each->toBeInstanceOf(Page::class)
        ->and($kirby->page('2-two/nested/nested')->files())->each->toBeInstanceOf(File::class);
});

it('can request x-ray content several times in the same request', function () {
    (new RequestXRayContent)();

    expect((new RequestXRayContent)('1-one'))->toHaveKey('page.id', '1-one')
        ->and((new RequestXRayContent)('1-one/1-nested'))->toHaveKey('page.id', '1-one/1-nested')
        ->and((new RequestXRayContent)())->toEqual($this->xray);
});

describe('labels', function () {
    beforeEach(function () {
        $this->tmp = sys_get_temp_dir().'/kirby-x-ray-labels-'.getmypid();
        CachedApp($this->tmp);

        // the app sets up I18n, so the translations are replaced afterwards
        $this->translations = I18n::$translations;
        $this->locale = I18n::$locale;

        I18n::$translations = [
            'en' => ['page' => 'Page', 'pages' => 'Pages', 'files' => 'Files'],
            'es' => ['page' => 'Página', 'pages' => 'Páginas', 'files' => 'Archivos'],
        ];
    });

    afterEach(function () {
        I18n::$translations = $this->translations;
        I18n::$locale = $this->locale;
        Dir::remove($this->tmp);
    });

    it('translates the labels to the language of the user', function () {
        I18n::$locale = 'es';

        expect((new RequestXRayContent)('1-one'))
            ->toHaveKey('page.label', 'Página')
            ->toHaveKey('page.pages.title', 'Páginas')
            ->toHaveKey('page.pages.label', 'Páginas')
            ->toHaveKey('page.files.title', 'Archivos')
            ->toHaveKey('page.files.label', 'Archivos')
            ->toHaveKey('pages.0.page.label', 'Página')
            ->toHaveKey('pages.0.page.files.label', 'Archivos');
    });

    it('does not cache the labels in the language of the first user', function () {
        I18n::$locale = 'es';
        (new RequestXRayContent)('1-one');

        I18n::$locale = 'en';

        expect(isCached(App::instance(), App::instance()->page('1-one')))->toBeTrue()
            ->and((new RequestXRayContent)('1-one'))
            ->toHaveKey('page.label', 'Page')
            ->toHaveKey('page.pages.label', 'Pages')
            ->toHaveKey('page.files.label', 'Files')
            ->toHaveKey('pages.0.page.label', 'Page');
    });
});
