<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return array{0: User, 1: SellerProfile, 2: Product}
 */
function ms08ReportSellerWithProduct(): array
{
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Laporan',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ]);
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Bayam Laporan',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 5,
        'location' => 'Semarang',
    ]);

    return [$seller, $profile, $product];
}

test('guests are redirected to login when opening or submitting a report', function () {
    [, , $product] = ms08ReportSellerWithProduct();

    $this->get(route('reports.create', $product))->assertRedirect(route('login'));
    $this->post(route('reports.store', $product), [
        'reason' => ReportReason::Other->value,
        'details' => 'Tidak boleh',
    ])->assertRedirect(route('login'));

    expect(Report::query()->count())->toBe(0);
});

test('buyers and non-owner sellers can open the report form and create a report', function () {
    [$seller, , $product] = ms08ReportSellerWithProduct();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->get(route('reports.create', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/create', false)
            ->where('product.id', $product->id)
            ->where('product.name', 'Bayam Laporan')
            ->where('product.image_url', null)
            ->where('product.seller_name', 'Tani Laporan')
            ->has('reason_options', 3)
            ->where('reason_options.0.value', 'not_as_described')
            ->where('reason_options.2.label', 'Lainnya'),
        );

    $this->actingAs($buyer)
        ->post(route('reports.store', $product), [
            'reason' => 'not_as_described',
            'details' => '  Harga di foto berbeda  ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('products.show', $product));

    $report = Report::query()->sole();

    expect($report->reporter_id)->toBe($buyer->id)
        ->and($report->product_id)->toBe($product->id)
        ->and($report->product_name)->toBe('Bayam Laporan')
        ->and($report->reason)->toBe(ReportReason::NotAsDescribed)
        ->and($report->details)->toBe('Harga di foto berbeda')
        ->and($report->status)->toBe(ReportStatus::Open)
        ->and($report->handled_by)->toBeNull()
        ->and($report->handled_at)->toBeNull();

    $otherSeller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $otherSeller->id]);

    $this->actingAs($otherSeller)
        ->post(route('reports.store', $product), [
            'reason' => ReportReason::Prohibited->value,
            'details' => '   ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('products.show', $product));

    $secondReport = Report::query()
        ->where('reporter_id', $otherSeller->id)
        ->sole();

    expect($secondReport->reason)->toBe(ReportReason::Prohibited)
        ->and($secondReport->details)->toBeNull()
        ->and($report->reporter_id)->not->toBe($seller->id);
});

test('product detail exposes can_report only for authenticated non-owners', function () {
    [$seller, , $product] = ms08ReportSellerWithProduct();
    $buyer = User::factory()->create();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('product.can_report', false));

    $this->actingAs($seller)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('product.can_report', false));

    $this->actingAs($buyer)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.can_report', true)
            ->where('product.name', 'Bayam Laporan')
            ->where('product.seller.seller_name', 'Tani Laporan'),
        );
});

test('owners cannot report their own product', function () {
    [$seller, , $product] = ms08ReportSellerWithProduct();

    $this->actingAs($seller)
        ->get(route('reports.create', $product))
        ->assertForbidden();

    $this->actingAs($seller)
        ->post(route('reports.store', $product), [
            'reason' => ReportReason::Other->value,
        ])
        ->assertForbidden();

    expect(Report::query()->count())->toBe(0);
});

test('inactive products and products of suspended sellers cannot be reported', function () {
    [$seller, $profile, $product] = ms08ReportSellerWithProduct();
    $buyer = User::factory()->create();

    $product->status = ProductStatus::Inactive;
    $product->save();

    $this->actingAs($buyer)
        ->get(route('reports.create', $product))
        ->assertNotFound();
    $this->actingAs($buyer)
        ->post(route('reports.store', $product), ['reason' => ReportReason::Other->value])
        ->assertNotFound();

    $product->status = ProductStatus::Active;
    $product->save();
    $profile->status = SellerStatus::Suspended;
    $profile->save();

    $this->actingAs($buyer)
        ->get(route('reports.create', $product))
        ->assertNotFound();
    $this->actingAs($buyer)
        ->post(route('reports.store', $product), ['reason' => ReportReason::Other->value])
        ->assertNotFound();

    expect(Report::query()->count())->toBe(0);
    expect($seller->refresh()->sellerProfile->status)->toBe(SellerStatus::Suspended);
});

test('report submission validates reason, details, and rejects unknown fields', function (array $payload, array $errorFields) {
    [, , $product] = ms08ReportSellerWithProduct();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->from(route('reports.create', $product))
        ->post(route('reports.store', $product), $payload)
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('reports.create', $product));

    expect(Report::query()->count())->toBe(0);
})->with([
    'missing reason' => [['details' => 'Tanpa alasan'], ['reason']],
    'invalid reason' => [['reason' => 'spam'], ['reason']],
    'details too long' => [['reason' => 'other', 'details' => str_repeat('a', 501)], ['details']],
    'details not string' => [['reason' => 'other', 'details' => ['array']], ['details']],
    'unknown status' => [['reason' => 'other', 'status' => 'resolved'], ['status']],
    'unknown reporter' => [['reason' => 'other', 'reporter_id' => '123'], ['reporter_id']],
    'unknown handler' => [['reason' => 'other', 'handled_by' => '123'], ['handled_by']],
    'unknown product name' => [['reason' => 'other', 'product_name' => 'Palsu'], ['product_name']],
]);

test('report stores a product name snapshot that survives product renaming', function () {
    [, , $product] = ms08ReportSellerWithProduct();
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('reports.store', $product), [
            'reason' => ReportReason::NotAsDescribed->value,
            'details' => null,
        ])
        ->assertSessionHasNoErrors();

    $product->name = 'Bayam Baru';
    $product->save();

    $report = Report::query()->sole();

    expect($report->product_name)->toBe('Bayam Laporan')
        ->and($report->product->name)->toBe('Bayam Baru');
});
