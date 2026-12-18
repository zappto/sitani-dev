<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\SellerProfile;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Inertia\Testing\AssertableInertia as Assert;

function categoryAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

test('admins can list seeded categories with resource fields', function () {
    $this->seed(CategorySeeder::class);
    $admin = categoryAdmin();

    $this->actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/index')
            ->has('categories.data', 5)
            ->where('categories.meta.total', 5)
            ->has('categories.data.0', fn (Assert $category) => $category
                ->where('name', 'Beras dan hasil pangan')
                ->where('status', 'active')
                ->has('id')
                ->has('description')
                ->missing('created_at')
                ->missing('updated_at'),
            ),
        );
});

test('admins can create an active category', function () {
    $admin = categoryAdmin();

    $this->actingAs($admin)
        ->get(route('admin.categories.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('admin/categories/create'));

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => '  Rempah dan bumbu  ',
            'description' => '  Jahe, kunyit, dan bumbu dapur  ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories.index'));

    $category = Category::query()->where('name', 'Rempah dan bumbu')->firstOrFail();

    expect($category->description)->toBe('Jahe, kunyit, dan bumbu dapur')
        ->and($category->status)->toBe(CategoryStatus::Active);
});

test('category creation validates name, description, duplicates, and unknown fields', function (array $payload, array $errorFields) {
    $admin = categoryAdmin();
    Category::factory()->create(['name' => 'Sayuran']);

    $this->actingAs($admin)
        ->from(route('admin.categories.create'))
        ->post(route('admin.categories.store'), $payload)
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('admin.categories.create'));

    expect(Category::query()->count())->toBe(1);
})->with([
    'missing name' => [[], ['name']],
    'blank name' => [['name' => '   '], ['name']],
    'name too long' => [['name' => str_repeat('a', 101)], ['name']],
    'duplicate name' => [['name' => 'Sayuran'], ['name']],
    'description too long' => [['name' => 'Kategori Baru', 'description' => str_repeat('a', 501)], ['description']],
    'status rejected on create' => [['name' => 'Kategori Baru', 'status' => 'inactive'], ['status']],
    'unknown field rejected' => [['name' => 'Kategori Baru', 'user_id' => '123'], ['user_id']],
]);

test('admins can edit a category and update its status without self unique conflict', function () {
    $admin = categoryAdmin();
    $category = Category::factory()->create([
        'name' => 'Sayuran',
        'description' => 'Awal',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.categories.edit', $category))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/edit')
            ->where('category.id', $category->id)
            ->where('category.name', 'Sayuran')
            ->where('category.description', 'Awal')
            ->where('category.status', 'active'),
        );

    $this->actingAs($admin)
        ->patch(route('admin.categories.update', $category), [
            'name' => 'Sayuran Segar',
            'description' => '  Diperbarui  ',
            'status' => 'inactive',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.categories.index'));

    $category->refresh();

    expect($category->name)->toBe('Sayuran Segar')
        ->and($category->description)->toBe('Diperbarui')
        ->and($category->status)->toBe(CategoryStatus::Inactive);
});

test('category update rejects invalid status, duplicate names, and missing fields', function (array $payload, array $errorFields) {
    $admin = categoryAdmin();
    $category = Category::factory()->create(['name' => 'Sayuran']);
    Category::factory()->create(['name' => 'Buah-buahan']);

    $this->actingAs($admin)
        ->from(route('admin.categories.edit', $category))
        ->patch(route('admin.categories.update', $category), $payload)
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('admin.categories.edit', $category));

    $category->refresh();

    expect($category->name)->toBe('Sayuran')
        ->and($category->status)->toBe(CategoryStatus::Active);
})->with([
    'missing name' => [['description' => 'Tanpa nama', 'status' => 'active'], ['name']],
    'missing status' => [['name' => 'Sayuran', 'description' => 'Tanpa status'], ['status']],
    'invalid status' => [['name' => 'Sayuran', 'description' => null, 'status' => 'deleted'], ['status']],
    'duplicate other name' => [['name' => 'Buah-buahan', 'description' => null, 'status' => 'active'], ['name']],
    'unknown field' => [['name' => 'Sayuran', 'description' => null, 'status' => 'active', 'products_count' => 2], ['products_count']],
]);

test('non admins are denied access to category management routes', function () {
    $category = Category::factory()->create();
    $buyer = User::factory()->create();
    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);

    $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
    $this->get(route('admin.categories.create'))->assertRedirect(route('login'));
    $this->post(route('admin.categories.store'), ['name' => 'Tanpa Login'])->assertRedirect(route('login'));
    $this->get(route('admin.categories.edit', $category))->assertRedirect(route('login'));
    $this->patch(route('admin.categories.update', $category), ['name' => 'X', 'status' => 'active'])->assertRedirect(route('login'));

    foreach ([$buyer, $seller] as $user) {
        $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.categories.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.categories.store'), ['name' => 'Ditolak'])->assertForbidden();
        $this->actingAs($user)->get(route('admin.categories.edit', $category))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.categories.update', $category), ['name' => 'Ditolak', 'status' => 'inactive'])->assertForbidden();
    }

    expect($category->refresh()->name)->not->toBe('Ditolak');
});
