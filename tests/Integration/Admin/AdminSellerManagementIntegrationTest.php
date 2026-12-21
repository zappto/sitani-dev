<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms08SellerAdminUser(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

test('guests and non admins cannot access admin seller routes', function () {
    $profile = SellerProfile::factory()->create();
    $buyer = User::factory()->create();

    $this->get(route('admin.sellers.index'))->assertRedirect(route('login'));
    $this->patch(route('admin.sellers.update-status', $profile), ['status' => 'suspended'])
        ->assertRedirect(route('login'));

    $this->actingAs($buyer)->get(route('admin.sellers.index'))->assertForbidden();
    $this->actingAs($buyer)
        ->patch(route('admin.sellers.update-status', $profile), ['status' => 'suspended'])
        ->assertForbidden();
    $this->actingAs($profile->user)
        ->get(route('admin.sellers.index'))
        ->assertForbidden();
    $this->actingAs($profile->user)
        ->patch(route('admin.sellers.update-status', $profile), ['status' => 'suspended'])
        ->assertForbidden();

    expect($profile->refresh()->status)->toBe(SellerStatus::Active)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('admin seller list is paginated with user summary fields', function () {
    $admin = ms08SellerAdminUser();
    SellerProfile::factory()->count(16)->create();

    $this->actingAs($admin)
        ->get(route('admin.sellers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sellers/index', false)
            ->has('sellers.data', 15)
            ->where('sellers.meta.total', 16)
            ->has('sellers.data.0', fn (Assert $seller) => $seller
                ->has('id')
                ->has('user_id')
                ->has('seller_name')
                ->has('description')
                ->where('status', 'active')
                ->where('status_label', 'Aktif')
                ->has('contact')
                ->has('location')
                ->has('created_at')
                ->has('user', fn (Assert $user) => $user
                    ->has('id')
                    ->has('name')
                    ->has('email')
                    ->where('status', 'active')
                    ->where('status_label', 'Aktif')
                    ->missing('password')
                    ->missing('remember_token'),
                ),
            ),
        );

    $this->actingAs($admin)
        ->get(route('admin.sellers.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('sellers.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.sellers.index', ['status' => 'active']))
        ->assertSessionHasErrors();
});

test('suspending a seller hides catalog, public profile, and seller routes until reactivated', function () {
    $admin = ms08SellerAdminUser();
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Suspend',
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Suspend',
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1));

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->patch(route('admin.sellers.update-status', $profile), ['status' => 'suspended'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.sellers.index'));

    expect($profile->refresh()->status)->toBe(SellerStatus::Suspended)
        ->and(AuditLog::query()->count())->toBe(1);

    $audit = AuditLog::query()->sole();

    expect($audit->actor_id)->toBe($admin->id)
        ->and($audit->action)->toBe(AuditAction::SellerSuspended)
        ->and($audit->subject_type)->toBe(AuditSubject::SellerProfile)
        ->and($audit->subject_id)->toBe($profile->id)
        ->and($audit->metadata)->toBe([
            'previous_status' => 'active',
            'new_status' => 'suspended',
        ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
    $this->get(route('products.show', $product))->assertNotFound();
    $this->get(route('sellers.show', $profile))->assertNotFound();

    $this->actingAs($seller)->get(route('seller.products.index'))->assertForbidden();
    $this->actingAs($seller)->get(route('seller.orders.index'))->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('admin.sellers.update-status', $profile), ['status' => 'suspended'])
        ->assertRedirect(route('admin.sellers.index'));

    expect(AuditLog::query()->count())->toBe(1);

    $this->actingAs($admin)
        ->patch(route('admin.sellers.update-status', $profile), ['status' => 'active'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.sellers.index'));

    expect($profile->refresh()->status)->toBe(SellerStatus::Active)
        ->and(AuditLog::query()->count())->toBe(2);

    $latest = AuditLog::query()->latest('created_at')->orderByDesc('id')->firstOrFail();

    expect($latest->action)->toBe(AuditAction::SellerActivated)
        ->and($latest->metadata)->toBe([
            'previous_status' => 'suspended',
            'new_status' => 'active',
        ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
    $this->get(route('products.show', $product))->assertOk();
    $this->get(route('sellers.show', $profile))->assertOk();
    $this->actingAs($seller)->get(route('seller.products.index'))->assertOk();
});

test('seller status update validates status and rejects unknown fields', function (array $payload, array $errorFields) {
    $admin = ms08SellerAdminUser();
    $profile = SellerProfile::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.sellers.index'))
        ->patch(route('admin.sellers.update-status', $profile), $payload)
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('admin.sellers.index'));

    expect($profile->refresh()->status)->toBe(SellerStatus::Active)
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'missing status' => [[], ['status']],
    'invalid status' => [['status' => 'pending'], ['status']],
    'unknown user id' => [['status' => 'suspended', 'user_id' => '123'], ['user_id']],
    'unknown seller name' => [['status' => 'suspended', 'seller_name' => 'Hacked'], ['seller_name']],
]);
