<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\TechProductClaim;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Emails about a showcase product claim: `admin` to the team; `approved` and `declined` to the claimant. */
class TechProductClaimMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TechProductClaim $claim, public string $type)
    {
        if (! in_array($type, ['admin', 'approved', 'declined'], true)) {
            throw new \InvalidArgumentException("Unknown product claim email type [{$type}].");
        }
    }

    public function envelope(): Envelope
    {
        $name = $this->claim->product->name;

        return new Envelope(subject: match ($this->type) {
            'admin' => "Product claim to review: {$name}",
            'approved' => "You can now manage {$name} on Topping Africa",
            'declined' => "Update on your claim for {$name}",
        });
    }

    public function content(): Content
    {
        $claim = $this->claim;
        $name = '<strong>'.e($claim->product->name).'</strong>';
        $hi = 'Hi '.e($claim->user->name).',';

        [$greeting, $paragraphs, $ctaUrl, $ctaLabel] = match ($this->type) {
            'admin' => [
                'New product claim',
                [
                    e($claim->user->name).' ('.e($claim->user->email).') says they are '.e($claim->role)." at {$name}.",
                    '<em>Their proof:</em> '.nl2br(e($claim->proof)),
                ],
                route('admin.tech-products.index'),
                'Review the claim',
            ],
            'approved' => [
                $hi,
                ["Your claim is approved. You can now update the {$name} page: its description, links, logo and screenshots."],
                route('tech.edit', $claim->product),
                'Edit your product',
            ],
            'declined' => [
                $hi,
                array_values(array_filter([
                    "We couldn't confirm that you manage {$name}, so we haven't approved your claim.",
                    filled($claim->review_note) ? "<em>Editor's note:</em> ".nl2br(e($claim->review_note)) : null,
                    'You can send another claim with more proof, such as an email address on the product\'s own domain.',
                ])),
                route('tech.show', $claim->product->slug),
                'View the product',
            ],
        };

        return new Content(view: 'emails.creator-submission', with: [
            'greeting' => $greeting,
            'paragraphs' => $paragraphs,
            'ctaUrl' => $ctaUrl,
            'ctaLabel' => $ctaLabel,
            'reference' => null,
        ]);
    }
}
