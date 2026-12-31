<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use MoonShine\Support\Enums\ToastType;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofNotAllowed;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofWorkflow;
use SchilinskiAlexander\MoonShineShop\Models\Order;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Order\OrderResource;

/**
 * Admin: Korrekturabzug hochladen oder aus der Bestellung erzeugen und senden.
 */
final class ProofAdminController
{
    public function send(Request $request, ProofWorkflow $proofs, Order $order): RedirectResponse
    {
        $max = (int) config('moonshine-order-files.proofs.max_size_kb', 20480);
        $data = $request->validate([
            'files' => ['required_without:generate', 'array', 'max:10'],
            'files.*' => ['file', 'max:'.$max],
            'generate' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $files = $request->boolean('generate') ? $proofs->generate($order) : $this->uploads($request->file('files', []));

        try {
            $proof = $proofs->send($order, $files, \is_string($data['message'] ?? null) ? $data['message'] : null, $request->user('moonshine')?->getAuthIdentifier());
        } catch (ProofNotAllowed $e) {
            throw ValidationException::withMessages(['files' => $e->getMessage()]);
        }

        toast((string) __('moonshine-order-files::proofs.done.sent', ['version' => $proof->version]), ToastType::SUCCESS);

        return redirect()->to(app(OrderResource::class)->getDetailPageUrl($order->id));
    }

    public function file(Proof $proof, int $file): Response
    {
        return ProofController::stream($proof, $file);
    }

    /**
     * @return list<array{name: string, mime: string, contents: string}>
     */
    private function uploads(mixed $uploads): array
    {
        $files = [];

        foreach (\is_array($uploads) ? $uploads : [$uploads] as $upload) {
            if (! $upload instanceof UploadedFile) {
                continue;
            }

            $contents = (string) file_get_contents($upload->getRealPath());
            $mime = ProofWorkflow::detectMime($contents);

            if ($mime === null) {
                throw ValidationException::withMessages(['files' => __('moonshine-order-files::proofs.errors.file_type')]);
            }

            $files[] = ['name' => $upload->getClientOriginalName(), 'mime' => $mime, 'contents' => $contents];
        }

        return $files;
    }
}
