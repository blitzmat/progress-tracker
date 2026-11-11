# Progress Tracker — Copilot Instructions

## Stack

- **Laravel 13** (PHP 8.4), **Livewire 3 + Volt**, **Laravel Breeze** auth, **Tailwind CSS 3**, **Vite 8**
- **Local dev**: DDEV — site runs at `https://progress-tracker.ddev.site`
- **Package manager**: pnpm (not npm)
- **Database**: MariaDB 10.11 via DDEV in dev; SQLite in-memory for tests

## Commands

```bash
# Run all tests (clears config cache first)
composer test

# Run a single test file or filter by name (preferred — use --compact for cleaner output)
php artisan test --compact tests/Feature/ProfileTest.php
php artisan test --compact --filter=testName

# Start full dev environment (server + queue + pail + vite)
composer dev

# PHP linting / formatting — run after every PHP change
vendor/bin/pint --dirty

# Frontend
pnpm build
pnpm dev
```

## Architecture

The app is a personal progress tracker. The data model is:

```
User → Goal → Activity → Entry
                            └── Widget[]
```

- **Goal**: A high-level objective (e.g. "Learn guitar"). Has an optional `stage_id`.
- **Activity**: A trackable practice within a Goal (e.g. "Scales"). Stores `widget_settings` JSON for activity-level defaults (including AlphaTab music notation config).
- **Entry**: A single logged session — has `date`, `duration` (minutes), and `notes`.
- **Widget**: Attached to an **Entry** (not Activity). Typed by `WidgetType` enum (`metronome`, `finger_warmup`, `alpha_tab`). Stores a `settings` JSON column and a `position` integer.

All routes are under `routes/web.php`. There are **no dedicated controllers** — full-page Livewire components serve as route handlers directly (e.g. `Route::get('goals', \App\Livewire\Goals::class)`).

## Key Conventions

**Shared vs user-owned resources**: Queries for Goals and Activities always use an OR condition to include both user-specific records and "shared" records (`user_id IS NULL`):
```php
->where(function ($q) use ($user) {
    $q->where('user_id', $user->id)->orWhereNull('user_id');
})
```

**Livewire component pattern**: Each full-page component holds inline-edit state (`editingXxxId`, `editingXxx...`), delete confirmation state (`confirmingDeletionId`), and uses `session()->flash('message', ...)` for success feedback. Validation uses `$this->validate()` or `protected $rules`.

**Widget system**: `WidgetType` is a backed string enum in `app/Enums/WidgetType.php`. When adding a new widget type, add the case there and handle rendering in the corresponding Blade view. Widgets are created via `$entry->widgets()->create([...])`.

**AlphaTab**: The `@coderline/alphatab` JS library is excluded from Vite pre-bundling and split into its own chunk. Its soundfont (`sonivox.sf2`) is copied to `public/build/soundfont/` at build time. Activity-level AlphaTab defaults live in `activity.widget_settings['alpha_tab']`.

**Timer flow**: Dashboard manages a JS countdown timer via Alpine/Livewire events (`timer-completed`, `stop-timer`, `play-notification-sound`). On completion, `logEntryFromTimer()` creates the Entry and attaches any AlphaTab Widget.

**Testing**: Tests use SQLite in-memory (configured in `phpunit.xml`). Feature tests live in `tests/Feature/`; unit tests in `tests/Unit/`. Create tests with `php artisan make:test --phpunit {Name}`. Always use model factories; never insert raw data without them.

## PHP Code Style

- Always use curly braces for control structures, even single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public Foo $foo) {}`. Remove empty zero-arg `__construct()` unless it's private.
- Explicit return types and type hints on all methods: `function foo(User $user, ?string $bar = null): bool`.
- TitleCase for Enum cases: `case AlphaTab`, `case FingerWarmup`.
- Prefer PHPDoc blocks over inline comments; use array shape types in PHPDoc.

## Artisan Patterns

- Use `php artisan make:` for all new files; pass `--no-interaction` to skip prompts.
- When creating a new model, also generate its factory and seeder.
- Use named routes and the `route()` helper for all URL generation.

## Laravel Boost MCP Tools

The project has a `laravel-boost` MCP server configured in `.mcp.json`. Prefer these tools over shell commands when available:

- `database-query` — run read-only queries instead of tinker
- `database-schema` — inspect table structure before writing migrations
- `get-absolute-url` — resolve the correct URL (always use before sharing links)
- `browser-logs` — read recent browser errors/exceptions
- `search-docs` — fetch version-specific Laravel/Livewire/Volt docs before making changes

## Skills

Domain-specific skills live in `.github/skills/`. Activate the relevant skill before working in that domain (e.g., `volt-development` for Volt components, `livewire-development` for Livewire, `tailwindcss-development` for Tailwind).

## Workflow Rules

- Ask before making database schema changes or adding dependencies.
- Never commit secrets or remove failing tests.
- Run `composer test` before committing.
- Run `vendor/bin/pint --dirty` after any PHP changes.
- TDD: write a failing test first, then fix (especially for bugs).
- Do not create documentation files unless explicitly requested.

