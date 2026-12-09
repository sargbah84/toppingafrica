<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Mail\CreatorSubmissionMail;
use App\Models\Category;
use App\Models\CreatorSubmission;
use App\Models\Post;
use App\Services\Blog\ReadingTimeCalculator;
use App\Services\Blog\SubmissionReviewService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Review queue for free creator articles / press releases. Approving turns
 * a submission into a draft post (creator attached, links ugc/nofollow)
 * and opens it in the editor; declining emails the creator a note.
 */
#[Layout('components.layouts.admin')]
class CreatorSubmissions extends Component
{
    use WithPagination;

    public const PRESS_RELEASE_CATEGORY = 'press-releases';

    #[Url]
    public string $filter = 'pending';

    #[Url]
    public string $search = '';

    #[Url(as: 'open')]
    public string $openReference = '';

    public string $reviewNote = '';

    /** Last AI policy review of the open submission (advisory; see SubmissionReviewService). */
    public array $aiReview = [];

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
        $this->openReference = CreatorSubmission::where('reference', $reference)->value('reference') ?? '';
        $this->reviewNote = (string) CreatorSubmission::where('reference', $reference)->value('review_note');
        $this->aiReview = [];
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->openReference = '';
        $this->aiReview = [];
    }

    /** Checks the open submission against the submission policy and drafts a note if it needs changes. */
    public function runAiReview(SubmissionReviewService $reviewer): void
    {
        $submission = $this->current();

        try {
            $this->aiReview = $reviewer->review($submission);
        } catch (\Throwable $e) {
            Log::error('Creator submission AI review failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
            $this->aiReview = ['error' => 'AI review failed: '.$e->getMessage()];

            return;
        }

        if (filled($this->aiReview['note_to_creator'])) {
            $this->reviewNote = $this->aiReview['note_to_creator'];
        }

        activity()->performedOn($submission)->log("AI-reviewed creator submission {$submission->reference}: {$this->aiReview['verdict']}");
    }

    /** Creates a draft post from the submission and opens it in the editor. */
    public function approve(): mixed
    {
        $submission = $this->current();

        if ($submission->post_id) {
            return redirect()->route('admin.blog.posts.edit', $submission->post_id);
        }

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

            // Press releases are filed under their own category; articles are
            // categorised by the editor like any other post.
            if ($submission->kind === 'press_release'
                && $categoryId = Category::where('slug', self::PRESS_RELEASE_CATEGORY)->value('id')) {
                $post->categories()->syncWithoutDetaching([$categoryId]);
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
            session()->flash('error', 'Draft created, but the images could not be copied. Add them in the editor.');
        }

        activity()->performedOn($submission)->log("Approved creator submission {$submission->reference} as draft post #{$post->id}");

        return redirect()->route('admin.blog.posts.edit', $post->id);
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
            'submissions' => $submissions,
            'counts' => $counts,
            'selected' => $this->openReference !== ''
                ? CreatorSubmission::with(['creator', 'user', 'post', 'media', 'reviewer'])->where('reference', $this->openReference)->first()
                : null,
        ]);
    }
}
