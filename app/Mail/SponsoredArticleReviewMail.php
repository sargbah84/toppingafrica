<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\PromotionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Review emails for a sponsored article, before payment:
 *  - changes:     to the buyer, with the editor's note and an edit link
 *  - declined:    to the buyer, with the editor's note (nothing was charged)
 *  - resubmitted: to the team, when the buyer resubmits after changes
 */
class SponsoredArticleReviewMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TYPES = ['changes', 'declined', 'resubmitted'];

    public function __construct(public PromotionRequest $promotion, public string $type)
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown sponsored article review email type [{$type}].");
        }
    }

    public function envelope(): Envelope
    {
        $p = $this->promotion;

        return new Envelope(subject: match ($this->type) {
            'changes' => "Changes requested for your sponsored article ({$p->reference})",
            'declined' => "Update on your sponsored article ({$p->reference})",
            'resubmitted' => "Resubmitted sponsored article: {$p->title}",
        });
    }

    public function content(): Content
    {
        $p = $this->promotion;
        $title = e($p->title);
        $note = filled($p->review_note) ? nl2br(e($p->review_note)) : null;

        [$greeting, $paragraphs, $ctaUrl, $ctaLabel] = match ($this->type) {
            'changes' => [
                "Hi {$p->name},",
                array_values(array_filter([
                    "Thanks for submitting <strong>{$title}</strong>. Our editors would like to publish it, but it needs a few changes first.",
                    $note ? "<em>What to change:</em> {$note}" : null,
                    'Edit it and resubmit from your dashboard. Nothing is charged until your article is approved.',
                ])),
                route('sponsored.edit', $p),
                'Edit and resubmit',
            ],
            'declined' => [
                "Hi {$p->name},",
                array_values(array_filter([
                    "Thanks for submitting <strong>{$title}</strong>. Unfortunately our editors can't publish it on Topping Africa.",
                    $note ? "<em>Editor's note:</em> {$note}" : null,
                    'You have not been charged.',
                ])),
                route('dashboard.sponsored'),
                'Go to your dashboard',
            ],
            'resubmitted' => [
                'Sponsored article resubmitted',
                [e($p->name).' ('.e($p->subject_name).") resubmitted <strong>{$title}</strong> after you asked for changes."],
                route('admin.promotions.index', ['filter' => 'inquiries', 'open' => $p->reference]),
                'Review it',
            ],
        };

        return new Content(
            view: 'emails.promotion',
            with: [
                'promotion' => $p,
                'greeting' => $greeting,
                'paragraphs' => $paragraphs,
                'showDetails' => false,
                'ctaUrl' => $ctaUrl,
                'ctaLabel' => $ctaLabel,
            ],
        );
    }
}
