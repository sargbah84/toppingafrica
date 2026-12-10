<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Creator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Review outcome for a user-submitted creator profile:
 *  - changes:  the editor's note and a link to edit and resubmit
 *  - rejected: the editor's note (the profile has been removed)
 */
class CreatorProfileReviewMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TYPES = ['changes', 'rejected'];

    /** $name/$note are passed separately because a rejected profile is deleted before sending. */
    public function __construct(
        public string $type,
        public string $name,
        public string $ownerName,
        public ?string $note,
        public ?int $creatorId = null,
    ) {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown creator profile review email type [{$type}].");
        }
    }

    public static function forCreator(Creator $creator, string $type): self
    {
        return new self($type, $creator->name, (string) $creator->user?->name, $creator->review_note, $creator->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->type === 'changes'
            ? "Changes needed to your Topping Africa creator profile: {$this->name}"
            : "Update on your Topping Africa creator profile: {$this->name}");
    }

    public function content(): Content
    {
        $name = e($this->name);
        $note = filled($this->note) ? nl2br(e($this->note)) : null;

        [$paragraphs, $ctaUrl, $ctaLabel] = $this->type === 'changes'
            ? [
                array_values(array_filter([
                    "Thanks for submitting your <strong>{$name}</strong> creator profile. Before we can publish it, our team needs a few changes.",
                    $note ? "<em>What to change:</em> {$note}" : null,
                    'Update your profile and save it. It goes straight back to our team for review.',
                ])),
                route('creators.claim.edit-as-owner', $this->creatorId),
                'Edit your profile',
            ]
            : [
                array_values(array_filter([
                    "Thanks for submitting your <strong>{$name}</strong> creator profile. Unfortunately we can't feature it on Topping Africa, so it has been removed.",
                    $note ? "<em>Editor's note:</em> {$note}" : null,
                    'You are welcome to submit a new profile from your dashboard.',
                ])),
                route('dashboard'),
                'Go to your dashboard',
            ];

        return new Content(
            view: 'emails.creator-submission',
            with: [
                'greeting' => 'Hi '.e($this->ownerName ?: 'there').',',
                'paragraphs' => $paragraphs,
                'ctaUrl' => $ctaUrl,
                'ctaLabel' => $ctaLabel,
                'reference' => null,
            ],
        );
    }
}
