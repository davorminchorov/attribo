<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAffiliateContractRequest;
use App\Models\AffiliateContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AffiliateContractController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        return response()->json(AffiliateContract::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAffiliateContractRequest $request): JsonResponse
    {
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
        return response()->json($affiliateContract);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AffiliateContract $affiliateContract): JsonResponse
    {
        $affiliateContract->update($request->all());

        return response()->json($affiliateContract);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AffiliateContract $affiliateContract): JsonResponse
    {
        $affiliateContract->delete();

        return response()->json(null, 204);
    }
}
