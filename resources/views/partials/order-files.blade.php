@php
    /** @var \SchilinskiAlexander\MoonShineShop\Models\Order $order */
    $files = \SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile::query()->where('order_id', $order->id)->orderBy('id')->get();
    // Downloads nur im Kundenkonto: Liste nur für das angemeldete Konto der Bestellung.
    $accountOnly = (bool) config('moonshine-order-files.account_only', false);
    $isOwner = auth()->check() && (string) auth()->id() === (string) $order->user_id;
@endphp
@if ($files->isNotEmpty())
    <section class="mt-8" aria-labelledby="order-files-{{ $order->id }}">
        <h2 id="order-files-{{ $order->id }}" class="mb-2 text-lg font-semibold">{{ __('moonshine-order-files::files.title') }}</h2>
        @if ($accountOnly && ! $isOwner)
            <p class="text-sm">
                {{ __('moonshine-order-files::files.account_hint') }}
                <a href="{{ \SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile::accountUrl($order) }}" class="font-medium">{{ __('moonshine-order-files::files.mail_account_link') }}</a>
            </p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach ($files as $file)
                    @php($reason = $file->unavailableReason($order))
                    <li>
                        @if ($reason === null)
                            <a href="{{ $file->downloadUrl($order) }}" class="font-medium">{{ $file->name }}</a>
                        @else
                            <span class="font-medium">{{ $file->name }}</span>
                            <span class="text-gray-600">– {{ __("moonshine-order-files::files.unavailable.{$reason}") }}</span>
                        @endif
                        <span class="text-gray-600">({{ $file->humanSize() }})</span>
                        @if ($file->expiresAt())
                            <span class="text-xs text-gray-600">{{ __('moonshine-order-files::files.expires', ['date' => $file->expiresAt()->format('d.m.Y')]) }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
