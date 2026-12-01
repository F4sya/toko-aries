<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransService $midtransService,
        CheckoutService $checkoutService,
    ): JsonResponse {
        $notification = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'transaction_id' => ['required', 'string'],
            'payment_type' => ['nullable', 'string'],
            'fraud_status' => ['nullable', 'string'],
        ]);

        if (! $midtransService->verifyNotification($notification)) {
            return response()->json(['message' => 'Invalid notification signature.'], 403);
        }

        $transaction = Transaction::query()
            ->where('invoice_no', $notification['order_id'])
            ->first();

        if (! $transaction) {
            return response()->json(['message' => 'Transaction not found.'], 404);
        }

        $grossAmount = $notification['gross_amount'];

        if (
            (! is_string($grossAmount) && ! is_int($grossAmount))
            || ! $midtransService->grossAmountMatches($grossAmount, (int) $transaction->total)
        ) {
            return response()->json(['message' => 'Notification amount does not match the transaction.'], 422);
        }

        $providerStatus = $notification['transaction_status'];
        $fraudStatus = isset($notification['fraud_status'])
            ? strtolower($notification['fraud_status'])
            : null;

        if (
            in_array($providerStatus, ['settlement', 'capture'], true)
            && $notification['status_code'] === '200'
            && ($fraudStatus === null || $fraudStatus === 'accept')
        ) {
            $checkoutService->markPaid(
                $transaction,
                $notification['transaction_id'] ?? '',
                $notification['payment_type'] ?? null,
            );
        } else {
            $failureStatus = match ($providerStatus) {
                'deny', 'failure' => TransactionStatus::Failed,
                'expire' => TransactionStatus::Expired,
                'cancel' => TransactionStatus::Cancelled,
                default => null,
            };

            if ($failureStatus !== null) {
                $checkoutService->markUnsuccessful($transaction, $failureStatus);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
