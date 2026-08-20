# Livewire/Filament Repeater duplicate-row bug — minimal reproduction

Minimal, from-scratch reproduction for [livewire/livewire#10551](https://github.com/livewire/livewire/issues/10551).

## Symptom

Add/remove rows on any Filament `Repeater` field. The **first** add/delete cycle works
correctly. From the **second** cycle onward, clicking "Add" inserts **more than one** empty
row per click (one extra row per prior cycle), and eventually "Delete" stops removing rows
at all. No server error, no JS console error — purely a client-side desync between the DOM
and Livewire/Alpine's morph state.

This app has exactly one custom piece: `App\Filament\Resources\Documents\DocumentResource`
(`app/Filament/Resources/Documents/DocumentResource.php`), a completely stock Filament
resource with a `TextInput` and a plain `Repeater` — no custom JS, no custom Livewire
component, no relationships.

## Versions in this repro

- PHP 8.4.15
- Laravel 12.x
- Filament **4.12.6** (`composer.lock`)
- Livewire **3.8.5** (`composer.lock`, pulled in transitively via `filament/filament`)

The bug reproduces with any Filament 4.x version, as long as `livewire/livewire` is
`>= 3.7.13`. It does **not** reproduce on `livewire/livewire` `3.7.12`.

## Steps to reproduce

1. `composer install`
2. `cp .env.example .env` — defaults to SQLite, no DB server needed
3. `touch database/database.sqlite`
4. `php artisan key:generate`
5. `php artisan migrate`
6. `php artisan make:filament-user --name="Repro Admin" --email="admin@example.com" --password="password"`
7. Log in at `/admin/login` with the credentials from step 6
8. Go to `/admin/documents` → "Create" (or edit an existing record)
9. In the "Lines" repeater:
   - Click "Add" once → one row appears. OK.
   - Delete that row → row disappears. OK.
   - Click "Add" again → **two** rows appear instead of one.
   - Delete a row, click "Add" again → **three** rows appear.
   - The count of extra rows increases with every further add/delete cycle.
   - "Delete" eventually stops removing rows at all.

No page reload needed between steps — it's the same Livewire component instance,
same browser tab.

## Confirmed fix / workaround

Pin `livewire/livewire` to exactly `3.7.12` in `composer.json`:

```json
"require": {
    "livewire/livewire": "3.7.12"
}
```

then `composer update livewire/livewire --with-all-dependencies`. `filament/filament` can
stay on the latest `^4.x` — the Filament version does not matter, only the Livewire version.

## How this was bisected

Manual version bisection (`composer update livewire/livewire --with-all-dependencies` with an
exact pin + `php artisan optimize:clear` + full page reload per step) on a production app
narrowed the regression to exactly one patch release:

- `livewire/livewire` **3.7.12** → clean
- `livewire/livewire` **3.7.13** → broken

Confirmed broken on every version tested between 3.7.13 and 3.8.5 (current at the time of
writing). Filament version does not matter — reproduced identically on Filament 4.7.2 and
4.12.6.

`3.7.13` bundles two changes, either of which could be the cause:

- Livewire PR [#10160](https://github.com/livewire/livewire/pull/10160), "Fix blade compiler
  path resolution during optimize" — touches `SupportMorphAwareBladeCompilation`, the Blade
  precompiler for `@if`/`@foreach` morph markers. Setting
  `config('livewire.inject_morph_markers', false)` does **not** fix the bug, which makes this
  less likely to be the sole cause.
- Alpine.js bump **3.15.4 → 3.15.9** (including `@alpinejs/morph`) in the same release — the
  more likely candidate, since the morph plugin is directly involved, but not isolated
  further (Livewire vendors its own Alpine build, so there's no separate Composer constraint
  to pin against). The two most plausible individual Alpine commits in that range, if anyone
  wants to dig further, are `cfcd08d8` ("Fix x-ref crash during child-element morph") and
  `1535b946` ("Add reactive effect transactions").

## Why this repro exists

The original report was raised against a large production CRM, which made it hard for
maintainers to rule out app-specific causes. This repo is a from-scratch Laravel + Filament
install with a single stock `Repeater` field and nothing else, to confirm the bug is not
specific to any custom code, package combination, or browser/environment.
