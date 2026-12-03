<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */

// =========================================================================
// 1. Guest & Authentication Routing Guards
// =========================================================================

test('root serves public service landing page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Katalog Layanan');
});

test('login page is accessible at /inside with noindex and /login returns 404', function () {
    $this->get('/login')->assertNotFound();

    $this->get('/inside')
        ->assertStatus(200)
        ->assertSee('Username SSO')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('unauthenticated user is redirected to login page from protected routes', function () {
    $this->get('/presence/dashboard')
        ->assertRedirect('/inside');
});

test('authenticated user can access dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/presence/dashboard')
        ->assertStatus(200);
});

test('guest cannot access presence routes', function () {
    $this->get('/presence/')
        ->assertRedirect('/inside');

    $this->get('/presence/list')
        ->assertRedirect('/inside');

    $this->get('/presence/overtime')
        ->assertRedirect('/inside');
});

// =========================================================================
// 2. Login Throttling, Lockout Reset, Case-Insensitivity & Active Guard
// =========================================================================

test('login is throttled after 3 failed attempts and only admin can reset lockout', function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super-admin');

    $user = User::factory()->create([
        'username' => 'testuser',
        'email' => 'testuser@example.com',
        'password' => Hash::make('correct-password'),
        'is_active' => true,
    ]);
    $user->assignRole('staff');

    $throttleKey = 'login:testuser|127.0.0.1';
    RateLimiter::clear($throttleKey);

    $this->from('/inside')->post('/inside', [
        'username' => 'testuser',
        'password' => 'wrong-pass-1',
    ])->assertRedirect('/inside')->assertSessionHasErrors(['username']);
    expect(RateLimiter::attempts($throttleKey))->toBe(1);

    $this->from('/inside')->post('/inside', [
        'username' => 'testuser',
        'password' => 'wrong-pass-2',
    ])->assertRedirect('/inside');
    expect(RateLimiter::attempts($throttleKey))->toBe(2);

    $this->from('/inside')->post('/inside', [
        'username' => 'testuser',
        'password' => 'wrong-pass-3',
    ])->assertRedirect('/inside');
    expect(RateLimiter::tooManyAttempts($throttleKey, 3))->toBeTrue();

    // 4th attempt even with correct password is blocked due to lockout
    $res4 = $this->from('/inside')->post('/inside', [
        'username' => 'testuser',
        'password' => 'correct-password',
    ]);
    $res4->assertRedirect('/inside');
    $res4->assertSessionHasErrors(['username']);
    expect(session('errors')->first('username'))->toContain('Terlalu banyak percobaan login');

    // Public reset endpoint must not exist
    $this->post('/inside/reset-lockout', ['username' => 'testuser'])->assertNotFound();

    // Non-admin cannot reset lockout
    $this->actingAs($user)->post("/admin/users/{$user->id}/reset-lockout")->assertForbidden();
    $this->post('/logout');

    // Admin resets lockout from Admin Console (even from a different IP)
    $this->actingAs($admin)
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.50'])
        ->post("/admin/users/{$user->id}/reset-lockout")
        ->assertRedirect()
        ->assertSessionHas('success');
    expect(RateLimiter::tooManyAttempts($throttleKey, 3))->toBeFalse();
    $this->post('/logout');

    // Login succeeds after admin reset
    $this->from('/inside')->post('/inside', [
        'username' => 'testuser',
        'password' => 'correct-password',
    ])->assertRedirect('/portal');
    $this->assertAuthenticatedAs($user);
});

test('inactive staff or student staff cannot login and wrong password does not enumerate inactive status', function () {
    User::factory()->create([
        'username' => 'inactivestaff',
        'email' => 'inactive@example.com',
        'password' => Hash::make('password123'),
        'is_active' => false,
    ]);

    RateLimiter::clear('login:inactivestaff|127.0.0.1');

    // Wrong password returns generic error and increments rate limiter
    $this->from('/inside')->post('/inside', [
        'username' => 'inactivestaff',
        'password' => 'wrong-password',
    ])->assertRedirect('/inside')
        ->assertSessionHasErrors(['username' => 'Username atau password yang Anda masukkan salah.']);
    expect(RateLimiter::attempts('login:inactivestaff|127.0.0.1'))->toBe(1);

    // Correct password discloses inactive status without signing in
    $this->from('/inside')->post('/inside', [
        'username' => 'inactivestaff',
        'password' => 'password123',
    ])->assertRedirect('/inside')
        ->assertSessionHasErrors(['username' => 'Akun Anda berstatus nonaktif. Silakan hubungi administrator.']);
    $this->assertGuest();
});

test('login works case-insensitively with capital letter username or email', function () {
    $user = User::factory()->create([
        'name' => "Ma'ruf O'Connor",
        'username' => 'marufoconnor',
        'email' => 'maruf@student.telkomuniversity.ac.id',
        'password' => Hash::make('SecretPass123'),
        'is_active' => true,
    ]);

    $this->post('/inside', [
        'username' => '  MarufOConnor ',
        'password' => 'SecretPass123',
    ])->assertRedirect('/portal');
    $this->assertAuthenticatedAs($user);

    $this->post('/logout');

    $this->post('/inside', [
        'username' => 'MARUF@Student.TelkomUniversity.ac.id',
        'password' => 'SecretPass123',
    ])->assertRedirect('/portal');
    $this->assertAuthenticatedAs($user);
});

test('admin can toggle student staff active status and filter staff by status', function () {
    Role::findOrCreate('super-admin', 'web');
    $admin = User::factory()->create([
        'type' => 'Staf',
        'position' => 'Admin PuTI',
        'is_active' => true,
    ]);
    $admin->assignRole('super-admin');

    $student = User::factory()->create([
        'name' => 'Budi Santoso',
        'username' => 'budi123',
        'email' => 'budi@example.com',
        'type' => 'Student Staff',
        'position' => 'Network Support',
        'is_active' => true,
    ]);

    $this->actingAs($admin)->patch("/presence/student-staff/{$student->id}/toggle-status")
        ->assertRedirect();
    expect($student->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->patch("/presence/student-staff/{$student->id}/toggle-status");
    expect($student->fresh()->is_active)->toBeTrue();

    // Prevent self-deactivation
    $this->actingAs($admin)->patch("/presence/student-staff/{$admin->id}/toggle-status")
        ->assertSessionHasErrors(['error']);
    expect($admin->fresh()->is_active)->toBeTrue();

    User::factory()->create([
        'name' => 'Siti Aminah',
        'username' => 'siti123',
        'email' => 'siti@example.com',
        'type' => 'Student Staff',
        'position' => 'Web Developer',
        'is_active' => false,
    ]);

    $this->actingAs($admin)->get('/presence/student-staff?status=active')
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertDontSee('Siti Aminah');

    $this->actingAs($admin)->get('/presence/student-staff?status=inactive')
        ->assertOk()
        ->assertSee('Siti Aminah')
        ->assertDontSee('Budi Santoso');
});
