<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RunsAiReview;
use App\Mail\CreatorSubmissionMail;
use App\Models\Category;
use App\Models\CreatorSubmission;
use App\Models\Post;
use App\Services\Blog\ReadingTimeCalculator;
use App\Services\Blog\SubmissionReviewService;
use App\Support\SubmissionHtml;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Review queue for free creator articles / releases. Approving turns
 * a submission into a post (creator attached, links ugc/nofollow), either
 * published straight away or opened as a draft in the editor; declining
 * emails the creator a note.
 */
#[Layout('components.layouts.admin')]
class CreatorSubmissions extends Component
{
    use RunsAiReview;
    use WithPagination;

    #[Url]
    public string $filter = 'pending';

    #[Url]
    public string $search = '';

    #[Url(as: 'open')]
    public string $openReference = '';

    public string $reviewNote = '';

    /** Category the post is filed under; required to publish without opening the editor. */
    public string $categoryId = '';

    /** Article or release, and the release's details, as edited in the panel. */
    public string $kind = 'article';

    public string $releaseType = '';

    public string $releaseDate = '';

    public string $releaseUrl = '';

    public function mount(): void
    {
        // Opened from an email link or after a page refresh.
        if ($this->openReference !== '') {
            $this->open($this->openReference);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function open(string $reference): void
    {
        $submission = CreatorSubmission::where('reference', $reference)->first();

        $this->openReference = $submission?->reference ?? '';
        $this->reviewNote = (string) $submission?->review_note;
        $this->categoryId = $submission?->isRelease() ? $this->releaseCategoryId() : '';
        $this->kind = $submission?->kind ?? 'article';
        $this->releaseType = (string) $submission?->release_type;
        $this->releaseDate = (string) $submission?->release_date?->toDateString();
        $this->releaseUrl = (string) $submission?->release_url;
        $this->loadAiReview($submission);
        $this->useAiCategory($this->aiReview);
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->openReference = '';
        $this->aiReview = [];
    }

    /** Moves the category along with the type, unless the editor picked another one. */
    public function updatedKind(string $kind): void
    {
        $releases = $this->releaseCategoryId();

        if ($kind === 'release' && in_array($this->categoryId, ['', $this->aiCategoryId()], true)) {
            $this->categoryId = $releases;
        } elseif ($kind !== 'release' && $this->categoryId === $releases) {
            $this->categoryId = $this->aiCategoryId();
        }
    }

    /** Switches between article and release, or corrects a release's details; also after approval. */
    public function saveType(): void
    {
        $submission = $this->current();
        $this->applyType($submission);
        $this->showStoredAiReview($submission);

        session()->flash('type_saved', 'Saved.');
    }

    private function applyType(CreatorSubmission $submission): void
    {
        $this->validate([
            'kind' => ['required', Rule::in($submission->isContributorPiece() ? ['article'] : array_keys(config('creator-submissions.kinds')))],
            'releaseType' => ['exclude_unless:kind,release', 'required', Rule::in(array_keys(config('creator-submissions.release_types')))],
            'releaseDate' => ['exclude_unless:kind,release', 'required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:+1 year'],
            'releaseUrl' => ['exclude_unless:kind,release', 'nullable', 'url:http,https', 'max:500'],
        ], [
            'kind.in' => 'Contributor pieces can only be articles.',
            'releaseDate.before_or_equal' => 'The release date can be up to a year from now.',
        ], ['releaseType' => 'release type', 'releaseDate' => 'release date', 'releaseUrl' => 'release link']);

        $isRelease = $this->kind === 'release';
        $submission->fill([
            'kind' => $this->kind,
            'release_type' => $isRelease ? $this->releaseType : null,
            'release_date' => $isRelease ? $this->releaseDate : null,
            'release_url' => $isRelease ? ($this->releaseUrl ?: null) : null,
        ]);

        if ($submission->isDirty()) {
            $submission->save();
            activity()->performedOn($submission)->log("Set type of creator submission {$submission->reference} to {$submission->kind_label}");
        }
    }

    private function releaseCategoryId(): string
    {
        return (string) Category::active()->where('slug', Category::RELEASES_SLUG)->value('id');
    }

    /** Checks the open submission against the submission policy (see RunsAiReview). */
    protected function performAiReview(SubmissionReviewService $reviewer): array
    {
        $submission = $this->current();

        $previous = $this->aiCategoryId();
        $result = $reviewer->review($submission);
        $this->useAiCategory($result, $previous);

        return [$submission, $result];
    }

    /** Fills in the AI's category for an article, unless the editor chose one. */
    private function useAiCategory(array $review, string $previous = ''): void
    {
        if ($this->kind !== 'release' && in_array($this->categoryId, ['', $previous], true)) {
            $this->categoryId = $this->aiCategoryId($review);
        }
    }

    /** The category the AI review picked, if it is still in use. */
    private function aiCategoryId(?array $review = null): string
    {
        $id = ($review ?? $this->aiReview)['category'] ?? null;

        return $id && Category::active()->whereKey($id)->exists() ? (string) $id : '';
    }

    /** Creates a draft post from the submission and opens it in the editor. */
    public function approve(): mixed
    {
        $submission = $this->current();

        if ($submission->post_id) {
            return redirect()->route('admin.blog.posts.edit', $submission->post_id);
        }

        $this->applyType($submission); // in case it was changed but not saved
        $this->createDraft($submission);

        return redirect()->route('admin.blog.posts.edit', $submission->post_id);
    }

    /** Creates the post and puts it live without a stop in the editor. */
    public function approveAndPublish(): mixed
    {
        $submission = $this->current();

        if ($submission->post_id) {
            return redirect()->route('admin.blog.posts.edit', $submission->post_id);
        }

        $this->validate(
            ['categoryId' => ['required', Rule::exists('categories', 'id')->where('is_active', true)]],
            ['categoryId.required' => 'Choose a category to publish this under.'],
        );

        $this->applyType($submission); // in case it was changed but not saved

        // Don't put a post live with missing images: leave the draft for the editor to fix.
        if (! $this->createDraft($submission)) {
            return redirect()->route('admin.blog.posts.edit', $submission->post_id);
        }

        $post = $submission->post()->firstOrFail();
        $post->update(['meta_description' => Str::limit(Str::squish(SubmissionHtml::text($submission->body)), 155, '…', preserveWords: true)]);
        $post->publish(); // emails the creator

        activity()->performedOn($submission)->log("Published creator submission {$submission->reference} as post #{$post->id}");

        session()->flash('success', "Published “{$post->title}”.");
        session()->flash('published_url', route('blog.show', $post->slug));
        $this->close();

        return null;
    }

    /** Turns the submission into a draft post. Returns false if its images could not be copied. */
    protected function createDraft(CreatorSubmission $submission): bool
    {
        $imagesCopied = true;

        $post = DB::transaction(function () use ($submission) {
            $post = Post::create([
                // Contributor pieces carry the contributor's own byline;
                // creator pieces stay under the editor (creator is attached).
                'author_id' => $submission->isContributorPiece() ? $submission->user_id : auth()->id(),
                'title' => $submission->title,
                'content' => $submission->bodyHtml(),
                'reading_time' => app(ReadingTimeCalculator::class)->calculate($submission->bodyHtml()),
                'post_type' => 'article',
                'status' => 'draft',
                'is_contributed' => true,
            ]);

            if ($submission->creator_id) {
                $post->creators()->syncWithoutDetaching([$submission->creator_id]);
            }

            // Releases default to their own category (see open()); for
            // articles the editor picks one here or in the post editor.
            if ($category = Category::active()->find($this->categoryId)) {
                $post->categories()->sync([$category->id]);
            }

            $submission->forceFill([
                'status' => 'approved',
                'post_id' => $post->id,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_note' => $this->reviewNote ?: null,
            ])->save();

            return $post;
        });

        // First image becomes the cover; the rest go into the body.
        try {
            $extra = '';
            foreach ($submission->getMedia('images') as $index => $media) {
                if ($index === 0) {
                    $media->copy($post, 'featured_image');

                    continue;
                }

                $copy = $media->copy($post, 'content_images');
                $extra .= '<figure><img src="'.e($copy->getUrl()).'" alt="'.e($submission->title).'"></figure>';
            }

            if ($extra !== '') {
                $post->update(['content' => $post->content.$extra]);
            }
        } catch (\Throwable $e) {
            Log::error('Creator submission image copy failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
            $imagesCopied = false;
            session()->flash('error', 'Draft created, but the images could not be copied. Add them in the editor.');
        }

        activity()->performedOn($submission)->log("Approved creator submission {$submission->reference} as draft post #{$post->id}");

        return $imagesCopied;
    }

    /** Sends the submission back to the creator with the note; they edit and resubmit it. */
    public function requestChanges(): void
    {
        $this->validate(
            ['reviewNote' => ['required', 'string', 'max:2000']],
            ['reviewNote.required' => 'Write a note telling the creator what to change.'],
        );

        $submission = $this->current();

        if ($submission->post_id) {
            session()->flash('error', 'This submission already has a post. Edit the post instead.');

            return;
        }

        $submission->forceFill([
            'status' => 'changes_requested',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $this->reviewNote,
        ])->save();

        activity()->performedOn($submission)->log("Requested changes to creator submission {$submission->reference}");

        try {
            Mail::to($submission->user->email)->send(new CreatorSubmissionMail($submission->load(['user', 'creator']), 'changes'));
            session()->flash('success', "Changes requested. {$submission->user->name} was emailed.");
        } catch (\Throwable $e) {
            Log::error('Creator submission changes email failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
            session()->flash('error', 'Changes requested, but the email to the creator failed to send.');
        }

        $this->openReference = '';
    }

    public function decline(): void
    {
        $this->validate(['reviewNote' => ['nullable', 'string', 'max:2000']]);

        $submission = $this->current();

        if ($submission->post_id) {
            session()->flash('error', 'This submission already has a post. Delete or unpublish the post instead.');

            return;
        }

        $submission->forceFill([
            'status' => 'declined',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $this->reviewNote ?: null,
        ])->save();

        try {
            Mail::to($submission->user->email)->send(new CreatorSubmissionMail($submission->load(['user', 'creator']), 'declined'));
            session()->flash('success', "Declined. {$submission->user->name} was emailed.");
        } catch (\Throwable $e) {
            Log::error('Creator submission declined email failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
            session()->flash('error', 'Declined, but the email to the creator failed to send.');
        }

        $this->openReference = '';
    }

    protected function current(): CreatorSubmission
    {
        return CreatorSubmission::with(['user', 'creator'])->where('reference', $this->openReference)->firstOrFail();
    }

    public function render(): View
    {
        $filters = array_keys(CreatorSubmission::STATUSES);

        $counts = collect($filters)->mapWithKeys(fn ($status) => [$status => CreatorSubmission::where('status', $status)->count()]);
        $counts['all'] = CreatorSubmission::count();

        $submissions = CreatorSubmission::query()
            ->with(['creator', 'user', 'post'])
            ->when(in_array($this->filter, $filters, true), fn ($q) => $q->where('status', $this->filter))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($q) => $q->where('reference', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhereHas('creator', fn ($q) => $q->where('name', 'like', $term))
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', $term)));
            })
            ->latest()
            ->paginate(20);

        return view('livewire.admin.creator-submissions', [
            'aiCategory' => $this->kind === 'release' ? null : Category::find($this->aiCategoryId() ?: null)?->name,
            'submissions' => $submissions,
            'counts' => $counts,
            'categories' => $this->openReference !== '' ? Category::active()->orderBy('name')->get(['id', 'name']) : collect(),
            'selected' => $this->openReference !== ''
                ? CreatorSubmission::with(['creator', 'user', 'post', 'media', 'reviewer'])->where('reference', $this->openReference)->first()
                : null,
        ]);
    }
}
