<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\ActivateSeller;
use App\Data\SellerProfileData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\SellerProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SellerRegistrationController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->sellerProfile()->exists()) {
            return to_route('seller.profile.edit');
        }

        return Inertia::render('seller/register');
    }

    public function store(SellerProfileRequest $request, ActivateSeller $activateSeller): RedirectResponse
    {
        $user = $request->user();

        if ($user->sellerProfile()->exists()) {
            return to_route('seller.profile.edit');
        }

        $activateSeller->handle($user, SellerProfileData::fromValidated($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Pendaftaran Seller berhasil. Profil Seller Anda aktif.'),
        ]);

        return to_route('seller.profile.edit');
    }
}
