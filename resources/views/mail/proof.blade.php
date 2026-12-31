<x-mail::message>
# {{ __('moonshine-order-files::proofs.mail.'.$kind.'.heading', ['number' => $order->number, 'version' => $proof->version]) }}

@if ($kind === 'sent')
{{ $firstName !== null ? __('moonshine-shop::mail.greeting', ['name' => $firstName]) : __('moonshine-shop::mail.greeting_anonymous') }}

@endif
{{ __('moonshine-order-files::proofs.mail.'.$kind.'.intro', ['number' => $order->number, 'version' => $proof->version, 'name' => $order->customerName() ?: $order->email]) }}

@if ($kind === 'sent' && filled($proof->message))
<x-mail::panel>
{{ $proof->message }}
</x-mail::panel>

@endif
@if ($kind !== 'sent' && filled($proof->customer_comment))
**{{ __('moonshine-order-files::proofs.comment') }}:**

<x-mail::panel>
{{ $proof->customer_comment }}
</x-mail::panel>

@endif
@if ($url !== null)
<x-mail::button :url="$url">
{{ __('moonshine-order-files::proofs.mail.sent.button') }}
</x-mail::button>

{{ __('moonshine-order-files::proofs.mail.sent.hint') }}

{{ __('moonshine-shop::mail.closing') }}<br>
{{ $signature }}
@endif
</x-mail::message>
