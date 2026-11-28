# Changelog

All notable changes to `X-Ray` will be documented in this file.

## 2.0.0 - 2026-11-27

### Breaking changes

- Requires Kirby 6 (`"compatible": "^6.0"`). Kirby 5 sites should stay on `1.x`
- Requires PHP 8.4 or newer, with support for PHP 8.4, 8.5 and 8.6

### Changed

- Rebuilt the Panel assets for Vue 3 with `kirbyup@4`
- Panel components now use `modelValue` and `update:modelValue` for `v-model`, the `#buttons` slot syntax, `k-dropdown` instead of `k-dropdown-content`, and no `.native` modifiers
- Updated the view button to `Kirby\Panel\Ui\Button\ViewButton`
- Upgraded to `pestphp/pest@5`
- Upgraded `getkirby/composer-installer`, `laravel/pint` and `spatie/ray` to their latest versions
- Added `extra.kirby.compatible` to `composer.json`
- `package.json` now requires Node.js 24 and has `dev`, `watch` and `build` scripts
- Updated the GitHub workflow with code style, PHP 8.4 – 8.6 lowest and stable dependencies, and Panel build jobs

### Fixed

- X-Ray no longer replaces the `files()` and `childrenAndDrafts()` collections of the pages it inspects with arrays, which broke any later use of them in the same request
- Changing a page or a file now clears the cache of all its parents too, not only the page itself and the site. The "Clear cache" button does the same
- Duplicating or moving a page now clears the cache of its parents and, when moved, of the new parent
- Changing a user file (e.g. an avatar) no longer clears the site cache
- The `beebmx.x-ray.overview` option accepts strings (`'files'`) as well as `FilterType` cases, instead of breaking the view
- The cache is stored per content language in multi-language sites
- The Panel labels are no longer cached in the language of the first user who opened X-Ray
- The overview list now uses the `beebmx.x-ray.limit.overview` option, like the pie chart
- The pie chart animates again between views. The Chart.js instance was wrapped in a Vue 3 reactive proxy, which broke its animations
- The pie chart is destroyed when leaving the view
- The view no longer breaks when the `overview` option points to `pages` or `files` and the page has none. It falls back to `page`
- The resources table goes back to the first page when the filter or the search changes, and both lists do when moving to another page, instead of showing an empty page
- Fixed the `files` and `pages` prop types of the view
- The pie chart shows an empty state when there is nothing to display, instead of an empty box
- The pie chart tooltip shows the type in the language of the user
- The resources table shows a message when a search or a filter has no results
- The pie chart no longer uses an invalid watch source for the highlighted item
- Error notifications show the error message when clearing the cache fails

### Added

- "Files by type" chart with the size and share of every file type
- "Pages by status" summary with the number and size of the listed, unlisted and draft pages
- Hovering a row of the overview highlights its slice in the pie chart, and hovering a slice highlights its row
- Clicking a slice of the pie chart opens its pages or files, or the X-Ray of that page
- "Share" column with the percentage of every resource in the overview and resources tables
- The resources table can be sorted by name, size and type
- The resources table can be filtered by file type, from its filter menu or by clicking a type in "Files by type"
- The names in the overview and resources tables open the X-Ray of a page or the Panel view of a file
- The pie chart tooltip shows the share of every slice
- The stats count up to their values and the table rows fade in when they change
- The animations are turned off when the system asks for reduced motion
- The slices of the pie chart are separated with the color of the box, so they fit the light and dark themes
- Tests for the Panel area, view, view button, permissions, cache clearing and Kirby compatibility
- Compatibility table in the README

## 1.0.5 - 2025-11-05

- Added FUNDING.yml

## 1.0.4 - 2025-10-07

- Fixed an error with hooks

## 1.0.3 - 2025-08-20

- Update plugin prefix to `beebmx.x-ray`

## 1.0.2 - 2025-08-19

- Added missing translation
- Fixed LICENSE

## 1.0.1 - 2025-08-19

- Fixed an issue with phpunit.dist.xml where the file was not included in the package

## 1.0.0 - 2025-08-19

- Initial release
