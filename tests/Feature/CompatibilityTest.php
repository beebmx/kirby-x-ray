<?php

use Composer\Semver\Semver;
use Kirby\Cms\App;

beforeEach(function () {
    $this->composer = json_decode(file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);
});

it('declares the supported kirby versions')
    ->expect(fn () => $this->composer['extra']['kirby']['compatible'] ?? null)
    ->toBe('^6.0');

it('runs on a compatible kirby version', function () {
    expect(Semver::satisfies(App::version(), $this->composer['extra']['kirby']['compatible']))
        ->toBeTrue();
});

it('runs on a supported php version', function () {
    expect(Semver::satisfies(PHP_VERSION, $this->composer['require']['php']))
        ->toBeTrue();
});
