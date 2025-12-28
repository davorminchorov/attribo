<?php

namespace MerchantPortal\ContractConfiguration\Http\Controllers;

use App\Http\Controllers\Controller;
use MerchantPortal\ContractConfiguration\Http\Requests\MerchantPortalStoreAffiliateContractRequest;
use MerchantPortal\ContractConfiguration\Http\Requests\MerchantPortalUpdateAffiliateContractRequest;
use MerchantPortal\ContractConfiguration\Models\MerchantPortalAffiliateContract;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantPortalAffiliateContractController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MerchantPortalAffiliateContract::class);

        $contracts = MerchantPortalAffiliateContract::all();

        return response()->json($contracts);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MerchantPortalStoreAffiliateContractRequest $request): JsonResponse
    {
        $this->authorize('create', MerchantPortalAffiliateContract::class);

        $contract = MerchantPortalAffiliateContract::create($request->validated());

        return response()->json($contract, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(MerchantPortalAffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('view', $affiliateContract);

        return response()->json($affiliateContract);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MerchantPortalUpdateAffiliateContractRequest $request, MerchantPortalAffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('update', $affiliateContract);

        $affiliateContract->update($request->validated());

        return response()->json($affiliateContract);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MerchantPortalAffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('delete', $affiliateContract);

        $affiliateContract->delete();

        return response()->json(null, 204);
    }
}
