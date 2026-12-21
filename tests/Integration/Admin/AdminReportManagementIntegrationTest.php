<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ProductStatus;
use App\Enums\ReportReason;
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

function ms08ReportAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

/**
 * @return array{0: User, 1: Product, 2: Report}
 */
function ms08ReportFixture(): array
{
    $reporter = User::factory()->create([
        'name' => 'Pelapor Produk',
        'email' => 'pelapor@example.com',
    ]);
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Dilaporkan',
        'status' => SellerStatus::Active,
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Dilaporkan',
        'status' => ProductStatus::Active,
    ]);
    $report = Report::factory()->create([
        'reporter_id' => $reporter->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'reason' => ReportReason::NotAsDescribed,
        'details' => 'Harga tidak sesuai',
        'status' => ReportStatus::Open,
    ]);

    return [$reporter, $product, $report];
}

test('guests and non admins cannot access admin report routes', function () {
    $admin = ms08ReportAdmin();
    [, , $report] = ms08ReportFixture();
    $buyer = User::factory()->create();
    $seller = User::factory()->create();

    $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
    $this->get(route('admin.reports.show', $report))->assertRedirect(route('login'));
    $this->patch(route('admin.reports.update', $report), [
        'status' => 'resolved',
    ])->assertRedirect(route('login'));

    foreach ([$buyer, $seller] as $user) {
        $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reports.show', $report))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.reports.update', $report), [
            'status' => 'resolved',
        ])->assertForbidden();
    }

    expect(Gate::forUser($admin)->allows('handle', $report))->toBeTrue()
        ->and(Gate::forUser($buyer)->allows('handle', $report))->toBeFalse()
        ->and($report->refresh()->status)->toBe(ReportStatus::Open)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('admin report list is paginated with reporter, product, and handling fields', function () {
    $admin = ms08ReportAdmin();
    $reporter = User::factory()->create([
        'name' => 'Pelapor List',
        'email' => 'pelapor-list@example.com',
    ]);
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani List Laporan',
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Produk Dilaporkan',
    ]);
    Report::factory()->count(16)->create([
        'reporter_id' => $reporter->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'reason' => ReportReason::Prohibited,
        'details' => 'Bukan hasil pertanian',
        'status' => ReportStatus::Open,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports/index', false)
            ->has('reports.data', 15)
            ->where('reports.meta.total', 16)
            ->has('reports.data.0', fn (Assert $report) => $report
                ->has('id')
                ->where('reason', 'prohibited')
                ->where('reason_label', 'Melanggar ketentuan')
                ->where('details', 'Bukan hasil pertanian')
                ->where('status', 'open')
                ->where('status_label', 'Menunggu')
                ->where('admin_note', null)
                ->has('created_at')
                ->where('handled_at', null)
                ->where('product_name', 'Produk Dilaporkan')
                ->where('reporter.id', $reporter->id)
                ->where('reporter.name', 'Pelapor List')
                ->where('reporter.email', 'pelapor-list@example.com')
                ->where('product.id', $product->id)
                ->where('product.name', 'Produk Dilaporkan')
                ->where('product.status', 'active')
                ->where('product.status_label', 'Aktif')
                ->where('product.seller_name', 'Tani List Laporan')
                ->where('handled_by', null),
            ),
        );

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('reports.data', 1));

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['status' => 'open']))
        ->assertSessionHasErrors();
});

test('admin can view report detail and resolve it with a note and audit', function () {
    $admin = ms08ReportAdmin();
    [$reporter, $product, $report] = ms08ReportFixture();

    $this->actingAs($admin)
        ->get(route('admin.reports.show', $report))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports/show', false)
            ->where('report.id', $report->id)
            ->where('report.reporter.id', $reporter->id)
            ->where('report.product.id', $product->id)
            ->where('report.reason', 'not_as_described')
            ->where('report.status', 'open')
            ->where('report.admin_note', null)
            ->where('report.handled_by', null),
        );

    $this->actingAs($admin)
        ->patch(route('admin.reports.update', $report), [
            'status' => 'resolved',
            'admin_note' => '  Sudah dihubungi Seller  ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reports.show', $report));

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Resolved)
        ->and($report->admin_note)->toBe('Sudah dihubungi Seller')
        ->and($report->handled_by)->toBe($admin->id)
        ->and($report->handled_at)->not->toBeNull()
        ->and(AuditLog::query()->count())->toBe(1);

    $audit = AuditLog::query()->sole();

    expect($audit->actor_id)->toBe($admin->id)
        ->and($audit->action)->toBe(AuditAction::ReportResolved)
        ->and($audit->subject_type)->toBe(AuditSubject::Report)
        ->and($audit->subject_id)->toBe($report->id)
        ->and($audit->metadata)->toBe([
            'previous_status' => 'open',
            'new_status' => 'resolved',
        ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.show', $report))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('report.status', 'resolved')
            ->where('report.status_label', 'Selesai')
            ->where('report.admin_note', 'Sudah dihubungi Seller')
            ->where('report.handled_by.id', $admin->id)
            ->where('report.handled_by.name', $admin->name)
            ->has('report.handled_at'),
        );
});

