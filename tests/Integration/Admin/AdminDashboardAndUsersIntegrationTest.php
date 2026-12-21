<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ProductStatus;
use App\Enums\ReportStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms08Admin(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

test('guests and non admins cannot access admin dashboard and user routes', function () {
    $admin = ms08Admin();
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);
    $target = User::factory()->create();

    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    $this->get(route('admin.users.show', $target))->assertRedirect(route('login'));
    $this->patch(route('admin.users.update-status', $target), ['status' => 'suspended'])
        ->assertRedirect(route('login'));

    foreach ([$buyer, $seller] as $user) {
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.show', $target))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('admin.users.update-status', $target), ['status' => 'suspended'])
            ->assertForbidden();
    }

    expect($target->refresh()->status)->toBe(UserStatus::Active)
        ->and($admin->isAdmin())->toBeTrue()
        ->and(AuditLog::query()->count())->toBe(0);
});

test('suspended admins are rejected and logged out', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Suspended,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('admin dashboard summarizes users, active sellers, visible products, and open reports', function () {
    $admin = ms08Admin();
    $buyer = User::factory()->create();

    $activeSeller = User::factory()->create();
    $activeProfile = SellerProfile::factory()->create([
        'user_id' => $activeSeller->id,
        'status' => SellerStatus::Active,
    ]);
    $visibleProduct = Product::factory()->create([
        'seller_id' => $activeSeller->id,
        'status' => ProductStatus::Active,
    ]);
    Product::factory()->create([
        'seller_id' => $activeSeller->id,
        'status' => ProductStatus::Inactive,
    ]);

    $suspendedUserSeller = User::factory()->create(['status' => UserStatus::Suspended]);
    SellerProfile::factory()->create([
        'user_id' => $suspendedUserSeller->id,
        'status' => SellerStatus::Active,
    ]);
    Product::factory()->create([
        'seller_id' => $suspendedUserSeller->id,
        'status' => ProductStatus::Active,
    ]);

    $suspendedProfileSeller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $suspendedProfileSeller->id,
        'status' => SellerStatus::Suspended,
    ]);
    Product::factory()->create([
        'seller_id' => $suspendedProfileSeller->id,
        'status' => ProductStatus::Active,
    ]);

    Report::factory()->create([
        'reporter_id' => $buyer->id,
        'product_id' => $visibleProduct->id,
        'status' => ReportStatus::Open,
    ]);
    Report::factory()->create([
        'reporter_id' => $buyer->id,
        'product_id' => $visibleProduct->id,
        'status' => ReportStatus::Resolved,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard', false)
            ->where('summary.users', 5)
            ->where('summary.active_sellers', 1)
            ->where('summary.active_products', 1)
            ->where('summary.open_reports', 1),
        );

    expect($activeProfile->refresh()->isActive())->toBeTrue();
});

test('admin users list is paginated and exposes only safe summary fields', function () {
    $admin = ms08Admin();
    User::factory()->count(16)->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index', false)
            ->has('users.data', 15)
            ->where('users.meta.total', 17)
            ->where('users.meta.current_page', 1)
            ->has('users.links.next')
            ->has('users.data.0', fn (Assert $user) => $user
                ->has('id')
                ->has('name')
                ->has('email')
                ->where('role', 'buyer')
                ->where('role_label', 'Pembeli')
                ->where('status', 'active')
                ->where('status_label', 'Aktif')
                ->has('created_at')
                ->missing('password')
                ->missing('remember_token')
                ->missing('two_factor_secret')
                ->missing('two_factor_recovery_codes'),
            ),
        );

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 2)
            ->where('users.meta.current_page', 2),
        );
});

test('admin list queries reject unknown and invalid parameters', function (array $query) {
    $admin = ms08Admin();

    $this->actingAs($admin)
        ->get(route('admin.users.index', $query))
        ->assertSessionHasErrors();

    expect(true)->toBeTrue();
})->with([
    'unknown query' => [['role' => 'admin']],
    'invalid page zero' => [['page' => 0]],
    'invalid page string' => [['page' => 'abc']],
    'page above limit' => [['page' => 1001]],
]);

