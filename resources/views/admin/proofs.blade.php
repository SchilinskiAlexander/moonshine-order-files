@use('SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus')
{{-- Korrekturabzug in der Bestellansicht im Admin: Status, Versionen, Senden. --}}
@php($current = $proofs->first())
<div style="display:grid;gap:1rem">
    <p>
        <strong>{{ __('moonshine-order-files::proofs.admin.status') }}:</strong>
        {{ $current->status->label() }} · {{ __('moonshine-order-files::proofs.version', ['version' => $current->version]) }}
    </p>

    @if ($current->status === ProofStatus::ChangesRequested && filled($current->customer_comment))
        <div style="border-left:4px solid #dc2626;padding:.5rem .75rem;background:rgba(220,38,38,.08)">
            <strong>{{ __('moonshine-order-files::proofs.comment') }}:</strong>
            <p style="white-space:pre-line;margin:.25rem 0 0">{{ $current->customer_comment }}</p>
        </div>
    @endif

    @if ($errors->has('files') || $errors->has('files.*'))
        <div role="alert" style="border-left:4px solid #dc2626;padding:.5rem .75rem">
            @foreach ([...$errors->get('files'), ...collect($errors->get('files.*'))->flatten()->all()] as $error)
                <p style="margin:0">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($current->status->canSend())
        <form method="post" action="{{ route('order-files.proofs.send', ['order' => $order->id]) }}" enctype="multipart/form-data" style="display:grid;gap:.5rem;border:1px solid rgba(127,127,127,.3);border-radius:.5rem;padding:.75rem">
            @csrf
            <label for="proof-files-{{ $order->id }}"><strong>{{ __('moonshine-order-files::proofs.admin.upload') }}</strong></label>
            <input id="proof-files-{{ $order->id }}" type="file" name="files[]" multiple accept=".pdf,.png,.jpg,.jpeg,.svg,application/pdf,image/png,image/jpeg,image/svg+xml">
            <small>{{ __('moonshine-order-files::proofs.admin.upload_hint', ['max' => (int) round(config('moonshine-order-files.proofs.max_size_kb', 20480) / 1024)]) }}</small>
            <label for="proof-message-{{ $order->id }}">{{ __('moonshine-order-files::proofs.admin.message') }}</label>
            <textarea id="proof-message-{{ $order->id }}" name="message" rows="3" maxlength="2000" class="form-input">{{ old('message') }}</textarea>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                <button type="submit" class="btn btn-primary">{{ __('moonshine-order-files::proofs.admin.send') }}</button>
                @if ($canGenerate)
                    <button type="submit" name="generate" value="1" class="btn">{{ __('moonshine-order-files::proofs.admin.generate') }}</button>
                @endif
            </div>
        </form>
    @endif

    <table style="width:100%;font-size:.9em">
        <thead>
            <tr>
                <th style="text-align:left">{{ __('moonshine-order-files::proofs.admin.version') }}</th>
                <th style="text-align:left">{{ __('moonshine-order-files::proofs.admin.status') }}</th>
                <th style="text-align:left">{{ __('moonshine-order-files::proofs.admin.files') }}</th>
                <th style="text-align:left">{{ __('moonshine-order-files::proofs.admin.sent_at') }}</th>
                <th style="text-align:left">{{ __('moonshine-order-files::proofs.admin.responded_at') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($proofs as $proof)
                <tr>
                    <td>{{ $proof->version }}</td>
                    <td>{{ $proof->status->label() }}</td>
                    <td>
                        @foreach ($proof->files ?? [] as $index => $file)
                            <a href="{{ route('order-files.proofs.file', ['proof' => $proof->id, 'file' => $index]) }}" target="_blank" rel="noopener">{{ $file['name'] }}</a>@if (! $loop->last), @endif
                        @endforeach
                    </td>
                    <td>{{ $proof->sent_at?->format('d.m.Y H:i') }}</td>
                    <td>{{ $proof->responded_at?->format('d.m.Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
