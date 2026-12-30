<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRentalRequestRequest;
use App\Models\AuditLog;
use App\Models\HandoverRecord;
use App\Models\Item;
use App\Models\RentalRequest;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Demandes de location (CDC 5.4, 6.1) – US6, US7, US8.
 */
class RentalRequestController extends Controller
{
    /**
     * US6 / EF5 – Prix estimatif calculé AVANT l'envoi de la demande.
     * Public : l'annonce l'est aussi, et aucun compte n'est requis pour consulter.
     */
    public function estimate(Request $request, Item $item): JsonResponse
    {
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        [$days, $total] = $this->price($item, $data['start_date'], $data['end_date']);

        return response()->json([
            'days' => $days,
            'price_per_day' => $item->price_per_day,
            'estimated_price' => $total,
        ]);
    }

    /**
     * US6 / EF5 – Envoi de la demande (statut « En attente »).
     * Contrôles : RG2 (déjà dans la règle d'autorisation), RG3 (dates),
     * période de disponibilité, et RG4 (chevauchement).
     */
    public function store(StoreRentalRequestRequest $request, Item $item): JsonResponse
    {
        $data = $request->validated();
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        // Période de disponibilité déclarée par le propriétaire (CDC 5.2).
        if ($error = $this->availabilityError($item, $start, $end)) {
            return response()->json(['message' => $error, 'errors' => ['start_date' => [$error]]], 422);
        }

        // RG4 : deux réservations confirmées ne peuvent pas se chevaucher.
        if (RentalRequest::query()->conflicting($item->id, $start->toDateString(), $end->toDateString())->exists()) {
            $error = 'Ces dates chevauchent une réservation déjà confirmée sur cet objet (RG4).';
            return response()->json(['message' => $error, 'errors' => ['start_date' => [$error]]], 422);
        }

        [$days, $total] = $this->price($item, $start, $end);

        $rental = RentalRequest::create([
            'item_id' => $item->id,
            'tenant_id' => $request->user()->id,
            'owner_id' => $item->owner_id,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days' => $days,
            'price_per_day' => $item->price_per_day,
            'estimated_price' => $total,
            'status' => RentalRequest::STATUS_PENDING,
        ]);

        $rental->load(['item:id,name,photos,city', 'tenant:id,name,avatar_path', 'owner:id,name,avatar_path']);

        return response()->json(['request' => $this->present($rental)], 201);
    }

    /**
     * US8 / US7 – Tableau de bord : demandes envoyées ET reçues,
     * avec leur statut (CDC 5.5).
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(RentalRequest::statuses())],
        ]);

        $base = fn () => RentalRequest::query()
            ->with(['item:id,name,photos,city,price_per_day', 'tenant:id,name,avatar_path', 'owner:id,name,avatar_path'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest();

        return response()->json([
            'sent' => $base()->sentBy($request->user()->id)->get()->map(fn ($r) => $this->present($r)),
            'received' => $base()->receivedBy($request->user()->id)->get()->map(fn ($r) => $this->present($r)),
        ]);
    }

    /** Détail d'une demande (US7/US8) – locataire ou propriétaire. */
    public function show(Request $request, RentalRequest $rental): JsonResponse
    {
        abort_unless($request->user()->can('view', $rental), 403);

        $rental->load(['item:id,name,photos,city,price_per_day,conditions,accessories',
            'tenant:id,name,avatar_path,phone,city', 'owner:id,name,avatar_path,phone,city']);

        return response()->json(['request' => $this->present($rental)]);
    }

    /**
     * US7 / EF7 – Acceptation (RG5 : propriétaire uniquement).
     * Refuse si une réservation confirmée chevauche déjà la période (RG4).
     */
    public function accept(Request $request, RentalRequest $rental): JsonResponse
    {
        abort_unless($request->user()->can('decide', $rental), 403);

        if ($rental->status !== RentalRequest::STATUS_PENDING) {
            return response()->json(['message' => 'Cette demande n\'est plus en attente.'], 422);
        }

        $conflict = RentalRequest::query()
            ->conflicting($rental->item_id, $rental->start_date->toDateString(), $rental->end_date->toDateString(), $rental->id)
            ->exists();

        if ($conflict) {
            $error = 'Impossible d\'accepter : une réservation confirmée chevauche déjà ces dates (RG4).';
            return response()->json(['message' => $error], 422);
        }

        $rental->update([
            'status' => RentalRequest::STATUS_ACCEPTED,
            'accepted_at' => now(),
        ]);

        AuditLog::record($request->user()->id, 'request.accepted', 'RentalRequest', $rental->id,
            ['from' => RentalRequest::STATUS_PENDING, 'to' => RentalRequest::STATUS_ACCEPTED], $request->ip());

        return response()->json([
            'request' => $this->present($rental->refresh()),
            'message' => 'Demande acceptée.',
        ]);
    }

