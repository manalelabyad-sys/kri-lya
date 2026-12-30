<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDisputeRequest;
use App\Models\AuditLog;
use App\Models\Dispute;
use App\Models\RentalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Sprint 4 – contestations (litiges), CDC 6.1 / RG6 / RG7.
 *
 * Flux :
 *   ouvert (partie) → réponse de l'autre partie → décision admin
 *   → restitution du statut précédent (sauf si clôture déjà faite).
 *
 * Tant qu'un litige est ouvert, RentalRequestPolicy::complete()
 * refuse la clôture (RG6).
 */
class DisputeController extends Controller
{
    /** Mes litiges : ouverts par moi ou sur mes locations. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $disputes = Dispute::query()
            ->where(function ($query) use ($user) {
                $query->where('opened_by', $user->id)
                    ->orWhereHas('rental', fn ($q) => $q->where('owner_id', $user->id));
            })
            ->with(['rental.item:id,name,photos', 'opener:id,name', 'resolver:id,name'])
            ->latest()
            ->get()
            ->map(fn (Dispute $d) => $this->present($d));

        return response()->json(['disputes' => $disputes]);
    }

    public function show(Request $request, Dispute $dispute): JsonResponse
    {
        abort_unless($this->isParty($request, $dispute->rental) || $request->user()->role === 'admin', 403);

        $dispute->load([
            'rental.item:id,name,photos,deposit_amount',
            'rental.tenant:id,name', 'rental.owner:id,name',
            'opener:id,name', 'resolver:id,name',
        ]);

        return response()->json(['dispute' => $this->present($dispute)]);
    }

    /**
     * Ouvrir une contestation (RG6 → le statut passe à « Litige ouvert »).
     *
     * Fenêtre : pendant la location, ou 48 h après la confirmation
     * du retour (l'inspection ne reste pas ouverte éternellement).
     */
    public function store(StoreDisputeRequest $request, RentalRequest $rental): JsonResponse
    {
        $open = $rental->disputes()->where('status', Dispute::STATUS_OPEN)->exists();
        if ($open) {
            return response()->json(['message' => 'Un litige est déjà ouvert sur cette location.'], 422);
        }

        if ($error = $this->windowError($rental)) {
            return response()->json(['message' => $error], 422);
        }

        $data = $request->validated();
        $data['photos'] = $this->storePhotos($request, 'photos');
        $data['rental_request_id'] = $rental->id;
        $data['opened_by'] = $request->user()->id;
        $data['previous_status'] = $rental->status;

        $dispute = Dispute::create($data);

        // RG6 : le litige bloque la clôture → statut immédiat.
        $rental->update(['status' => RentalRequest::STATUS_DISPUTE]);

        AuditLog::record(
            $request->user()->id,
            'dispute.opened',
            'RentalRequest',
            $rental->id,
            ['dispute_id' => $dispute->id, 'reason' => $data['reason'], 'from' => $data['previous_status']],
            $request->ip(),
        );

        return response()->json([
            'dispute' => $this->present($dispute->fresh(['opener:id,name'])),
            'message' => 'Contestation ouverte. L\'autre partie peut répondre, puis un arbitrage sera rendu.',
        ], 201);
    }

    /**
     * Réponse de l'AUTRE partie (contre-preuves) : jamais l'oureur
     * ne répond à sa propre contestation.
     */
    public function respond(Request $request, Dispute $dispute): JsonResponse
    {
        $user = $request->user();

        if (! $this->isParty($request, $dispute->rental)) {
            abort(403);
        }
        if ($dispute->opened_by === $user->id) {
            return response()->json([
                'message' => 'Seule l\'autre partie peut répondre à cette contestation.',
            ], 403);
        }
        if (! $dispute->isOpen()) {
            return response()->json(['message' => 'Cette contestation est déjà résolue.'], 422);
        }

        $data = $request->validate([
            'response_description' => ['required', 'string', 'min:10', 'max:3000'],
            'response_photos' => ['nullable', 'array', 'max:8'],
            'response_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'response_description.required' => 'Décrivez votre réponse (10 caractères minimum).',
            'response_description.min' => 'Décrivez votre réponse en au moins 10 caractères.',
            'response_photos.*.image' => 'Chaque photo doit être une image.',
            'response_photos.*.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'response_photos.*.max' => 'Chaque photo ne doit pas dépasser 2 Mo.',
        ]);

        $dispute->update([
            'responded_by' => $user->id,
            'response_description' => $data['response_description'],
            'response_photos' => $this->storePhotos($request, 'response_photos'),
            'responded_at' => now(),
        ]);

        AuditLog::record(
            $user->id,
            'dispute.responded',
            'RentalRequest',
            $dispute->rental_request_id,
            ['dispute_id' => $dispute->id],
            $request->ip(),
        );

        return response()->json([
            'dispute' => $this->present($dispute->fresh(['opener:id,name'])),
            'message' => 'Réponse enregistrée avec vos preuves.',
        ]);
    }

