<?php

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('customer cannot access rbac route', function () {
    Permission::firstOrCreate(['name' => 'rbac.manage']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $user = User::factory()->create();
    $user->assignRole($customerRole);

    $this->actingAs($user)
        ->get('/rbac')
        ->assertForbidden();
});

test('overlapping booking time is rejected', function () {
    Permission::firstOrCreate(['name' => 'booking.create']);
    $role = Role::firstOrCreate(['name' => 'customer']);
    $role->givePermissionTo('booking.create');

    $user = User::factory()->create();
    $user->assignRole($role);

    $court = Court::create([
        'name' => 'Futsal A',
        'category' => 'Futsal',
        'price_per_hour' => 100000,
        'status' => 'available',
    ]);

    Booking::create([
        'booking_code' => 'BKG-TEST-001',
        'user_id' => $user->id,
        'court_id' => $court->id,
        'booking_date' => '2026-12-20',
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
        'total_price' => 200000,
        'status' => 'confirmed',
    ]);

    Livewire::actingAs($user)
        ->test('bookings.booking-index')
        ->set('court_id', $court->id)
        ->set('booking_date', '2026-12-20')
        ->set('start_time', '11:00')
        ->set('end_time', '13:00')
        ->call('save')
        ->assertHasErrors(['start_time']);
});

test('player can register and receives customer role', function () {
    Livewire::test('auth.register')
        ->set('name', 'Pemain Baru')
        ->set('email', 'pemain@test.local')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->call('register')
        ->assertHasNoErrors();

    $user = User::where('email', 'pemain@test.local')->first();
    expect($user)->not->toBeNull();
    expect($user->hasRole('customer'))->toBeTrue();
});

test('expired 15-minute hold does not block new booking', function () {
    Permission::firstOrCreate(['name' => 'booking.create']);
    $role = Role::firstOrCreate(['name' => 'customer']);
    $role->givePermissionTo('booking.create');

    $user = User::factory()->create();
    $user->assignRole($role);

    $court = Court::create([
        'name' => 'Futsal B',
        'category' => 'Futsal',
        'price_per_hour' => 120000,
        'status' => 'available',
    ]);

    Booking::create([
        'booking_code' => 'BKG-EXPIRED-001',
        'user_id' => $user->id,
        'court_id' => $court->id,
        'booking_date' => '2026-12-21',
        'start_time' => '14:00:00',
        'end_time' => '15:00:00',
        'total_price' => 120000,
        'status' => 'pending',
        'hold_expires_at' => now()->subMinute(),
    ]);

    Livewire::actingAs($user)
        ->test('bookings.booking-index')
        ->set('court_id', $court->id)
        ->set('booking_date', '2026-12-21')
        ->set('start_time', '14:00')
        ->set('end_time', '15:00')
        ->call('save')
        ->assertHasNoErrors();

    expect(Booking::where('booking_date', '2026-12-21')->count())->toBe(2);
});

test('player can upload payment proof and admin can approve or reject', function () {
    Storage::fake('public');

    foreach (['booking.view', 'booking.create', 'booking.edit'] as $perm) {
        Permission::firstOrCreate(['name' => $perm]);
    }
    $customerRole = Role::firstOrCreate(['name' => 'customer']);
    $customerRole->givePermissionTo(['booking.view', 'booking.create']);

    $adminRole = Role::firstOrCreate(['name' => 'super_admin']);
    $adminRole->givePermissionTo(['booking.view', 'booking.create', 'booking.edit']);

    $player = User::factory()->create();
    $player->assignRole($customerRole);

    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $court = Court::create([
        'name' => 'Badminton 1',
        'category' => 'Badminton',
        'price_per_hour' => 80000,
        'status' => 'available',
    ]);

    Livewire::actingAs($player)
        ->test('bookings.booking-index')
        ->set('court_id', $court->id)
        ->set('booking_date', '2026-12-22')
        ->set('start_time', '09:00')
        ->set('end_time', '10:00')
        ->call('save')
        ->assertHasNoErrors();

    $booking = Booking::where('user_id', $player->id)->firstOrFail();
    expect($booking->hold_expires_at)->not->toBeNull();

    Livewire::actingAs($player)
        ->test('bookings.booking-index')
        ->call('openPaymentModal', $booking->id)
        ->set('paymentProof', UploadedFile::fake()->image('bukti.jpg'))
        ->call('uploadPaymentProof')
        ->assertHasNoErrors();

    $booking->refresh();
    expect($booking->payment_proof_path)->not->toBeNull();

    Livewire::actingAs($admin)
        ->test('bookings.booking-index')
        ->call('openVerifyModal', $booking->id)
        ->call('approveBooking')
        ->assertHasNoErrors();

    $booking->refresh();
    expect($booking->status)->toBe('confirmed');
    expect($booking->verified_by)->toBe($admin->id);
});

test('authenticated admin pages render without component errors', function () {
    foreach (['court.view', 'booking.view', 'rbac.manage', 'user.manage'] as $perm) {
        Permission::firstOrCreate(['name' => $perm]);
    }
    $adminRole = Role::firstOrCreate(['name' => 'super_admin']);
    $adminRole->givePermissionTo(['court.view', 'booking.view', 'rbac.manage', 'user.manage']);

    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $this->actingAs($admin)->get('/')->assertOk();
    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get('/courts')->assertOk();
    $this->actingAs($admin)->get('/bookings')->assertOk();
    $this->actingAs($admin)->get('/rbac')->assertOk();
    $this->actingAs($admin)->get('/users')->assertOk();
});

test('user can login with valid credentials, sees error on invalid, and can logout', function () {
    $user = User::factory()->create([
        'email' => 'login@test.local',
        'password' => bcrypt('secret123'),
    ]);

    Livewire::test('auth.login')
        ->set('email', 'login@test.local')
        ->set('password', 'wrongpass')
        ->call('login')
        ->assertHasErrors(['email']);

    $this->assertGuest();

    Livewire::test('auth.login')
        ->set('email', 'login@test.local')
        ->set('password', 'secret123')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);

    $this->post('/logout')->assertRedirect(route('home'));
    $this->assertGuest();
});

