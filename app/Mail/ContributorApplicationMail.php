<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\ContributorApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Every email about a contributor application:
 *  - received: to the applicant, on submit
 *  - admin:    to the team, on submit
 *  - approved: to the applicant, with their monthly allowance
 *  - declined: to the applicant, with the editor's note
 *
 * Reuses the creator-submission email layout.
 */
class ContributorApplicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TYPES = ['received', 'admin', 'approved', 'declined'];

    public function __construct(public ContributorApplication $application, public string $type)
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown contributor application email type [{$type}].");
        }
    }

    public function envelope(): Envelope
    {
        $name = $this->application->user?->name;

        return new Envelope(subject: match ($this->type) {
            'received' => "We've received your contributor application ({$this->application->reference})",
            'admin' => "New contributor application: {$name}",
            'approved' => "Welcome to Topping Africa's contributors",
            'declined' => "Update on your contributor application ({$this->application->reference})",
        });
    }

    public function content(): Content
    {
        $a = $this->application;
        $name = e($a->user?->name);

        [$greeting, $paragraphs, $ctaUrl, $ctaLabel] = match ($this->type) {
            'received' => [
                "Hi {$name},",
                [
                    'Thanks for applying to write for Topping Africa. Our editors read every application and look at your writing samples before deciding.',
                    "We'll email you once it has been reviewed.",
                ],
                route('contributor.apply'),
                'Check your application',
            ],
            'admin' => [
                'New contributor application',
                [
                    "{$name} applied to the contributor program. Topics: ".e(implode(', ', $a->topic_labels)).'.',
                ],
                route('admin.contributors.index', ['open' => $a->reference]),
                'Review it',
            ],
            'approved' => [
                "Hi {$name},",
                array_values(array_filter([
                    "Good news: you're now a Topping Africa contributor. You can submit up to <strong>{$a->monthlyLimit()} articles a month</strong> from your dashboard, published under your own name.",
                    filled($a->review_note) ? '<em>Editor\'s note:</em> '.nl2br(e($a->review_note)) : null,
                    'Every piece is reviewed by an editor before it goes live, and we may edit it for clarity and style. Links in your articles are marked nofollow.',
                ])),
                route('creator-submissions.create'),
                'Submit your first article',
            ],
            'declined' => [
                "Hi {$name},",
                array_values(array_filter([
                    "Thanks for applying to write for Topping Africa. Unfortunately we can't offer you a contributor spot right now.",
                    filled($a->review_note) ? '<em>Editor\'s note:</em> '.nl2br(e($a->review_note)) : null,
                    'You are welcome to apply again from '.$a->canReapplyAt()?->format('F j, Y').'.',
                ])),
                route('contributor.apply'),
                'Go to your dashboard',
            ],
        };

        return new Content(
            view: 'emails.creator-submission',
            with: [
                'greeting' => $greeting,
                'paragraphs' => $paragraphs,
                'ctaUrl' => $ctaUrl,
                'ctaLabel' => $ctaLabel,
                'reference' => $a->reference,
            ],
        );
    }
}