test('admin can view user detail with seller information and self management flag', function () {
    $admin = ms08Admin();
    $seller = User::factory()->create([
        'name' => 'Seller Profil',
        'phone' => '081234567890',
        'address' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]);
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Detail',
        'status' => SellerStatus::Suspended,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $seller))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/show', false)
            ->where('user.id', $seller->id)
            ->where('user.name', 'Seller Profil')
            ->where('user.email', $seller->email)
            ->where('user.phone', '081234567890')
            ->where('user.address', 'Semarang')
            ->where('user.latitude', '-6.9932000')
            ->where('user.longitude', '110.4203000')
            ->where('user.role_label', 'Pembeli')
            ->where('user.status_label', 'Aktif')
            ->where('user.seller.id', $profile->id)
            ->where('user.seller.seller_name', 'Tani Detail')
            ->where('user.seller.status', 'suspended')
            ->where('user.seller.status_label', 'Ditangguhkan')
            ->where('can_update_status', true)
            ->missing('user.password')
            ->missing('user.remember_token')
            ->missing('user.two_factor_secret')
            ->missing('user.two_factor_recovery_codes'),
        );

    $this->actingAs($admin)
        ->get(route('admin.users.show', $admin))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.id', $admin->id)
            ->where('user.role', 'admin')
            ->where('user.role_label', 'Admin')
            ->where('user.seller', null)
            ->where('can_update_status', false),
        );
});

test('admin can suspend and reactivate another user with audit records', function () {
    $admin = ms08Admin();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update-status', $target), ['status' => 'suspended'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.show', $target));

    expect($target->refresh()->status)->toBe(UserStatus::Suspended)
        ->and(AuditLog::query()->count())->toBe(1);

    $audit = AuditLog::query()->sole();

    expect($audit->actor_id)->toBe($admin->id)
        ->and($audit->action)->toBe(AuditAction::UserSuspended)
        ->and($audit->subject_type)->toBe(AuditSubject::User)
        ->and($audit->subject_id)->toBe($target->id)
        ->and($audit->metadata)->toBe([
            'previous_status' => 'active',
            'new_status' => 'suspended',
        ]);

    $this->actingAs($target)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->actingAs($admin)
        ->patch(route('admin.users.update-status', $target), ['status' => 'suspended'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.show', $target));

    expect(AuditLog::query()->count())->toBe(1);

    $this->actingAs($admin)
        ->patch(route('admin.users.update-status', $target), ['status' => 'active'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.show', $target));

    expect($target->refresh()->status)->toBe(UserStatus::Active)
        ->and(AuditLog::query()->count())->toBe(2);

    $latest = AuditLog::query()->latest('created_at')->orderByDesc('id')->firstOrFail();

    expect($latest->action)->toBe(AuditAction::UserActivated)
        ->and($latest->metadata)->toBe([
            'previous_status' => 'suspended',
            'new_status' => 'active',
        ]);
});

test('admin cannot change own status and admins can manage other admins', function () {
    $admin = ms08Admin();
    $otherAdmin = ms08Admin();

    $this->actingAs($admin)
        ->from(route('admin.users.show', $admin))
        ->patch(route('admin.users.update-status', $admin), ['status' => 'suspended'])
        ->assertForbidden();

    expect($admin->refresh()->status)->toBe(UserStatus::Active)
        ->and(AuditLog::query()->count())->toBe(0)
        ->and(Gate::forUser($admin)->allows('manageStatus', $admin))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('manageStatus', $otherAdmin))->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.users.update-status', $otherAdmin), ['status' => 'suspended'])
        ->assertRedirect(route('admin.users.show', $otherAdmin));

    expect($otherAdmin->refresh()->status)->toBe(UserStatus::Suspended);
});

test('user status update validates status and unknown fields without side effects', function (array $payload, array $errorFields) {
    $admin = ms08Admin();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.show', $target))
        ->patch(route('admin.users.update-status', $target), $payload)
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('admin.users.show', $target));

    expect($target->refresh()->status)->toBe(UserStatus::Active)
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'missing status' => [[], ['status']],
    'invalid status' => [['status' => 'deleted'], ['status']],
    'unknown role field' => [['status' => 'suspended', 'role' => 'admin'], ['role']],
    'unknown name field' => [['status' => 'suspended', 'name' => 'Hacker'], ['name']],
]);
