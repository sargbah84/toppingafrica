<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\CreatorSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Every email about a free creator submission:
 *  - received:  to the creator, on submit
 *  - admin:     to the team, on submit
 *  - changes:     to the creator, with the editor's note and an edit link
 *  - resubmitted: to the team, when the creator resubmits after changes
 *  - declined:  to the creator, with the editor's note
 *  - published: to the creator, with the live link and a paid-placement offer
 */
class CreatorSubmissionMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TYPES = ['received', 'admin', 'changes', 'resubmitted', 'declined', 'published'];

    public function __construct(public CreatorSubmission $submission, public string $type)
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown creator submission email type [{$type}].");
        }
    }

    public function envelope(): Envelope
    {
        $title = $this->submission->title;

        return new Envelope(subject: match ($this->type) {
            'received' => "We've received your {$this->kind()} ({$this->submission->reference})",
            'admin' => ($this->submission->creator ? 'New creator ' : 'New contributor ')."{$this->kind()}: {$title}",
            'changes' => "Changes requested for your {$this->kind()} ({$this->submission->reference})",
            'resubmitted' => "Resubmitted {$this->kind()}: {$title}",
            'declined' => "Update on your {$this->kind()} ({$this->submission->reference})",
            'published' => "You're live on Topping Africa: {$title}",
        });
    }

    public function content(): Content
    {
        $s = $this->submission;
        $creator = e($s->creator?->name ?? $s->user?->name ?? 'a contributor');
        $forCreator = $s->creator ? " for {$creator}" : '';
        $title = e($s->title);

        [$greeting, $paragraphs, $ctaUrl, $ctaLabel] = match ($this->type) {
            'received' => [
                'Hi '.e($s->user?->name).',',
                [
                    "Thanks for submitting <strong>{$title}</strong>{$forCreator}. Free creator submissions are reviewed by our editors, usually within 3 business days.",
                    "We may edit it for length, clarity or style. You'll get an email when it's published, or a note from us if it isn't a fit.",
                ],
                route('dashboard.articles'),
                'View your submissions',
            ],
            'admin' => [
                'New creator submission',
                [
                    ($s->creator ? $creator : "Contributor {$creator}")." submitted a free {$this->kind()}: <strong>{$title}</strong>.",
                ],
                route('admin.creator-submissions.index', ['open' => $s->reference]),
                'Review it',
            ],
            'changes' => [
                'Hi '.e($s->user?->name).',',
                array_values(array_filter([
                    "Thanks for sending us <strong>{$title}</strong>. Our editors would like to publish it, but it needs a few changes first.",
                    filled($s->review_note) ? '<em>What to change:</em> '.nl2br(e($s->review_note)) : null,
                    "Edit it and resubmit from your dashboard. A resubmission doesn't use another of your free monthly submissions.",
                ])),
                route('creator-submissions.edit', $s),
                'Edit and resubmit',
            ],
            'resubmitted' => [
                'Submission resubmitted',
                [
                    ($s->creator ? $creator : "Contributor {$creator}")." resubmitted <strong>{$title}</strong> after you asked for changes.",
                ],
                route('admin.creator-submissions.index', ['open' => $s->reference]),
                'Review it',
            ],
            'declined' => [
                'Hi '.e($s->user?->name).',',
                array_values(array_filter([
                    "Thanks for sending us <strong>{$title}</strong>. Unfortunately our editors couldn't publish it this time.",
                    filled($s->review_note) ? '<em>Editor\'s note:</em> '.nl2br(e($s->review_note)) : null,
                    'You are welcome to submit another piece. Please keep it relevant to Africa and its diaspora, original, and written as news or a story rather than an advert.',
                ])),
                route('dashboard.articles'),
                'Go to your dashboard',
            ],
            'published' => [
                'Hi '.e($s->user?->name).',',
                [
                    $s->creator
                        ? "Great news: <strong>{$title}</strong> is now live on Topping Africa and linked to {$creator}'s page."
                        : "Great news: <strong>{$title}</strong> is now live on Topping Africa under your byline.",
                    'Share it with your audience! Want more people to see it? We can pin it on our homepage, feature it, and share it on our social pages. See the <a href="'.e(template_url('promote')).'">promotion packages</a>.',
                ],
                $s->post ? route('blog.show', $s->post->slug) : route('dashboard.articles'),
                $s->isRelease() ? 'See your release' : 'Read your article',
            ],
        };

        return new Content(
            view: 'emails.creator-submission',
            with: [
                'greeting' => $greeting,
                'paragraphs' => $paragraphs,
                'ctaUrl' => $ctaUrl,
                'ctaLabel' => $ctaLabel,
                'reference' => $s->reference,
            ],
        );
    }

    private function kind(): string
    {
        return strtolower($this->submission->kind_label);
    }
}
