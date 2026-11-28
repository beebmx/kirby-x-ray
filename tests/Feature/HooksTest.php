<?php

use Beebmx\KirbyXRay\Actions\RequestXRayContent;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Filesystem\Dir;

beforeEach(function () {
    $this->tmp = sys_get_temp_dir().'/kirby-x-ray-hooks-'.getmypid();
    $this->hooks = require dirname(__DIR__, 2).'/extensions/hooks.php';

    $this->app = fn (array $options = []) => CachedApp(
        $this->tmp,
        options: $options,
        props: [
            'hooks' => $this->hooks,
            'users' => [['email' => 'admin@example.com', 'role' => 'admin']],
        ],
    );

    $this->kirby = ($this->app)();

    $this->warm = function (array $ids) {
        (new RequestXRayContent)();

        foreach ($ids as $id) {
            (new RequestXRayContent)($id);
        }
    };

    $this->cached = fn (?string $id = null) => isCached(
        $this->kirby,
        $id ? $this->kirby->page($id) : $this->kirby->site()
    );
});

afterEach(function () {
    Dir::remove($this->tmp);
});

it('clears the page, its parents and the site when a page changes', function () {
    ($this->warm)(['1-one', '1-one/1-nested', '1-one/1-nested/children-nested', '2-two']);

    $page = $this->kirby->page('1-one/1-nested/children-nested');
    $this->kirby->apply('page.update:before', ['page' => $page, 'values' => [], 'strings' => []], 'page');

    expect(($this->cached)('1-one/1-nested/children-nested'))->toBeFalse()
        ->and(($this->cached)('1-one/1-nested'))->toBeFalse()
        ->and(($this->cached)('1-one'))->toBeFalse()
        ->and(($this->cached)())->toBeFalse()
        ->and(($this->cached)('2-two'))->toBeTrue();
});

it('clears the parent of a new page', function () {
    ($this->warm)(['1-one', '2-two']);

    $page = new Page(['slug' => 'new-page', 'parent' => $this->kirby->page('1-one')]);
    $this->kirby->apply('page.create:before', ['page' => $page, 'input' => []], 'page');

    expect(($this->cached)('1-one'))->toBeFalse()
        ->and(($this->cached)())->toBeFalse()
        ->and(($this->cached)('2-two'))->toBeTrue();
});

it('clears the parents of a duplicated page', function () {
    ($this->warm)(['1-one', '1-one/1-nested', '2-two']);

    $this->kirby->apply('page.duplicate:before', [
        'originalPage' => $this->kirby->page('1-one/1-nested'),
        'input' => 'copy',
        'options' => [],
    ], 'originalPage');

    expect(($this->cached)('1-one'))->toBeFalse()
        ->and(($this->cached)())->toBeFalse()
        ->and(($this->cached)('2-two'))->toBeTrue();
});

it('clears the old and the new parent of a moved page', function () {
    ($this->warm)(['hidden', 'hidden/nested', '2-two', '1-one']);

    $this->kirby->apply('page.move:before', [
        'page' => $this->kirby->page('hidden/nested'),
        'parent' => $this->kirby->page('2-two'),
    ], 'page');

    expect(($this->cached)('hidden/nested'))->toBeFalse()
        ->and(($this->cached)('hidden'))->toBeFalse()
        ->and(($this->cached)('2-two'))->toBeFalse()
        ->and(($this->cached)())->toBeFalse()
        ->and(($this->cached)('1-one'))->toBeTrue();
});

it('ignores page actions that do not change the content', function (string $action) {
    ($this->warm)(['1-one']);

    $this->kirby->apply("page.{$action}:before", ['page' => $this->kirby->page('1-one')], 'page');

    expect(($this->cached)('1-one'))->toBeTrue();
})->with(['changeTemplate', 'changeNum', 'render']);

it('clears the page, its parents and the site when a file changes', function () {
    ($this->warm)(['1-one', '1-one/1-nested', '1-one/1-nested/children-nested', '2-two']);

    $file = $this->kirby->page('1-one/1-nested/children-nested')->file('empty.jpg');
    $this->kirby->apply('file.update:before', ['file' => $file, 'values' => [], 'strings' => []], 'file');

    expect(($this->cached)('1-one/1-nested/children-nested'))->toBeFalse()
        ->and(($this->cached)('1-one/1-nested'))->toBeFalse()
        ->and(($this->cached)('1-one'))->toBeFalse()
        ->and(($this->cached)())->toBeFalse()
        ->and(($this->cached)('2-two'))->toBeTrue();
});

it('clears the site when a site file changes', function () {
    ($this->warm)(['1-one']);

    $this->kirby->apply('file.update:before', [
        'file' => $this->kirby->site()->file('empty.jpg'),
        'values' => [],
        'strings' => [],
    ], 'file');

    expect(($this->cached)())->toBeFalse()
        ->and(($this->cached)('1-one'))->toBeTrue();
});

it('ignores user files', function () {
    ($this->warm)(['1-one']);

    $file = new File(['filename' => 'profile.jpg', 'parent' => $this->kirby->user('admin@example.com')]);
    $this->kirby->apply('file.create:before', ['file' => $file, 'upload' => null], 'file');

    expect(($this->cached)())->toBeTrue()
        ->and(($this->cached)('1-one'))->toBeTrue();
});

it('ignores file actions that do not change the content', function (string $action) {
    ($this->warm)(['2-two']);

    $file = $this->kirby->page('2-two')->file('empty.gif');
    $this->kirby->apply("file.{$action}:before", ['file' => $file], 'file');

    expect(($this->cached)('2-two'))->toBeTrue();
})->with(['changeTemplate', 'changeSort']);

it('does not replace the model of the action', function () {
    $page = $this->kirby->page('1-one');
    $file = $this->kirby->page('2-two')->file('empty.gif');

    expect($this->kirby->apply('page.update:before', ['page' => $page, 'values' => [], 'strings' => []], 'page'))
        ->toBe($page)
        ->and($this->kirby->apply('file.update:before', ['file' => $file, 'values' => [], 'strings' => []], 'file'))
        ->toBe($file);
});

it('keeps the cache when autoclean is disabled', function () {
    $this->kirby = ($this->app)([
        'beebmx.x-ray' => [
            ...require dirname(__DIR__, 2).'/extensions/options.php',
            'autoclean' => ['files' => false, 'pages' => false],
        ],
    ]);

    ($this->warm)(['2-two']);

    $page = $this->kirby->page('2-two');
    $this->kirby->apply('page.update:before', ['page' => $page, 'values' => [], 'strings' => []], 'page');
    $this->kirby->apply('file.update:before', ['file' => $page->file('empty.gif'), 'values' => [], 'strings' => []], 'file');

    expect(($this->cached)('2-two'))->toBeTrue()
        ->and(($this->cached)())->toBeTrue();
});
