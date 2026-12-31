<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use SchilinskiAlexander\MoonShineOrderFiles\Models\Proof;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofNotAllowed;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofStatus;
use SchilinskiAlexander\MoonShineOrderFiles\Proofs\ProofWorkflow;
use SchilinskiAlexander\MoonShineShop\Models\Order;

/**
 * Korrekturabzug für den Kunden: ansehen, freigeben oder Änderungen wünschen.
 * Zugriff nur über den geheimen Bestellschlüssel.
 */
final class ProofController
{
    public function show(string $key): View
    {
        $order = $this->order($key);
        $proofs = Proof::query()->where('order_id', $order->id)->orderByDesc('version')->get();
        abort_if($proofs->isEmpty(), 404);

        return view('moonshine-order-files::proofs.show', [
            'order' => $order,
            'current' => $proofs->first(),
            'history' => $proofs->slice(1)->filter(static fn (Proof $proof): bool => $proof->status !== ProofStatus::Pending)->values(),
        ]);
    }

    public function respond(Request $request, ProofWorkflow $proofs, string $key): RedirectResponse
    {
        $order = $this->order($key);
        $data = $request->validate([
            'proof' => ['required', 'integer'],
            'action' => ['required', 'in:approve,request_changes'],
            'comment' => ['nullable', 'string', 'max:2000', 'required_if:action,request_changes'],
            'confirm' => ['accepted_if:action,approve'],
        ], [
            'comment.required_if' => __('moonshine-order-files::proofs.errors.comment_required'),
            'confirm.accepted_if' => __('moonshine-order-files::proofs.errors.confirm_required'),
        ]);

        $proof = Proof::query()->where('order_id', $order->id)->whereKey((int) $data['proof'])->first();
        abort_if($proof === null, 404);

        try {
            $data['action'] === 'approve'
                ? $proofs->approve($proof, \is_string($data['comment'] ?? null) ? $data['comment'] : null)
                : $proofs->requestChanges($proof, (string) $data['comment']);
        } catch (ProofNotAllowed $e) {
            throw ValidationException::withMessages(['proof' => $e->getMessage()]);
        }

        return redirect()->to(Proof::pageUrl($order))->with('success', __('moonshine-order-files::proofs.done.'.$data['action']));
    }

    public function file(string $key, int $proof, int $file): Response
    {
        $order = $this->order($key);
        $model = Proof::query()->where('order_id', $order->id)->whereKey($proof)->where('status', '!=', ProofStatus::Pending->value)->first();
        abort_if($model === null, 404);

        return self::stream($model, $file);
    }

    /**
     * Datei eines Abzugs inline ausliefern, ohne Ausführung von Inhalten (SVG, PDF).
     */
    public static function stream(Proof $proof, int $index): Response
    {
        $file = $proof->files[$index] ?? null;
        abort_if($file === null, 404);

        $contents = Storage::disk($file['disk'])->get($file['path']);
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'inline; filename="'.str_replace('"', '', $file['name']).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src data:; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function order(string $key): Order
    {
        $order = Order::query()->where('order_key', $key)->first();
        abort_if($order === null, 404);

        return $order;
    }
}
