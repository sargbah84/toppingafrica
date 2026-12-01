<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Concerns\VerifiesTurnstile;
use App\Mail\ContributorApplicationMail;
use App\Models\ContributorApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Writers apply to the contributor program from their dashboard. Nobody can
 * submit contributor articles until an editor approves the application.
 */
class ContributorApplicationController extends Controller
{
    use VerifiesTurnstile;

    public function show(Request $request): View
    {
        $user = $request->user();

        // New sign-ups land here unverified. Point the verification link's
        // redirect back at this form (it otherwise goes to /dashboard).
        if (! $user->hasVerifiedEmail()) {
            $request->session()->put('url.intended', route('contributor.apply'));
        }

        return view('contributor.apply', [
            'user' => $user,
            'application' => $user->latestContributorApplication(),
            'canApply' => $this->canApply($user),
            'topics' => config('contributors.topics'),
            'maxSamples' => (int) config('contributors.max_writing_samples'),
            'defaultLimit' => ContributorApplication::defaultMonthlyLimit(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $this->canApply($user)) {
            return redirect()->route('contributor.apply');
        }

        $data = $request->validate([
            'bio' => ['required', 'string', 'min:80', 'max:1000'],
            'topics' => ['required', 'array', 'min:1', 'max:4'],
            'topics.*' => ['string', Rule::in(array_keys(config('contributors.topics')))],
            'writing_samples' => ['required', 'array', 'max:'.(int) config('contributors.max_writing_samples')],
            'writing_samples.*' => ['nullable', 'url:http,https', 'max:500'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'social_url' => ['nullable', 'url:http,https', 'max:500'],
            'country' => ['nullable', 'string', 'max:80'],
            'pitch' => ['required', 'string', 'min:100', 'max:2000'],
            'guidelines_accepted' => ['accepted'],
        ], [
            'topics.required' => 'Pick at least one topic you want to write about.',
            'topics.max' => 'Pick up to :max topics.',
            'guidelines_accepted.accepted' => 'Please confirm you have read the contributor guidelines.',
            'bio.min' => 'Tell us a little more about yourself (at least :min characters).',
            'pitch.min' => 'Give us a bit more detail on your first story idea (at least :min characters).',
        ], [
            'bio' => 'about you',
            'pitch' => 'story idea',
            'writing_samples.*' => 'writing sample :position',
            'website_url' => 'website',
            'social_url' => 'social profile',
        ]);

        $samples = collect($data['writing_samples'])->filter()->values()->all();

        if ($samples === []) {
            return back()->withInput()->withErrors(['writing_samples' => 'Add at least one link to something you have written.']);
        }

        $this->verifyTurnstile($request, 'contributor_application');

        $application = ContributorApplication::create([
            'user_id' => $user->id,
            'status' => 'pending',
            'bio' => plain_text($data['bio']),
            'topics' => array_values(array_unique($data['topics'])),
            'writing_samples' => $samples,
            'website_url' => $data['website_url'] ?? null,
            'social_url' => $data['social_url'] ?? null,
            'country' => filled($data['country'] ?? null) ? plain_text($data['country']) : null,
            'pitch' => plain_text($data['pitch']),
        ]);

        activity()->performedOn($application)->causedBy($user)
            ->log("Contributor application {$application->reference} from {$user->name}");

        try {
            Mail::to($user->email)->send(new ContributorApplicationMail($application, 'received'));
            Mail::to(config('promotions.notify_email') ?: config('mail.from.address'))
                ->send(new ContributorApplicationMail($application, 'admin'));
        } catch (\Throwable $e) {
            Log::error('Contributor application email failed', ['reference' => $application->reference, 'error' => $e->getMessage()]);
        }

        return redirect()->route('contributor.apply')
            ->with('success', "Thanks! Your application ({$application->reference}) is with our editors. We'll email you once it has been reviewed.");
    }

    /** No open or approved application, not revoked, and past any re-apply wait. */
    private function canApply(User $user): bool
    {
        $latest = $user->latestContributorApplication();

        return match ($latest?->status) {
            null => true,
            'declined' => $latest->canReapplyAt()->isPast(),
            default => false,
        };
    }
}
