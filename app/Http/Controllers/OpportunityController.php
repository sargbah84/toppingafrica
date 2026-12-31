<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Opportunity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Opportunities creators can apply for, in their dashboard. */
class OpportunityController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $isStaff = $user->is_staff || $user->is_super_admin;

        // Staff can preview it before it opens.
        if (! $isStaff && ! ($user->hasRole('creator') && Opportunity::isOpenToCreators())) {
            return redirect()->route('dashboard');
        }

        $types = config('opportunities.types');
        $type = $request->query('type');
        $type = is_string($type) && isset($types[$type]) ? $type : null;

        $creators = $user->claimedCreators()->get();
        [$matches, $others] = Opportunity::live()
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->latest('published_at')
            ->get()
            ->partition(fn (Opportunity $opportunity) => $opportunity->suits($creators));

        return view('dashboard.opportunities', [
            'matches' => $matches,
            'others' => $others,
            'types' => $types,
            'type' => $type,
            'isPreview' => ! Opportunity::isOpenToCreators(),
        ]);
    }
}
