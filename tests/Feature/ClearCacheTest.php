<?php

use Beebmx\KirbyXRay\Actions\ClearCache;
use Beebmx\KirbyXRay\Actions\GetHashBy;
use Beebmx\KirbyXRay\Actions\RequestXRayContent;
use Kirby\Cache\FileCache;
use Kirby\Filesystem\Dir;

beforeEach(function () {
    $this->tmp = sys_get_temp_dir().'/kirby-x-ray-'.getmypid();
    $this->kirby = CachedApp($this->tmp);
    $this->cache = $this->kirby->cache('beebmx.x-ray');
});

afterEach(function () {
    Dir::remove($this->tmp);
});

it('uses a file cache', function () {
    expect($this->cache)->toBeInstanceOf(FileCache::class);
});

it('stores the x-ray content in the cache', function () {
    $page = $this->kirby->page('hidden/nested');

    (new RequestXRayContent)($page);

    expect($this->cache->get((new GetHashBy)($page)))
        ->toBeArray()
        ->toHaveKey('page.id', 'hidden/nested');
});

it('clears the cache of a page', function () {
    $page = $this->kirby->page('hidden/nested');
    (new RequestXRayContent)($page);

    expect((new ClearCache)($this->kirby, $page))->toBe(['success' => true])
        ->and(isCached($this->kirby, $page))->toBeFalse();
});

it('clears the cache of a page by id', function () {
    (new RequestXRayContent)('hidden/nested');

    expect((new ClearCache)($this->kirby, 'hidden/nested'))->toBe(['success' => true])
        ->and(isCached($this->kirby, $this->kirby->page('hidden/nested')))->toBeFalse();
});

it('clears the cache of the site', function () {
    (new RequestXRayContent)();

    expect((new ClearCache)($this->kirby, $this->kirby->site()))->toBe(['success' => true])
        ->and(isCached($this->kirby, $this->kirby->site()))->toBeFalse();
});

it('clears the cache of the parents and the site of a page', function () {
    $ids = ['1-one', '1-one/1-nested', '1-one/1-nested/children-nested'];

    foreach ($ids as $id) {
        (new RequestXRayContent)($id);
    }

    (new RequestXRayContent)();
    (new RequestXRayContent)('2-two');

    (new ClearCache)($this->kirby, '1-one/1-nested/children-nested');

    foreach ($ids as $id) {
        expect(isCached($this->kirby, $this->kirby->page($id)))->toBeFalse();
    }

    expect(isCached($this->kirby, $this->kirby->site()))->toBeFalse()
        ->and(isCached($this->kirby, $this->kirby->page('2-two')))->toBeTrue();
});

it('keeps the cache of the children of a page', function () {
    (new RequestXRayContent)('1-one/1-nested');

    (new ClearCache)($this->kirby, '1-one');

    expect(isCached($this->kirby, $this->kirby->page('1-one/1-nested')))->toBeTrue();
});

it('reports when there is nothing to clear', function () {
    expect((new ClearCache)($this->kirby, 'hidden/nested'))->toBe(['success' => false]);
});

it('reports the requested page even when only its parents were cached', function () {
    (new RequestXRayContent)('hidden');

    expect((new ClearCache)($this->kirby, 'hidden/nested'))->toBe(['success' => false])
        ->and(isCached($this->kirby, $this->kirby->page('hidden')))->toBeFalse();
});

it('uses different cache keys for the site and pages', function () {
    expect((new GetHashBy)($this->kirby->site()))
        ->not->toBe((new GetHashBy)($this->kirby->page('hidden/nested')));
});

it('uses different cache keys for every language', function () {
    $page = $this->kirby->page('hidden/nested');

    expect((new GetHashBy)($page, 'en'))
        ->not->toBe((new GetHashBy)($page, 'es'))
        ->not->toBe((new GetHashBy)($page));
});

it('keeps the cache keys of single language sites', function () {
    expect((new GetHashBy)($this->kirby->page('hidden/nested')))
        ->toBe(hash('sha256', 'page:hidden/nested'))
        ->and((new GetHashBy)($this->kirby->site()))
        ->toBe(hash('sha256', 'site'));
});

describe('multi-language', function () {
    beforeEach(function () {
        $this->kirby = CachedApp(
            $this->tmp,
            options: ['languages' => true],
            props: ['languages' => [
                ['code' => 'en', 'name' => 'English', 'default' => true],
                ['code' => 'es', 'name' => 'Español'],
            ]],
        );
    });

    it('caches the content of every language separately', function () {
        $page = $this->kirby->page('hidden/nested');

        foreach (['en', 'es'] as $language) {
            $this->kirby->setCurrentLanguage($language);
            (new RequestXRayContent)($page);
        }

        expect(isCached($this->kirby, $page, 'en'))->toBeTrue()
            ->and(isCached($this->kirby, $page, 'es'))->toBeTrue()
            ->and(isCached($this->kirby, $page))->toBeFalse();
    });

    it('clears the cache of every language', function () {
        $page = $this->kirby->page('hidden/nested');

        foreach (['en', 'es'] as $language) {
            $this->kirby->setCurrentLanguage($language);
            (new RequestXRayContent)($page);
            (new RequestXRayContent)();
        }

        expect((new ClearCache)($this->kirby, $page))->toBe(['success' => true]);

        foreach (['en', 'es'] as $language) {
            expect(isCached($this->kirby, $page, $language))->toBeFalse()
                ->and(isCached($this->kirby, $this->kirby->site(), $language))->toBeFalse();
        }
    });
});
