@extends(config('moonshine-shop.layout'))

@use('SchilinskiAlexander\MoonShineOrderFiles\Models\Proof')
@use('SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus')

@section('title', __('moonshine-order-files::proofs.page.title', ['number' => $order->number]))

@section('content')
    {{-- Korrekturabzug ansehen und freigeben; erreichbar nur mit dem Bestellschlüssel. --}}
    <h1 class="text-2xl font-bold">{{ __('moonshine-order-files::proofs.page.title', ['number' => $order->number]) }}</h1>

    @if ($current->status === ProofStatus::Pending)
        <p class="mt-4">{{ __('moonshine-order-files::proofs.page.pending') }}</p>
    @else
        <section class="mt-6" aria-labelledby="proof-current">
            <h2 id="proof-current" class="text-lg font-semibold">
                {{ __('moonshine-order-files::proofs.version', ['version' => $current->version]) }}
                <span class="ml-2 rounded border px-2 py-0.5 text-sm font-normal">{{ $current->status->label() }}</span>
            </h2>
            <p class="text-sm text-gray-600">{{ __('moonshine-order-files::proofs.page.sent_at', ['date' => $current->sent_at?->format('d.m.Y H:i')]) }}</p>

            @if (filled($current->message))
                <p class="mt-3 whitespace-pre-line rounded border bg-white p-3 text-sm">{{ $current->message }}</p>
            @endif

            @include('moonshine-order-files::proofs.files', ['proof' => $current, 'order' => $order])

            @if ($current->isOpenForCustomer())
                @error('proof')
                    <p role="alert" class="mt-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">{{ $message }}</p>
                @enderror

                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    <form method="post" action="{{ \SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::forOrder($order, 'proof.respond', ['key' => $order->order_key]) }}" class="rounded border p-4">
                        @csrf
                        <input type="hidden" name="proof" value="{{ $current->id }}">
                        <input type="hidden" name="action" value="approve">
                        <h3 class="font-semibold">{{ __('moonshine-order-files::proofs.page.approve_heading') }}</h3>
                        <p class="mt-1 text-sm">{{ __('moonshine-order-files::proofs.page.approve_intro') }}</p>
                        <label class="mt-3 flex items-start gap-2 text-sm">
                            <input type="checkbox" name="confirm" value="1" class="mt-1" @checked(old('action') === 'approve' && old('confirm')) required>
                            <span>{{ __('moonshine-order-files::proofs.page.confirm') }}</span>
                        </label>
                        @error('confirm')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="mt-4 rounded border px-4 py-2 font-semibold">{{ __('moonshine-order-files::proofs.page.approve') }}</button>
                    </form>

                    <form method="post" action="{{ \SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::forOrder($order, 'proof.respond', ['key' => $order->order_key]) }}" class="rounded border p-4">
                        @csrf
                        <input type="hidden" name="proof" value="{{ $current->id }}">
                        <input type="hidden" name="action" value="request_changes">
                        <h3 class="font-semibold">{{ __('moonshine-order-files::proofs.page.changes_heading') }}</h3>
                        <label for="proof-comment" class="mt-1 block text-sm">{{ __('moonshine-order-files::proofs.page.changes_intro') }}</label>
                        <textarea id="proof-comment" name="comment" rows="4" maxlength="2000" required class="mt-2 w-full rounded border p-2 text-sm">{{ old('action') === 'request_changes' ? old('comment') : '' }}</textarea>
                        @error('comment')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="mt-3 rounded border px-4 py-2">{{ __('moonshine-order-files::proofs.page.request_changes') }}</button>
                    </form>
                </div>
            @elseif ($current->status === ProofStatus::Approved)
                <p class="mt-4">{{ __('moonshine-order-files::proofs.page.approved', ['date' => $current->responded_at?->format('d.m.Y H:i')]) }}</p>
            @elseif ($current->status === ProofStatus::ChangesRequested)
                <p class="mt-4">{{ __('moonshine-order-files::proofs.page.changes_requested') }}</p>
                @if (filled($current->customer_comment))
                    <p class="mt-2 whitespace-pre-line rounded border bg-white p-3 text-sm">{{ $current->customer_comment }}</p>
                @endif
            @endif
        </section>
    @endif

    @if ($history->isNotEmpty())
        <section class="mt-10" aria-labelledby="proof-history">
            <h2 id="proof-history" class="text-lg font-semibold">{{ __('moonshine-order-files::proofs.page.history') }}</h2>
            <ul class="mt-2 space-y-3 text-sm">
                @foreach ($history as $proof)
                    <li class="rounded border p-3">
                        <p class="font-semibold">{{ __('moonshine-order-files::proofs.version', ['version' => $proof->version]) }} · {{ $proof->status->label() }}</p>
                        @if (filled($proof->customer_comment))
                            <p class="mt-1 whitespace-pre-line">{{ $proof->customer_comment }}</p>
                        @endif
                        <ul class="mt-1">
                            @foreach ($proof->files ?? [] as $index => $file)
                                <li><a href="{{ $proof->fileUrl($order, $index) }}" target="_blank" rel="noopener">{{ $file['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <p class="mt-8"><a href="{{ \SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl::forOrder($order, 'order.received', ['key' => $order->order_key]) }}">{{ __('moonshine-order-files::proofs.page.back') }}</a></p>
@endsection
