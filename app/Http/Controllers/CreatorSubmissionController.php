<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Concerns\VerifiesTurnstile;
use App\Mail\CreatorSubmissionMail;
use App\Models\CreatorSubmission;
use App\Support\SubmissionHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Free articles / releases from creators who own a live creator page,
 * and from approved contributors (screened via ContributorApplication).
 * Always reviewed by an editor; links are published rel="ugc nofollow".
 * Past the monthly allowance, creators are pointed at boosting a
 * published piece; other contributors at the paid Sponsored Article.
 */
class CreatorSubmissionController extends Controller
{
    use VerifiesTurnstile;

    /** Web addresses in submitted text: http(s):// or www. */
    private const URL_PATTERN = '~(?:\bhttps?://|\bwww\.)\S+~i';

    /** The user's free submissions, under /dashboard. */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.articles', [
            'user' => $user,
            'submissions' => $user->creatorSubmissions()->with(['creator', 'post'])->latest()->get(),
            'eligible' => CreatorSubmission::canSubmit($user),
            'remaining' => CreatorSubmission::remainingThisMonth($user),
            'limit' => CreatorSubmission::monthlyLimit($user),
            'contributorApplication' => $user->latestContributorApplication(),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        return view('creator-submissions.create', $this->formData($request) + [
            'remaining' => CreatorSubmission::remainingThisMonth($user),
            'limit' => CreatorSubmission::monthlyLimit($user),
            'startAsRelease' => $request->query('kind') === 'release',
        ]);
    }

    /** Edit a submission an editor sent back for changes. */
    public function edit(Request $request, CreatorSubmission $submission): View
    {
        $this->authorizeResubmission($request, $submission);

        return view('creator-submissions.edit', $this->formData($request) + ['submission' => $submission->load('media')]);
    }

    /** Saves the edits and puts the submission back in the review queue (no extra monthly slot). */
    public function update(Request $request, CreatorSubmission $submission): RedirectResponse
    {
        $this->authorizeResubmission($request, $submission);

        $user = $request->user();
        $data = $this->validated($request, CreatorSubmission::eligibleCreators($user), $user->approvedContributorApplication() !== null);

        $this->verifyTurnstile($request, 'creator_submission');

        $submission->forceFill([
            'creator_id' => filled($data['creator_id'] ?? null) ? (int) $data['creator_id'] : null,
            'kind' => $data['kind'],
            'release_type' => $data['release_type'] ?? null,
            'release_date' => $data['release_date'] ?? null,
            'release_url' => $data['release_url'] ?? null,
            'title' => $data['title'],
            'body' => $data['body'],
            'links' => $data['links'],
            'notes' => $data['notes'],
            // reviewed_at/review_note stay: they mark this as a resubmission for the editor.
            'status' => 'pending',
        ])->save();

        // New uploads replace the old images; no uploads keeps them.
        if ($request->hasFile('images')) {
            $submission->clearMediaCollection('images');
            foreach ($request->file('images', []) as $file) {
                $submission->addMedia($file)->toMediaCollection('images');
            }
        }

        $submission->load(['user', 'creator']);
        activity()->performedOn($submission)->causedBy($user)->log("Creator submission {$submission->reference} resubmitted after changes");

        try {
            Mail::to(config('promotions.notify_email') ?: config('mail.from.address'))
                ->send(new CreatorSubmissionMail($submission, 'resubmitted'));
        } catch (\Throwable $e) {
            Log::error('Creator submission resubmitted email failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
        }

        return redirect()->route('dashboard.articles')
            ->with('success', "Thanks! Your updated {$submission->kind_label} is back in review (reference {$submission->reference}).");
    }

    private function authorizeResubmission(Request $request, CreatorSubmission $submission): void
    {
        abort_unless($submission->user_id === $request->user()->id && $submission->awaitingChanges(), 404);
    }

    private function formData(Request $request): array
    {
        $user = $request->user();

        return [
            'creators' => CreatorSubmission::eligibleCreators($user),
            'isContributor' => $user->approvedContributorApplication() !== null,
            'kinds' => config('creator-submissions.kinds'),
            'releaseTypes' => config('creator-submissions.release_types'),
            'minWords' => (int) config('creator-submissions.min_words'),
            'maxWords' => (int) config('creator-submissions.max_words'),
            'maxLinks' => (int) config('creator-submissions.max_links'),
            'maxImages' => (int) config('creator-submissions.max_images'),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $creators = CreatorSubmission::eligibleCreators($user);
        $isContributor = $user->approvedContributorApplication() !== null;

        if (! CreatorSubmission::canSubmit($user)) {
            return redirect()->route('creator-submissions.create');
        }

        if (CreatorSubmission::remainingThisMonth($user) === 0) {
            return redirect()->route('creator-submissions.create')
                ->with('error', "You've used this month's free submissions. You can still publish it as a sponsored article.");
        }

        $data = $this->validated($request, $creators, $isContributor);

        $this->verifyTurnstile($request, 'creator_submission');

        $submission = CreatorSubmission::create([
            'user_id' => $user->id,
            'creator_id' => filled($data['creator_id'] ?? null) ? (int) $data['creator_id'] : null,
            'kind' => $data['kind'],
            'release_type' => $data['release_type'] ?? null,
            'release_date' => $data['release_date'] ?? null,
            'release_url' => $data['release_url'] ?? null,
            'title' => $data['title'],
            'body' => $data['body'],
            'links' => $data['links'],
            'notes' => $data['notes'],
            'status' => 'pending',
        ]);

        foreach ($request->file('images', []) as $file) {
            $submission->addMedia($file)->toMediaCollection('images');
        }

        $submission->load(['user', 'creator']);
        activity()->performedOn($submission)->causedBy($user)
            ->log("Creator submission {$submission->reference} from ".($submission->creator?->name ?? "contributor {$user->name}"));

        try {
            Mail::to($user->email)->send(new CreatorSubmissionMail($submission, 'received'));
            Mail::to(config('promotions.notify_email') ?: config('mail.from.address'))
                ->send(new CreatorSubmissionMail($submission, 'admin'));
        } catch (\Throwable $e) {
            Log::error('Creator submission email failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
        }

        return redirect()->route('dashboard.articles')
            ->with('success', "Thanks! Your {$submission->kind_label} is in review (reference {$submission->reference}). We'll email you when it's published.");
    }

    /** Validates the submission form (new or resubmitted) and returns clean values. */
    private function validated(Request $request, Collection $creators, bool $isContributor): array
    {
        $minWords = (int) config('creator-submissions.min_words');
        $maxWords = (int) config('creator-submissions.max_words');

        // Sanitize the rich-editor HTML up front so word counts, the link check
        // and the stored body all see the same thing (and old() is safe to re-show).
        $request->merge(['body' => SubmissionHtml::fromInput((string) $request->input('body', ''))]);

        $data = $request->validate([
            // Contributors may leave it empty to publish under their own byline.
            'creator_id' => [$isContributor ? 'nullable' : 'required', 'integer', Rule::in($creators->pluck('id')->all())],
            'kind' => ['required', 'string', Rule::in(array_keys(config('creator-submissions.kinds'))), function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                // Releases announce a creator's own work, so they need a creator page.
                if ($value !== 'article' && blank($request->input('creator_id'))) {
                    $fail('Contributors can submit articles only. Releases are for creator pages.');
                }
            }],
            'release_type' => ['exclude_unless:kind,release', 'required', 'string', Rule::in(array_keys(config('creator-submissions.release_types')))],
            'release_date' => ['exclude_unless:kind,release', 'required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:+1 year'],
            'release_url' => ['exclude_unless:kind,release', 'nullable', 'url:http,https', 'max:500'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:60000', function (string $attribute, mixed $value, \Closure $fail) use ($minWords, $maxWords) {
                $words = CreatorSubmission::wordCount((string) $value);

                if ($words < $minWords) {
                    $fail("Your text is {$words} words. It needs at least {$minWords}.");
                } elseif ($words > $maxWords) {
                    $fail("Your text is {$words} words. The limit is {$maxWords}.");
                }
            }, function (string $attribute, mixed $value, \Closure $fail) {
                // Links belong in the Links fields (max 2, ugc/nofollow), not the text.
                if (preg_match(self::URL_PATTERN, SubmissionHtml::text((string) $value))) {
                    $fail('Please remove web addresses from the text and add them in the Links fields instead.');
                }
            }],
            'links' => ['nullable', 'array', 'max:'.(int) config('creator-submissions.max_links')],
            'links.*.url' => ['nullable', 'url:http,https', 'max:500'],
            'links.*.label' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:'.(int) config('creator-submissions.max_images')],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'rights_confirmed' => ['accepted'],
        ], [
            'creator_id.in' => 'Choose one of your published creator pages.',
            'rights_confirmed.accepted' => 'Please confirm the text and images are yours to publish.',
            'release_date.before_or_equal' => 'The release date can be up to a year from now.',
            'links.max' => 'You can add up to :max links.',
            'images.max' => 'You can upload up to :max images.',
        ], [
            'creator_id' => 'creator page',
            'kind' => 'type',
            'release_type' => 'release type',
            'release_date' => 'release date',
            'release_url' => 'release link',
            'title' => 'headline',
            'body' => 'text',
            'links.*.url' => 'link :position',
            'links.*.label' => 'link :position label',
            'notes' => 'notes for editors',
            'images.*' => 'image :position',
        ]);

        $data['links'] = collect($data['links'] ?? [])
            ->filter(fn ($link) => filled($link['url'] ?? null))
            ->map(fn ($link) => ['url' => $link['url'], 'label' => trim((string) ($link['label'] ?? ''))])
            ->values()
            ->all();
        $data['title'] = plain_text($data['title']);
        $data['notes'] = filled($data['notes'] ?? null) ? plain_text($data['notes']) : null;

        return $data;
    }
}
