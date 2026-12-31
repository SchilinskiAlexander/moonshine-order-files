{{-- Dateien eines Abzugs: Bilder direkt, PDF als Link. --}}
<ul class="mt-4 grid gap-4">
    @foreach ($proof->files ?? [] as $index => $file)
        <li>
            @if (\SchilinskiAlexander\MoonShineOrderFiles\Models\Proof::isImage($file['mime']))
                <a href="{{ $proof->fileUrl($order, $index) }}" target="_blank" rel="noopener" class="block">
                    <img src="{{ $proof->fileUrl($order, $index) }}" alt="{{ __('moonshine-order-files::proofs.file_alt', ['name' => $file['name']]) }}" class="h-auto max-w-full rounded border bg-white" loading="lazy">
                </a>
            @else
                <a href="{{ $proof->fileUrl($order, $index) }}" target="_blank" rel="noopener" class="font-medium">{{ __('moonshine-order-files::proofs.open_pdf', ['name' => $file['name']]) }}</a>
            @endif
        </li>
    @endforeach
</ul>