    /** US7 / EF7 – Refus (RG5 : propriétaire uniquement). */
    public function refuse(Request $request, RentalRequest $rental): JsonResponse
    {
        abort_unless($request->user()->can('decide', $rental), 403);

        if ($rental->status !== RentalRequest::STATUS_PENDING) {
            return response()->json(['message' => 'Cette demande n\'est plus en attente.'], 422);
        }

        $data = $request->validate([
            'owner_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $rental->update([
            'status' => RentalRequest::STATUS_REFUSED,
            'owner_note' => $data['owner_note'] ?? null,
        ]);

        AuditLog::record($request->user()->id, 'request.refused', 'RentalRequest', $rental->id,
            ['from' => RentalRequest::STATUS_PENDING, 'to' => RentalRequest::STATUS_REFUSED], $request->ip());

        return response()->json([
            'request' => $this->present($rental->refresh()),
            'message' => 'Demande refusée.',
        ]);
    }

    /** Annulation par le locataire (CDC 6.1). */
    public function cancel(Request $request, RentalRequest $rental): JsonResponse
    {
        abort_unless($request->user()->can('cancel', $rental), 403);

        $from = $rental->status;
        $rental->update(['status' => RentalRequest::STATUS_CANCELLED]);

        AuditLog::record($request->user()->id, 'request.cancelled', 'RentalRequest', $rental->id,
            ['from' => $from, 'to' => RentalRequest::STATUS_CANCELLED], $request->ip());

        return response()->json([
            'request' => $this->present($rental->refresh()),
            'message' => 'Demande annulée.',
        ]);
    }

    /**
     * Clôture de la location (US9).
     *
     * RG6 : impossible tant qu'une contestation est ouverte.
     * Sprint 4 : le RETOUR doit être documenté et confirmé par les
     * deux parties — sinon aucune clôture (preuve partagée exigée).
     */
    public function complete(Request $request, RentalRequest $rental): JsonResponse
    {
        abort_unless($request->user()->can('complete', $rental), 403);

        $return = $rental->handovers()
            ->where('type', HandoverRecord::TYPE_RETURN)
            ->whereNotNull('confirmed_at')
            ->first();

        if ($return === null) {
            $error = 'Clôture impossible : le retour n\'a pas encore été documenté et confirmé par les deux parties.';
            return response()->json(['message' => $error], 422);
        }

        $rental->update([
            'status' => RentalRequest::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        AuditLog::record($request->user()->id, 'request.completed', 'RentalRequest', $rental->id,
            ['from' => RentalRequest::STATUS_ACCEPTED, 'to' => RentalRequest::STATUS_COMPLETED], $request->ip());

        return response()->json([
            'request' => $this->present($rental->refresh()),
            'message' => 'Location terminée.',
        ]);
    }

    // ------------------------------------------------------------------
    //  Règles métier partagées
    // ------------------------------------------------------------------

    /**
     * Durée en jours (dates inclusives) et prix estimatif.
     *
     * @return array{0: int, 1: string}
     */
    private function price(Item $item, Carbon|string $start, Carbon|string $end): array
    {
        $s = $start instanceof Carbon ? $start->copy()->startOfDay() : Carbon::parse($start)->startOfDay();
        $e = $end instanceof Carbon ? $end->copy()->startOfDay() : Carbon::parse($end)->startOfDay();

        // Du 1er au 3 juin = 3 jours (bornes inclusives).
        $days = max(1, (int) $s->diffInDays($e) + 1);

        $total = $days * (float) $item->price_per_day;

        return [$days, number_format($total, 2, '.', '')];
    }

    private function availabilityError(Item $item, Carbon $start, Carbon $end): ?string
    {
        if ($item->available_from && $start->lt(Carbon::parse($item->available_from)->startOfDay())) {
            return 'Cet objet n\'est disponible qu\'à partir du '.$item->available_from->format('d/m/Y').'.';
        }

        if ($item->available_to && $end->gt(Carbon::parse($item->available_to)->startOfDay())) {
            return 'Cet objet n\'est disponible que jusqu\'au '.$item->available_to->format('d/m/Y').'.';
        }

        return null;
    }

    /**
     * Réponse normalisée : ajoute le libellé français du statut (CDC 6.1).
     *
     * @return array<string, mixed>
     */
    private function present(RentalRequest $rental): array
    {
        $data = $rental->toArray();
        $data['status_label'] = RentalRequest::STATUS_LABELS[$rental->status] ?? $rental->status;

        return $data;
    }
}