test('admin can dismiss a report with a blank note stored as null', function () {
    $admin = ms08ReportAdmin();
    [, , $report] = ms08ReportFixture();

    $this->actingAs($admin)
        ->patch(route('admin.reports.update', $report), [
            'status' => 'dismissed',
            'admin_note' => '   ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reports.show', $report));

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Dismissed)
        ->and($report->admin_note)->toBeNull()
        ->and($report->handled_by)->toBe($admin->id)
        ->and($report->handled_at)->not->toBeNull()
        ->and(AuditLog::query()->sole()->action)->toBe(AuditAction::ReportDismissed);
});

test('handled reports cannot be handled again', function () {
    $admin = ms08ReportAdmin();
    [, , $report] = ms08ReportFixture();
    $report->status = ReportStatus::Resolved;
    $report->save();

    $this->actingAs($admin)
        ->from(route('admin.reports.show', $report))
        ->patch(route('admin.reports.update', $report), [
            'status' => 'dismissed',
            'admin_note' => 'Ubah keputusan',
        ])
        ->assertSessionHasErrors('status')
        ->assertRedirect(route('admin.reports.show', $report));

    expect($report->refresh()->status)->toBe(ReportStatus::Resolved)
        ->and($report->admin_note)->toBeNull()
        ->and($report->handled_by)->toBeNull()
        ->and(AuditLog::query()->count())->toBe(0);
});

test('report handling validates target status, note length, and unknown fields', function (array $payload, array $errorFields) {
    $admin = ms08ReportAdmin();
    [, , $report] = ms08ReportFixture();

    $this->actingAs($admin)
        ->from(route('admin.reports.show', $report))
        ->patch(route('admin.reports.update', $report), $payload)
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('admin.reports.show', $report));

    expect($report->refresh()->status)->toBe(ReportStatus::Open)
        ->and($report->admin_note)->toBeNull()
        ->and($report->handled_by)->toBeNull()
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'missing status' => [['admin_note' => 'Catatan'], ['status']],
    'open target' => [['status' => 'open'], ['status']],
    'invalid status' => [['status' => 'closed'], ['status']],
    'note too long' => [['status' => 'resolved', 'admin_note' => str_repeat('a', 501)], ['admin_note']],
    'note not string' => [['status' => 'resolved', 'admin_note' => ['array']], ['admin_note']],
    'unknown handled_by' => [['status' => 'resolved', 'handled_by' => '123'], ['handled_by']],
    'unknown reporter' => [['status' => 'resolved', 'reporter_id' => '123'], ['reporter_id']],
    'unknown product name' => [['status' => 'resolved', 'product_name' => 'Palsu'], ['product_name']],
]);

test('admin report list keeps snapshot when reporter and product are gone', function () {
    $admin = ms08ReportAdmin();
    [$reporter, $product, $report] = ms08ReportFixture();

    $product->delete();
    $reporter->delete();

    $this->actingAs($admin)
        ->get(route('admin.reports.show', $report))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('report.id', $report->id)
            ->where('report.product_name', 'Bayam Dilaporkan')
            ->where('report.reporter', null)
            ->where('report.product', null),
        );

    $this->actingAs($admin)
        ->patch(route('admin.reports.update', $report), [
            'status' => 'dismissed',
            'admin_note' => 'Produk sudah tidak ada',
        ])
        ->assertSessionHasNoErrors();

    expect($report->refresh()->status)->toBe(ReportStatus::Dismissed)
        ->and(AuditLog::query()->count())->toBe(1);
});
