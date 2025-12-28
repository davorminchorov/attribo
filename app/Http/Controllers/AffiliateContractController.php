<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAffiliateContractRequest;
use App\Http\Requests\UpdateAffiliateContractRequest;
use App\Models\AffiliateContract;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AffiliateContractController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AffiliateContract::class);

        $contracts = AffiliateContract::query()
            ->where('workspace_id', $request->user()->workspace_id)
            ->get();

        return response()->json($contracts);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAffiliateContractRequest $request): JsonResponse
    {
        $this->authorize('create', AffiliateContract::class);

        $contract = AffiliateContract::create($request->validated() + [
            'workspace_id' => $request->user()->workspace_id,
        ]);

        return response()->json($contract, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('view', $affiliateContract);

        return response()->json($affiliateContract);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAffiliateContractRequest $request, AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('update', $affiliateContract);

        $affiliateContract->update($request->validated());

        return response()->json($affiliateContract);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('delete', $affiliateContract);

        $affiliateContract->delete();

        return response()->json(null, 204);
    }
}
