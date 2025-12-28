<?php

namespace MerchantPortal\ContractConfiguration\Policies;

use App\Models\User;
use MerchantPortal\ContractConfiguration\Models\MerchantPortalAffiliateContract;

class MerchantPortalAffiliateContractPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MerchantPortalAffiliateContract $affiliateContract): bool
    {
        return $user->workspace_id === $affiliateContract->workspace_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MerchantPortalAffiliateContract $affiliateContract): bool
    {
        return $user->workspace_id === $affiliateContract->workspace_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MerchantPortalAffiliateContract $affiliateContract): bool
    {
        return $user->workspace_id === $affiliateContract->workspace_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MerchantPortalAffiliateContract $affiliateContract): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MerchantPortalAffiliateContract $affiliateContract): bool
    {
        return false;
    }
}