    /**
     * Décision d'un administrateur (EF13) : sans faute, retenue sur
     * la caution (plafonnée par le montant remis) ou accord amiable.
     * Le statut de la location est restauré (RG6 levé).
     */
    public function resolve(Request $request, Dispute $dispute): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'admin', 403, 'Seul un administrateur peut statuer sur un litige.');

        if (! $dispute->isOpen()) {
            return response()->json(['message' => 'Cette contestation est déjà résolue.'], 422);
        }

        $data = $request->validate([
            'resolution' => ['required', Rule::in(['deposit_deducted', 'no_fault', 'amicable'])],
            'deposit_deducted' => ['nullable', 'numeric', 'min:0'],
            'resolution_note' => ['required', 'string', 'min:5', 'max:3000'],
        ], [
            'resolution.required' => 'Choisissez la décision.',
            'resolution.in' => 'Décision invalide.',
            'resolution_note.required' => 'La décision doit être motivée (5 caractères minimum).',
            'resolution_note.min' => 'La décision doit être motivée (5 caractères minimum).',
        ]);

        // Plafond : la caution réellement remise à la remise.
        $deposited = (float) ($dispute->rental->handovers()
            ->where('type', 'pickup')->value('deposit_amount') ?? 0);
        $deducted = $data['resolution'] === 'deposit_deducted'
            ? min((float) ($data['deposit_deducted'] ?? $deposited), $deposited)
            : 0;

        $dispute->update([
            'status' => Dispute::STATUS_RESOLVED,
            'resolution' => $data['resolution'],
            'deposit_deducted' => $deducted,
            'resolution_note' => $data['resolution_note'],
            'resolved_by' => $user->id,
            'resolved_at' => now(),
        ]);

        // RG6 levé → retour au statut d'avant le litige.
        $rental = $dispute->rental;
        $rental->update(['status' => $dispute->previous_status]);

        AuditLog::record(
            $user->id,
            'dispute.resolved',
            'RentalRequest',
            $rental->id,
            [
                'dispute_id' => $dispute->id,
                'resolution' => $data['resolution'],
                'deposit_deducted' => $deducted,
                'status_restored' => $dispute->previous_status,
            ],
            $request->ip(),
        );

        return response()->json([
            'dispute' => $this->present($dispute->fresh(['resolver:id,name'])),
            'message' => 'Décision enregistrée. Le litige est clos et la location peut reprendre son cours.',
        ]);
    }

    // ------------------------------------------------------------------

    /** Fenêtre d'ouverture : pendant la location ou 48 h après le retour. */
    private function windowError(RentalRequest $rental): ?string
    {
        $return = $rental->handovers()->where('type', 'return')->whereNotNull('confirmed_at')->first();

        if ($rental->status === RentalRequest::STATUS_ACCEPTED) {
            return null; // pendant la location : toujours ouvert
        }

        if ($rental->status === RentalRequest::STATUS_COMPLETED) {
            $reference = $return?->confirmed_at ?? $rental->completed_at;
            if ($reference && $reference->copy()->addHours(48)->isPast()) {
                return 'Délai de contestation dépassé : 48 h maximum après la confirmation du retour.';
            }

            return null;
        }

        return 'Aucune location en cours sur laquelle ouvrir une contestation.';
    }

    private function isParty(Request $request, RentalRequest $rental): bool
    {
        return in_array($request->user()->id, [$rental->tenant_id, $rental->owner_id], true);
    }

    /**
     * @return list<string>
     */
    private function storePhotos(Request $request, string $field): array
    {
        $paths = [];
        foreach ($request->file($field) ?? [] as $photo) {
            $paths[] = $photo->store('disputes', 'public');
        }

        return $paths;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Dispute $dispute): array
    {
        $data = $dispute->toArray();
        $base = str_replace('/api', '', config('app.url')) . '/storage/';

        $data['reason_label'] = Dispute::REASON_LABELS[$dispute->reason] ?? $dispute->reason;
        $data['resolution_label'] = $dispute->resolution
            ? (Dispute::RESOLUTION_LABELS[$dispute->resolution] ?? $dispute->resolution)
            : null;
        $data['photos_urls'] = array_map(fn (string $p) => $base . $p, $dispute->photos ?? []);
        $data['response_photos_urls'] = array_map(fn (string $p) => $base . $p, $dispute->response_photos ?? []);
        $data['status_label'] = $dispute->status === Dispute::STATUS_OPEN ? 'Ouvert' : 'Résolu';

        if ($dispute->relationLoaded('rental')) {
            $data['rental'] = array_merge($dispute->rental->toArray(), [
                'status_label' => RentalRequest::STATUS_LABELS[$dispute->rental->status] ?? $dispute->rental->status,
            ]);
        }

        return $data;
    }
}
