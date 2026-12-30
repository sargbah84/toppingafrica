<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CreatorSubmission;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public list of creators' releases (CMS page, template `releases`). */
final class ReleaseController extends Controller
{
    public function index(Page $page, Request $request): View
    {
        $type = $request->query('type');
        $type = is_string($type) && config("creator-submissions.release_types.{$type}") ? $type : '';

        $releases = CreatorSubmission::liveReleases()
            ->when($type !== '', fn ($q) => $q->where('release_type', $type))
            ->paginate(24)
            ->withQueryString();

        // Only offer filters that lead somewhere.
        $used = CreatorSubmission::liveReleases()->reorder()->whereNotNull('release_type')->distinct()->pluck('release_type')->all();
        $types = array_intersect_key(config('creator-submissions.release_types'), array_flip($used));

        return view('releases.index', compact('page', 'releases', 'types', 'type'));
    }
}
