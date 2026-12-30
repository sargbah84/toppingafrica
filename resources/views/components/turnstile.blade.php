{{--
    Cloudflare Turnstile widget.

    Plain HTML forms: drop <x-turnstile action="..." /> inside the <form>; the
    widget injects a hidden `cf-turnstile-response` input that VerifiesTurnstile
    reads. Livewire forms: pass :livewire="true" and use the HasTurnstile trait;
    the token is written to $turnstileToken and the widget re-solves whenever
    the component dispatches `turnstile-reset` (tokens are single-use).

    appearance=interaction-only keeps the widget invisible unless Cloudflare
    actually needs the visitor to click something.
--}}
@props(['action', 'livewire' => false])

@php($turnstileSiteKey = app(\App\Services\TurnstileService::class)->getSiteKey())

@if($turnstileSiteKey)
    <div wire:ignore
         x-data="{ widgetId: null, errorCode: null, pendingSubmit: false }"
         x-init="
            {{-- The widget solves invisibly in the background, so a fast submit
                 (e.g. after password-manager autofill) can beat it and post an
                 empty token. Hold the submit until a token exists, then replay
                 it. Capture phase runs before Livewire's wire:submit handler. --}}
            const form = $el.closest('form');
            const hasToken = () => { try { return widgetId !== null && !!turnstile.getResponse(widgetId); } catch (e) { return false; } };
            form?.addEventListener('submit', e => {
                if (errorCode || hasToken()) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                pendingSubmit = true;
            }, true);
            const release = () => { if (pendingSubmit) { pendingSubmit = false; $nextTick(() => form.requestSubmit()); } };

            window.turnstileReady ??= new Promise(resolve => {
                window.onTurnstileLoad = resolve;
                const script = document.createElement('script');
                script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad';
                script.async = true;
                document.head.appendChild(script);
            });
            await window.turnstileReady;
            widgetId = turnstile.render($refs.widget, {
                sitekey: @js($turnstileSiteKey),
                action: @js($action),
                appearance: 'interaction-only',
                {{-- Surface failures (e.g. 110200 = hostname not allowed for this site key) instead of silently submitting without a token. --}}
                'error-callback': code => { errorCode = code; console.warn('Turnstile error', code); release(); return true; },
                callback: token => {
                    errorCode = null;
                    @if($livewire) $wire.set('turnstileToken', token, false); @endif
                    release();
                },
                @if($livewire)
                    'expired-callback': () => $wire.set('turnstileToken', '', false),
                @endif
            });
         "
         @if($livewire)
             x-on:turnstile-reset.window="if (widgetId !== null) { try { turnstile.reset(widgetId) } catch (e) {} }"
         @endif
         {{ $attributes }}>
        <div x-ref="widget"></div>
        <p x-show="pendingSubmit && !errorCode" x-cloak class="text-xs text-gray-500 dark:text-gray-400">
            Verifying you're human&hellip;
        </p>
        <p x-show="errorCode" x-cloak class="text-xs text-red-600 dark:text-red-400">
            The security check couldn't load (error <span x-text="errorCode"></span>). Please refresh the page or pause any ad or privacy blocker.
        </p>
    </div>
@endif
