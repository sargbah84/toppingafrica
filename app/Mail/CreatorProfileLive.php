<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Creator;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Tells a user that the creator profile they submitted has been approved.
 * Profiles without an account get CreatorClaimInvite instead.
 */
class CreatorProfileLive extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Creator $creator) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your creator profile is live on Topping Africa');
    }

    public function content(): Content
    {
        $name = e($this->creator->name);
        $editUrl = e(route('creators.claim.edit-as-owner', $this->creator->id));
        $articlesUrl = e(route('dashboard.articles'));
        $limit = (int) config('creator-submissions.monthly_limit');

        $paragraphs = [
            "Good news: our team has approved your <strong>{$name}</strong> profile, and it's now live on Topping Africa.",
            "Share the link with your audience so they can follow you. You can <a href=\"{$editUrl}\">edit your profile</a> at any time to update your bio, photo and social links.",
        ];

        if ($limit > 0) {
            $paragraphs[] = "You can also send us up to {$limit} free ".Str::plural('article', $limit).' or press '.Str::plural('release', $limit)
                ." a month. Our editors review each one before it's published. <a href=\"{$articlesUrl}\">Submit one from your dashboard</a>.";
        }

        return new Content(
            view: 'emails.creator-submission',
            with: [
                'greeting' => 'Hi '.e($this->creator->user?->name ?? 'there').',',
                'paragraphs' => $paragraphs,
                'ctaUrl' => route('creators.show', $this->creator->slug),
                'ctaLabel' => 'View your profile',
                'reference' => null,
            ],
        );
    }
}