test('court CRUD, validation, and bookings relationship work properly', function () {
    foreach (['court.view', 'court.create', 'court.edit', 'court.delete'] as $perm) {
        Permission::firstOrCreate(['name' => $perm]);
    }
    $role = Role::firstOrCreate(['name' => 'super_admin']);
    $role->givePermissionTo(['court.view', 'court.create', 'court.edit', 'court.delete']);

    $admin = User::factory()->create();
    $admin->assignRole($role);

    // Validation failure
    Livewire::actingAs($admin)
        ->test('courts.court-index')
        ->set('name', '')
        ->set('price_per_hour', -5000)
        ->call('save')
        ->assertHasErrors(['name', 'price_per_hour']);

    // Create
    Livewire::actingAs($admin)
        ->test('courts.court-index')
        ->call('create')
        ->set('name', 'Mini Soccer X')
        ->set('category', 'Mini Soccer')
        ->set('price_per_hour', 250000)
        ->set('status', 'available')
        ->call('save')
        ->assertHasNoErrors();

    $court = Court::where('name', 'Mini Soccer X')->firstOrFail();
    expect($court->bookings()->count())->toBe(0);

    // Update
    Livewire::actingAs($admin)
        ->test('courts.court-index')
        ->call('edit', $court->id)
        ->set('name', 'Mini Soccer Updated')
        ->set('status', 'maintenance')
        ->call('save')
        ->assertHasNoErrors();

    expect($court->fresh()->name)->toBe('Mini Soccer Updated');
    expect($court->fresh()->status)->toBe('maintenance');

    // Delete
    Livewire::actingAs($admin)
        ->test('courts.court-index')
        ->call('delete', $court->id);

    expect(Court::find($court->id))->toBeNull();
});

test('user manager and rbac role manager support CRUD and safety guards', function () {
    foreach (['rbac.manage', 'user.manage', 'court.view'] as $perm) {
        Permission::firstOrCreate(['name' => $perm]);
    }
    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
    $superAdminRole->givePermissionTo(['rbac.manage', 'user.manage', 'court.view']);

    $admin = User::factory()->create();
    $admin->assignRole($superAdminRole);

    // RBAC Create & Update & Delete
    Livewire::actingAs($admin)
        ->test('rbac.role-manager')
        ->call('create')
        ->set('name', 'kasir_test')
        ->set('selectedPermissions', ['court.view'])
        ->call('save')
        ->assertHasNoErrors();

    $kasirRole = Role::where('name', 'kasir_test')->firstOrFail();
    expect($kasirRole->hasPermissionTo('court.view'))->toBeTrue();

    Livewire::actingAs($admin)
        ->test('rbac.role-manager')
        ->call('edit', $kasirRole->id)
        ->set('name', 'kasir_updated')
        ->call('save')
        ->assertHasNoErrors();

    expect($kasirRole->fresh()->name)->toBe('kasir_updated');

    // Super admin role cannot be deleted
    Livewire::actingAs($admin)
        ->test('rbac.role-manager')
        ->call('delete', $superAdminRole->id);
    expect(Role::find($superAdminRole->id))->not->toBeNull();

    Livewire::actingAs($admin)
        ->test('rbac.role-manager')
        ->call('delete', $kasirRole->id);
    expect(Role::find($kasirRole->id))->toBeNull();

    // User Manager Create, Update, Delete & self-delete guard
    Livewire::actingAs($admin)
        ->test('users.user-manager')
        ->call('create')
        ->set('name', 'Managed User')
        ->set('email', 'managed@test.local')
        ->set('password', 'password123')
        ->set('selectedRole', 'super_admin')
        ->call('save')
        ->assertHasNoErrors();

    $managed = User::where('email', 'managed@test.local')->firstOrFail();

    Livewire::actingAs($admin)
        ->test('users.user-manager')
        ->call('edit', $managed->id)
        ->set('name', 'Managed User Updated')
        ->call('save')
        ->assertHasNoErrors();

    expect($managed->fresh()->name)->toBe('Managed User Updated');

    // Cannot delete self
    Livewire::actingAs($admin)
        ->test('users.user-manager')
        ->call('delete', $admin->id);
    expect(User::find($admin->id))->not->toBeNull();

    // Can delete other user
    Livewire::actingAs($admin)
        ->test('users.user-manager')
        ->call('delete', $managed->id);
    expect(User::find($managed->id))->toBeNull();
});

