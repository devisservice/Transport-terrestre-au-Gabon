<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Booking\PayRefund;
use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\RefundResource;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Remboursements de l'entreprise : suivi et validation au guichet.
 */
class RefundController extends Controller
{
    private const RELATIONS = ['booking.customer', 'paidBy'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(RefundStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $refunds = Refund::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->with(self::RELATIONS)
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        return RefundResource::collection($refunds);
    }

    public function pay(Request $request, Refund $refund, PayRefund $payRefund): RefundResource
    {
        /** @var User $cashier */
        $cashier = $request->user();

        return RefundResource::make($payRefund->handle($refund, $cashier)->load(self::RELATIONS));
    }
}
