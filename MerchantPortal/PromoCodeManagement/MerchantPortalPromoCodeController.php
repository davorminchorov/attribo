<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Http\Controllers\Controller;
use MerchantPortal\PromoCodeManagement\MerchantPortalStorePromoCodeRequest;
use MerchantPortal\PromoCodeManagement\MerchantPortalUpdatePromoCodeRequest;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantPortalPromoCodeController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MerchantPortalPromoCode::class);

        $promoCodes = MerchantPortalPromoCode::all();

        return response()->json($promoCodes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MerchantPortalStorePromoCodeRequest $request): JsonResponse
    {
        $this->authorize('create', MerchantPortalPromoCode::class);

        $promoCode = MerchantPortalPromoCode::create($request->validated());

        return response()->json($promoCode, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(MerchantPortalPromoCode $promoCode): JsonResponse
    {
        $this->authorize('view', $promoCode);

        return response()->json($promoCode);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MerchantPortalUpdatePromoCodeRequest $request, MerchantPortalPromoCode $promoCode): JsonResponse
    {
        $this->authorize('update', $promoCode);

        $promoCode->update($request->validated());

        return response()->json($promoCode);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MerchantPortalPromoCode $promoCode): JsonResponse
    {
        $this->authorize('delete', $promoCode);

        $promoCode->delete();

        return response()->json(null, 204);
    }
}
