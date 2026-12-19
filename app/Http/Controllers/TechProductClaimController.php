<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Concerns\VerifiesTurnstile;
use App\Mail\TechProductClaimMail;
use App\Models\Page;
use App\Models\TechProduct;
use App\Models\TechProductClaim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** Founders and teams claim their showcase product so they can keep it up to date. */
class TechProductClaimController extends Controller
{
    use VerifiesTurnstile;

    public function create(Request $request, string $slug): View|RedirectResponse
    {
        $product = $this->liveProduct($slug);

        if ($product->user_id === $request->user()->id) {
            return redirect()->route('tech.edit', $product);
        }

        return view('tech.claim', [
            'product' => $product,
            'instant' => TechProductClaim::emailMatchesWebsite($request->user(), $product),
            'pending' => $this->hasPendingClaim($request, $product),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = $this->liveProduct($slug);
        $user = $request->user();

        if ($product->user_id !== null || $this->hasPendingClaim($request, $product)) {
            return redirect()->route('tech.claim', $product->slug);
        }

        $instant = TechProductClaim::emailMatchesWebsite($user, $product);

        $data = $request->validate([
            'role' => ['required', 'string', 'max:120'],
            'proof' => [$instant ? 'nullable' : 'required', 'string', 'max:2000'],
        ], ['proof.required' => 'Tell us how we can confirm you work on this product.'], ['role' => 'your role']);

        $this->verifyTurnstile($request, 'tech_product_claim');

        $claim = TechProductClaim::create([
            'tech_product_id' => $product->id,
            'user_id' => $user->id,
            'role' => plain_text($data['role']),
            'proof' => $instant ? "Verified email on the product's own domain." : plain_text($data['proof']),
            'status' => 'pending',
        ]);

        activity()->performedOn($product)->causedBy($user)->log("{$user->name} claimed tech product {$product->name}");

        if ($instant && $claim->approve()) {
            return redirect()->route('tech.edit', $product)
                ->with('success', "{$product->name} is yours to manage. Your email matches its website, so no review was needed.");
        }

        try {
            Mail::to(config('promotions.notify_email') ?: config('mail.from.address'))->send(new TechProductClaimMail($claim, 'admin'));
        } catch (\Throwable $e) {
            Log::error('Tech product claim email failed', ['claim' => $claim->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('tech.claim', $product->slug)
            ->with('success', "Thanks! We'll check your claim and email you at {$user->email}.");
    }

    private function liveProduct(string $slug): TechProduct
    {
        abort_unless(Page::byTemplate('tech') !== null, 404);

        return TechProduct::published()->where('slug', $slug)->firstOrFail();
    }

    private function hasPendingClaim(Request $request, TechProduct $product): bool
    {
        return $product->claims()->where('user_id', $request->user()->id)->where('status', 'pending')->exists();
    }
}
