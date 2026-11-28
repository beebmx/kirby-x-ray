<?php

use Beebmx\KirbyXRay\Enums\FilterType;

it('resolves a filter type from an enum', function (FilterType $type) {
    expect(FilterType::resolve($type))->toBe($type);
})->with(FilterType::cases());

it('resolves a filter type from a string', function (string $value, FilterType $type) {
    expect(FilterType::resolve($value))->toBe($type);
})->with([
    ['page', FilterType::Page],
    ['pages', FilterType::Pages],
    ['files', FilterType::Files],
    ['Files', FilterType::Files],
    [' pages ', FilterType::Pages],
]);

it('falls back to the page filter type', function (?string $value) {
    expect(FilterType::resolve($value))->toBe(FilterType::Page);
})->with(['unknown', '', null]);
