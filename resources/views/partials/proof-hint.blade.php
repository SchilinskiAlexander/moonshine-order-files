@php
    /** @var \SchilinskiAlexander\MoonShineShop\Models\Order $order */
    $proof = \SchilinskiAlexander\MoonShineOrderFiles\Models\Proof::current($order);
@endphp
{{-- Hinweis auf den Korrekturabzug in Bestellbestätigung und Kundenkonto. --}}
@if ($proof !== null)
    <section class="mt-8 rounded border p-4" aria-labelledby="proof-hint-{{ $order->id }}">
        <h2 id="proof-hint-{{ $order->id }}" class="text-lg font-semibold">{{ __('moonshine-order-files::proofs.title') }}</h2>
        <p class="mt-1 text-sm">{{ __('moonshine-order-files::proofs.hint.'.$proof->status->value, ['version' => $proof->version]) }}</p>
        @if ($proof->status !== \SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus::Pending)
            <p class="mt-2"><a href="{{ \SchilinskiAlexander\MoonShineOrderFiles\Models\Proof::pageUrl($order) }}" class="font-semibold">{{ __('moonshine-order-files::proofs.hint.link') }}</a></p>
        @endif
    </section>
@endif
