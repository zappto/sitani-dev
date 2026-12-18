<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\UpdateSellerProfile;
use App\Data\SellerProfileData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\SellerProfileRequest;
use App\Http\Resources\SellerProfileResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SellerProfileController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        $profile = $request->user()->sellerProfile;

        if ($profile === null) {
            return to_route('seller.register');
        }

        Gate::authorize('update', $profile);

        return Inertia::render('seller/profile', [
            'seller' => (new SellerProfileResource($profile))->resolve($request),
            'publicProfileUrl' => $profile->isActive() ? route('sellers.show', $profile) : null,
        ]);
    }

    public function update(SellerProfileRequest $request, UpdateSellerProfile $updateSellerProfile): RedirectResponse
    {
        $profile = $request->user()->sellerProfile;

        if ($profile === null) {
            return to_route('seller.register');
        }

        Gate::authorize('update', $profile);

        $updateSellerProfile->handle($profile, SellerProfileData::fromValidated($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Profil Seller berhasil diperbarui.'),
        ]);

        return to_route('seller.profile.edit');
    }
}
