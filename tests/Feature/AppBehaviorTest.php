<?php

use App\Models\Setting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Js;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'manage-roles', 'guard_name' => 'web']);
});

// =========================================================================
// 1. Seasonal Effects
// =========================================================================

test('auto mode follows the month', function (int $month, ?string $expected) {
    expect(Setting::seasonalEffect(Carbon::create(2026, $month, 15)))->toBe($expected);
})->with([
    [12, 'snow'], [9, 'leaves'], [10, 'leaves'],
    [11, 'rain'], [1, 'rain'], [3, 'rain'], [4, null], [8, null],
]);

test('manual mode overrides the month and off disables it', function () {
    $june = Carbon::create(2026, 6, 15);

    Setting::create(['key' => 'seasonal_effect', 'value' => 'snow']);
    expect(Setting::seasonalEffect($june))->toBe('snow');

    Setting::where('key', 'seasonal_effect')->update(['value' => 'off']);
    expect(Setting::seasonalEffect(Carbon::create(2026, 12, 15)))->toBeNull();
});

test('admin can change the seasonal effect', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super-admin');
    $admin->givePermissionTo('manage-roles');

    $this->actingAs($admin)
        ->post(route('settings.seasonal'), ['seasonal_effect' => 'leaves'])
        ->assertRedirect();

    expect(Setting::where('key', 'seasonal_effect')->value('value'))->toBe('leaves');

    $this->actingAs($admin)
        ->post(route('settings.seasonal'), ['seasonal_effect' => 'fireworks'])
        ->assertSessionHasErrors('seasonal_effect');
});

test('effect renders on normal pages but not on the camera check-in page', function () {
    Setting::create(['key' => 'seasonal_effect', 'value' => 'snow']);

    $render = function (string $routeName) {
        $request = Request::create('/');
        $request->setRouteResolver(fn () => (new Route('GET', '/', []))->name($routeName));
        $this->app->instance('request', $request);

        return view('partials.seasonal-effect')->render();
    };

    expect($render('settings'))->toContain('id="seasonal-fx"')
        ->and($render('presence.index'))->not->toContain('seasonal-fx');
});

test('non-admin cannot change the seasonal effect', function () {
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('staff');

    $this->actingAs($user)
        ->post(route('settings.seasonal'), ['seasonal_effect' => 'off'])
        ->assertForbidden();

    expect(Setting::where('key', 'seasonal_effect')->exists())->toBeFalse();
});

// =========================================================================
// 2. Codespaces / Proxy URL Host Pinning
// =========================================================================

function bootBehindRewrittenHost(string $env, string $appUrl): void
{
    app()['env'] = $env;
    config(['app.url' => $appUrl]);
    url()->setRequest(Request::create('http://localhost:8000/inside'));
    (new AppServiceProvider(app()))->boot();
}

test('local https APP_URL pins generated URLs to the APP_URL host', function () {
    bootBehindRewrittenHost('local', 'https://demo-8000.app.github.dev');

    expect(route('login'))->toBe('https://demo-8000.app.github.dev/inside')
        ->and(asset('build/app.css'))->toBe('https://demo-8000.app.github.dev/build/app.css');
});

test('production keeps the request host', function () {
    bootBehindRewrittenHost('production', 'https://simass.example');

    expect(route('login'))->toBe('https://localhost:8000/inside');
});

// =========================================================================
// 3. JS Values Inside Blade Component Attributes
// =========================================================================

test('Js::from inside a component attribute renders a safe JS literal', function () {
    $name = 'O\'Neil "A"';
    $html = Blade::render('<x-button onclick="hapus({{ Js::from($name) }})">x</x-button>', compact('name'));

    expect($html)->toContain('onclick="hapus('.Js::from($name).')"');
});

// Blade tidak mengompilasi directive di dalam tag <x-...>: @js di sana sampai ke browser mentah.
test('no view uses @js inside a component tag', function () {
    $broken = collect(File::allFiles(resource_path('views')))->filter(function ($view) {
        preg_match_all('/<x-(?:"[^"]*"|\'[^\']*\'|[^"\'>]++)*+>/', $view->getContents(), $tags);

        return str_contains(implode($tags[0]), '@js(');
    })->map->getRelativePathname()->values()->all();

    expect($broken)->toBe([]);
});

test('views comply with Iconify, zero-dot, zero-gradient, zero-emoji, and accessible checkbox rules', function () {
    $views = collect(File::allFiles(resource_path('views')));

    $withLucide = $views->filter(fn ($v) => str_contains($v->getContents(), 'data-lucide='))
        ->map->getRelativePathname()->values()->all();
    expect($withLucide)->toBe([]);

    $withDots = $views->filter(fn ($v) => (bool) preg_match('/w-(?:1\.5|2) h-(?:1\.5|2) rounded-full|animate-ping|animate-pulse/', $v->getContents()))
        ->map->getRelativePathname()->values()->all();
    expect($withDots)->toBe([]);

    $withGradients = $views->filter(fn ($v) => (bool) preg_match('/bg-gradient-|bg-linear-/', $v->getContents()))
        ->map->getRelativePathname()->values()->all();
    expect($withGradients)->toBe([]);

    $withNestedCheckboxes = $views->filter(fn ($v) => (bool) preg_match('/<label\b[^>]*>(?:(?!<\/label>).)*?type="checkbox".*?<\/label>/s', $v->getContents()))
        ->map->getRelativePathname()->values()->all();
    expect($withNestedCheckboxes)->toBe([]);

    $withEmojis = $views->filter(fn ($v) => (bool) preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $v->getContents()))
        ->map->getRelativePathname()->values()->all();
    expect($withEmojis)->toBe([]);

    $withNativeDialogs = $views
        ->reject(fn ($v) => str_replace('\\', '/', $v->getRelativePathname()) === 'components/toast.blade.php')
        ->filter(fn ($v) => (bool) preg_match('/(?<![\w.$])(?:window\.)?(?:alert|confirm|prompt)\s*\(/', $v->getContents()))
        ->map->getRelativePathname()->values()->all();
    expect($withNativeDialogs)->toBe([]);

    $withUntitledConfirms = $views->filter(function ($v) {
        $content = $v->getContents();

        return preg_match('/\bdata-confirm=/', $content) && ! preg_match('/\bdata-confirm-title=/', $content);
    })->map->getRelativePathname()->values()->all();
    expect($withUntitledConfirms)->toBe([]);
});