test('booking validation, admin reject releases slot, and owner dashboard calculates verified revenue', function () {
    foreach (['booking.view', 'booking.create', 'booking.edit', 'booking.delete'] as $perm) {
        Permission::firstOrCreate(['name' => $perm]);
    }
    $adminRole = Role::firstOrCreate(['name' => 'super_admin']);
    $adminRole->givePermissionTo(['booking.view', 'booking.create', 'booking.edit', 'booking.delete']);

    $customerRole = Role::firstOrCreate(['name' => 'customer']);
    $customerRole->givePermissionTo(['booking.view', 'booking.create']);

    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $player = User::factory()->create();
    $player->assignRole($customerRole);

    $court = Court::create([
        'name' => 'Futsal Utama',
        'category' => 'Futsal',
        'price_per_hour' => 150000,
        'status' => 'available',
    ]);

    // Invalid time range
    Livewire::actingAs($player)
        ->test('bookings.booking-index')
        ->set('court_id', $court->id)
        ->set('booking_date', now()->toDateString())
        ->set('start_time', '15:00')
        ->set('end_time', '14:00')
        ->call('save')
        ->assertHasErrors(['end_time']);

    // Create valid booking & reject by admin
    Livewire::actingAs($player)
        ->test('bookings.booking-index')
        ->set('court_id', $court->id)
        ->set('booking_date', now()->toDateString())
        ->set('start_time', '15:00')
        ->set('end_time', '16:00')
        ->call('save')
        ->assertHasNoErrors();

    $rejectedBooking = Booking::where('user_id', $player->id)->firstOrFail();

    Livewire::actingAs($admin)
        ->test('bookings.booking-index')
        ->call('openVerifyModal', $rejectedBooking->id)
        ->set('rejectionReason', 'Bukti buram')
        ->call('rejectBooking')
        ->assertHasNoErrors();

    expect($rejectedBooking->fresh()->status)->toBe('cancelled');
    expect($rejectedBooking->fresh()->rejection_reason)->toBe('Bukti buram');

    // Create confirmed booking for today
    Booking::create([
        'booking_code' => 'BKG-CONFIRMED-001',
        'user_id' => $player->id,
        'court_id' => $court->id,
        'booking_date' => now()->toDateString(),
        'start_time' => '17:00:00',
        'end_time' => '19:00:00',
        'total_price' => 300000,
        'status' => 'confirmed',
    ]);

    // Owner dashboard shows verified revenue = 300000 (excludes cancelled booking)
    Livewire::actingAs($admin)
        ->test('dashboard.owner-dashboard')
        ->assertViewHas('verifiedRevenue', 300000.0)
        ->assertViewHas('totalActiveCount', 1)
        ->assertViewHas('totalCancelledCount', 1);

    // Landing page search & slot selection integration
    auth()->logout();
    Livewire::test('landing.home-index')
        ->set('search', 'Futsal Utama')
        ->assertSee('Futsal Utama')
        ->call('selectSlot', $court->id, '20:00', '21:00')
        ->assertRedirect(route('login'));

    Livewire::actingAs($player)
        ->test('landing.home-index')
        ->call('selectSlot', $court->id, '20:00', '21:00')
        ->assertRedirect(route('bookings.index', [
            'court_id' => $court->id,
            'date' => now()->toDateString(),
            'start_time' => '20:00',
            'end_time' => '21:00',
        ]));

    // Delete booking
    Livewire::actingAs($admin)
        ->test('bookings.booking-index')
        ->call('delete', $rejectedBooking->id);

    expect(Booking::find($rejectedBooking->id))->toBeNull();
});