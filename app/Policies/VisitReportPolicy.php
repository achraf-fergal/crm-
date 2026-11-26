<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VisitReport;

class VisitReportPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'visit_reports.view',
            'visit_reports.create',
            'visit_reports.edit',
            'visit_reports.delete',
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, VisitReport $visitReport): bool
    {
        if (! $user->hasPermissionTo('visit_reports.view')) {
            return false;
        }

        return ($visitReport->appointment && $visitReport->appointment->user_id === $user->id)
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('visit_reports.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, VisitReport $visitReport): bool
    {
        if (! $user->hasPermissionTo('visit_reports.edit')) {
            return false;
        }

        return ($visitReport->appointment && $visitReport->appointment->user_id === $user->id)
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, VisitReport $visitReport): bool
    {
        if (! $user->hasPermissionTo('visit_reports.delete')) {
            return false;
        }

        return ($visitReport->appointment && $visitReport->appointment->user_id === $user->id)
            || $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, VisitReport $visitReport): bool
    {
        return $user->hasPermissionTo('visit_reports.edit');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, VisitReport $visitReport): bool
    {
        return $user->hasPermissionTo('visit_reports.delete');
    }
}
