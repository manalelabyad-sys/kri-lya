<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHandoverRequest;
use App\Models\AuditLog;
use App\Models\HandoverRecord;
use App\Models\RentalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Sprint 4 – état des lieux documenté (CDC : « remise et retour
 * documentés »).
 *
 * Sécurité :
 *  - UN constat par étape (unique rental_request_id + type) ;
 *  - établi par une partie, CONFIRMÉ par l'autre (double validation) ;
 *  - photos téléversées sur le serveur (horodatage = base de données) ;
 *  - toute création / confirmation est journalisée (RG7).
 */
class HandoverController extends Controller
{
    /**
     * Les deux constats d'une location (remise + retour).
     */
    public function index(Request $request, RentalRequest $rental): JsonResponse
    {
        $this->authorizeParty($request, $rental);

        $records = $rental->handovers()
            ->with(['recorder:id,name', 'confirmer:id,name'])
            ->get()
            ->map(fn (HandoverRecord $r) => $this->present($r));

        return response()->json(['handovers' => $records]);
    }

    /**
     * Établir un constat : remise (pickup) ou retour (return).
     *
     * Règles :
     *  - remise  → location acceptée, aucun constat existant ;
     *  - retour  → remise existante ET confirmée, aucun retour existant.
     */
    public function store(StoreHandoverRequest $request, RentalRequest $rental): JsonResponse
    {
        $data = $request->validated();
        $type = $data['type'];

        if ($error = $this->stageError($rental, $type)) {
            return response()->json(['message' => $error, 'errors' => ['type' => [$error]]], 422);
        }

        // Le retour reprend la caution de la remise par défaut
        // (montant restitué ; toute retenue passe par un litige).
        if ($type === HandoverRecord::TYPE_RETURN) {
            $data['deposit_amount'] = $data['deposit_amount']
                ?? $rental->handovers()->where('type', HandoverRecord::TYPE_PICKUP)->value('deposit_amount')
                ?? 0;
        } else {
            $data['deposit_amount'] = $data['deposit_amount'] ?? $rental->item->deposit_amount ?? 0;
        }

        $data['rental_request_id'] = $rental->id;
        $data['recorded_by'] = $request->user()->id;
        $data['photos'] = $this->storePhotos($request);

        $record = HandoverRecord::create($data);
        $record->load(['recorder:id,name']);

        AuditLog::record(
            $request->user()->id,
            'handover.' . $type . '.created',
            'RentalRequest',
            $rental->id,
            ['handover_id' => $record->id, 'deposit' => $data['deposit_amount']],
            $request->ip(),
        );

        return response()->json([
            'handover' => $this->present($record),
            'message' => $type === HandoverRecord::TYPE_PICKUP
                ? 'Procès-verbal de remise créé. En attente de confirmation par l\'autre partie.'
                : 'Procès-verbal de retour créé. En attente de confirmation par l\'autre partie.',
        ], 201);
    }

    /**
     * Double validation : SEULEMENT l'autre partie peut confirmer.
     * C'est ce qui transforme le constat en preuve partagée.
     */
    public function confirm(Request $request, HandoverRecord $handover): JsonResponse
    {
        $user = $request->user();
        $rental = $handover->rental;

        // Le confirmeur doit être une partie de la location…
        abort_unless(in_array($user->id, [$rental->tenant_id, $rental->owner_id], true), 403);

        // …et surtout PAS l'auteur du constat (sinon auto-validation).
        if ($handover->recorded_by === $user->id) {
            return response()->json([
                'message' => 'Seule l\'autre partie peut confirmer ce constat (double validation obligatoire).',
            ], 403);
        }

        if ($handover->isConfirmed()) {
            return response()->json(['message' => 'Ce constat est déjà confirmé.'], 422);
        }

        $handover->update([
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
        ]);

        AuditLog::record(
            $user->id,
            'handover.' . $handover->type . '.confirmed',
            'RentalRequest',
            $rental->id,
            ['handover_id' => $handover->id],
            $request->ip(),
        );

        return response()->json([
            'handover' => $this->present($handover->fresh(['recorder:id,name', 'confirmer:id,name'])),
            'message' => 'Constat confirmé : les deux parties sont d\'accord sur l\'état des lieux.',
        ]);
    }

    // ------------------------------------------------------------------

    /**
     * Erreur de séquence selon l'étape (null = étape autorisée).
     */
    private function stageError(RentalRequest $rental, string $type): ?string
    {
        $pickup = $rental->handovers()->where('type', HandoverRecord::TYPE_PICKUP)->first();
        $return = $rental->handovers()->where('type', HandoverRecord::TYPE_RETURN)->first();

        if ($type === HandoverRecord::TYPE_PICKUP) {
            if ($rental->status !== RentalRequest::STATUS_ACCEPTED) {
                return 'La remise ne peut être constatée qu\'après acceptation de la demande.';
            }
            if ($pickup !== null) {
                return 'Un procès-verbal de remise existe déjà pour cette location.';
            }

            return null;
        }

        if ($pickup === null) {
            return 'Constatez d\'abord la remise avant le retour.';
        }
        if (! $pickup->isConfirmed()) {
            return 'Le procès-verbal de remise doit être confirmé par l\'autre partie avant le retour.';
        }
        if ($return !== null) {
            return 'Un procès-verbal de retour existe déjà pour cette location.';
        }
        if (! in_array($rental->status, [RentalRequest::STATUS_ACCEPTED, RentalRequest::STATUS_DISPUTE], true)) {
            return 'Le retour ne peut être constaté qu\'avant la clôture de la location.';
        }

        return null;
    }

    /**
     * Téléversement des photos vers storage/app/public/handovers.
     *
     * @return list<string>
     */
    private function storePhotos(Request $request): array
    {
        $paths = [];
        foreach ($request->file('photos') ?? [] as $photo) {
            $paths[] = $photo->store('handovers', 'public');
        }

        return $paths;
    }

    private function authorizeParty(Request $request, RentalRequest $rental): void
    {
        abort_unless(
            in_array($request->user()->id, [$rental->tenant_id, $rental->owner_id], true),
            403,
        );
    }

    /**
     * Réponse normalisée + URLs publiques des photos.
     *
     * @return array<string, mixed>
     */
    private function present(HandoverRecord $record): array
    {
        $data = $record->toArray();
        $data['photos_urls'] = array_map(
            fn (string $path) => str_replace('/api', '', config('app.url')) . '/storage/' . $path,
            $record->photos ?? [],
        );
        $data['type_label'] = $record->type === HandoverRecord::TYPE_PICKUP ? 'Remise' : 'Retour';

        return $data;
    }
}
