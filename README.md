# Beehive UI Shell

Install `vnrlabs/ui-shell` with Composer in a Laravel 13 web host on PHP 8.5. Laravel discovers its service provider and registers views and translations under `ui-shell::`. Access to protected routes stays with the host and the owning package.

UI Shell requires Platform Foundation and the neutral Hook Contracts. Bind a host-selected `HookDispatcher` for contributed slots. The Composer test harness works independently of Identity, user management, menu persistence and a concrete hook runtime.

Run `composer validate --strict --no-check-lock`, `composer --working-dir=tests/ci test` and `UI_SHELL_TEST_API_ONLY=1 composer --working-dir=tests/ci test` from this package directory. The API-only check installs Foundation in a separate host. Include the shell's `resources/css/shell.css` from the host's Vite entry when using the built-in layouts.

Extend `ui-shell::layouts.public` or `ui-shell::layouts.admin` and define `content` with `@section`. Both layouts support `header`, `navigation`, `footer`, and the `head` and `scripts` stacks. Pass plain `pageTitle` view data for the document title. The admin frame includes a sidebar that stacks above content on smaller screens.

Set `ui-shell.brand` in the host configuration or use the host's application name. Put view overrides under `resources/views/vendor/ui-shell`. Import the package stylesheet from the host's Tailwind/Vite input and list the host entry in `ui-shell.vite_entries`. Hosts supply their own assets when overriding the layout. Empty entries allow headless rendering and isolated tests.

Implement `NavigationContributor::items()` and tag the contributor class with `NavigationContributor::class` in a service provider. Each `NavigationItem` supplies a stable namespaced key, owning package, area, section and translated label key. Set `parent` to attach a child to any declared key in the same area. Named routes must be registered when the menu is rendered. Lower priorities sort first, and keys break ties. Hosts can replace the `NavigationRegistry` binding and reuse `NavigationTree::order()` to validate and order their definitions.

Use `<x-ui-shell::navigation area="public" />` or the equivalent for `admin` in a layout. Section headings use `ui-shell::navigation.sections.<key>` when the host supplies a translation. A child stays under its parent in the menu. When the shell admin pages are enabled, contributors can attach admin items with `parent: 'ui-shell.administration'`. The shared Administration group appears when at least one descendant is visible. Route-less groups with no visible descendants are hidden. Configure the routes so links can be generated without page-specific parameters. A denied Gate ability hides the full branch. Enforce authorization separately on each protected route and action.

Declare a slot with `<x-ui-shell::ui-slot name="example.details.sections" :arguments="['recordId' => $id]" />`. Bind a neutral hook dispatcher and append `new UiSection('example::panels.summary', ['summary' => $summary], 'example.view')` in an ordinary filter. The shell validates the final list, checks optional Gate abilities and renders each namespaced Blade view with its supplied data in filter order. Keep credentials out of argument and view data. Contributors own data access and route authorization.

Enable the dashboard and platform settings routes with `ui-shell.admin.enabled = true`. The default prefix is `admin`; optionally set `ui-shell.admin.guard` to a named host guard. Both pages use Laravel's `web` and `auth` middleware. Configure the host's login redirect for guest browser requests. Dashboard contributors use `ui-shell.admin.dashboard.sections`; settings contributors use `ui-shell.settings.sections`.

A theme Composer package can implement `UiTheme` and register its namespaced Blade views and assets with Laravel. Set the implementation class under `ui-shell.theme`. Keep the standard `content`, `header`, `navigation`, and `footer` regions, render the shell navigation for the relevant area, preserve the skip link target, and keep the asset stacks available. Business views should extend the stable shell entry points. If the configured theme cannot be resolved or a declared Blade layout is missing, UI Shell logs `ui-shell::theme.fallback` with the setting, class and reason, and uses both default layouts. Correct the logged setting or register the missing view.

For a local checkout with the repository's frontend dependencies installed, verify the default stylesheet using `npm exec -- vite build --config tests/vite.config.mjs --outDir /tmp/beehive-ui-shell-assets` from the repository root. GitHub Actions runs the clean web and API-only package checks and builds the shell's standalone Tailwind input.

## Standalone CI

Run `composer --working-dir=tests/ci test` with PHP 8.5, Git and Composer. The test fixture fetches the pinned standalone dependencies into a temporary directory. Development aliases exist only in the clean consumer fixture. See [migration provenance](MIGRATION_PROVENANCE.md) for the original source revision.
