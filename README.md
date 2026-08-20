# Livewire/Filament Repeater duplicate-row bug — minimal reproduction

Minimal, from-scratch reproduction for [livewire/livewire#10551](https://github.com/livewire/livewire/issues/10551).

## Symptom

Add/remove rows on a Filament `Repeater` field that contains a masked (`->mask()`) input.
The **first** add/delete cycle works correctly. From the **second** cycle onward, clicking
"Add" inserts **more than one** empty row per click (one extra row per prior cycle), and
eventually "Delete" stops removing rows at all. No server error, no JS console error —
purely a client-side desync between the DOM and Livewire/Alpine's morph state.

## The isolated trigger

This repo ships **two** near-identical Filament resources so the difference can be compared
directly, side by side, in the same app:

| Resource | Route | Amount field | Reproduces? |
|---|---|---|---|
| `DocumentResource` | `/admin/documents` | `->mask(RawJs::make("$money($input, ',', '.', 2)"))` | **Yes** |
| `PlainDocumentResource` | `/admin/plain-documents` | plain `->numeric()`, no mask | No |

Both use a stock `Filament\Forms\Components\Repeater` with `->relationship()`, on a regular
full-page Create/Edit form (not a modal). The **only** difference between the two is the
`->mask()` call on one `TextInput` inside the repeater. `->mask()` is a plain Filament API —
it applies Alpine's `x-mask` plugin to the input, here via the `$money` Alpine magic that
ships bundled in `filament/forms`' own compiled JS. No project-specific/custom component is
involved.

Further isolation (see "How this was bisected" below): `->live()` / `->afterStateUpdated()`
are **not** required to reproduce the bug — a Repeater field with `->mask()` and nothing else
reactive attached is sufficient on its own. Whether the Repeater is `->relationship()`-backed
or backed by a plain array/JSON column does not matter either — both were confirmed broken.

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
8. Go to `/admin/documents` → "Create" (a full-page form at `/admin/documents/create`,
   not a modal)
9. In the "Lines" repeater:
   - Click "Add" once → one row appears. OK.
   - Delete that row → row disappears. OK.
   - Click "Add" again → **two** rows appear instead of one.
   - Delete a row, click "Add" again → **three** rows appear.
   - The count of extra rows increases with every further add/delete cycle.
   - "Delete" eventually stops removing rows at all.
   - No typing in the masked field is needed — pure add/delete clicks trigger it.

For comparison, repeat the same steps at `/admin/plain-documents` → "Create" — this one
stays clean indefinitely.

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

Alternatively (if pinning Livewire isn't an option): avoid `->mask()` on fields inside a
`Repeater`.

## How this was bisected

### Version bisection

Manual version bisection (`composer update livewire/livewire --with-all-dependencies` with an
exact pin + `php artisan optimize:clear` + full page reload per step) on a production app
narrowed the regression to exactly one patch release:

- `livewire/livewire` **3.7.12** → clean
- `livewire/livewire` **3.7.13** → broken

Confirmed broken on every version tested between 3.7.13 and 3.8.5. Filament version does not
matter — reproduced identically on Filament 4.7.2 and 4.12.6.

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

### Feature bisection (this repro)

The original report described the bug as reproducing with "a stock `Repeater`, no custom
code" against a large production CRM. To confirm that claim and rule out app-specific causes,
the same feature was rebuilt from scratch, one variable at a time, in this from-scratch app
and cross-checked against the production CRM (temporarily un-pinning Livewire back to `3.8.5`
there to compare):

1. A `--simple` (modal Create/Edit) resource with a plain array-backed `Repeater`, no mask,
   no `live()` → clean, many cycles, in both apps.
2. A regular full-page Create/Edit resource (not modal) with a `->relationship()`-backed
   `Repeater`, no mask, no `live()` → still clean, in both apps.
3. Same, plus `->live(onBlur: true)` / `->afterStateUpdated()` on the repeater and on a
   plain (unmasked) numeric field, recalculating a sibling field on every blur → still
   clean.
4. Same, but the numeric field now uses `->mask()` (the project's money-mask pattern) →
   **reproduces**, in both apps.
5. Same as (4) but with `->live()` / `->afterStateUpdated()` removed entirely, leaving only
   the masked field → **still reproduces**. This ruled out the `live()`/`afterStateUpdated()`
   chain as a necessary ingredient.
6. An identical `Repeater` with the same field left unmasked (`PlainDocumentResource` in
   this repo) → clean, confirming the mask itself is what triggers it.

So the minimal reproducible ingredient is: **a Filament `Repeater` containing a field with
`->mask()`, on `livewire/livewire >= 3.7.13`.** Everything else in the original report
(the `live()`/`afterStateUpdated()` recalculation chain, `->relationship()` vs. plain-array
state, full-page vs. modal forms) turned out not to matter.

## Why this repro exists

The original report was raised against a large production CRM, which made it hard for
maintainers to rule out app-specific causes. This repo isolates the bug down to a single
Filament API call (`->mask()` on a `Repeater` field) in a from-scratch install, with a
side-by-side control resource that does not reproduce it.
