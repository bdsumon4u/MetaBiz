<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Client;
use Exception;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class AddFundsAction
{
    public function handle(Client $client, array $data): void
    {
        try {
            DB::beginTransaction();

            $amountBdt = (float) $data['amount_bdt'];
            $customRate = isset($data['custom_usd_rate']) && $data['custom_usd_rate'] > 0
                ? (float) $data['custom_usd_rate']
                : null;

            // Update client's custom rate if provided
            if ($customRate && $data['use_custom_rate']) {
                $client->update([
                    'custom_usd_rate' => $customRate,
                    'use_custom_rate' => true,
                ]);
            }

            // Calculate USD amount
            $usdAmount = $client->convertBdtToUsd($amountBdt);
            $keepInCrm = isset($data['keep_in_crm_usd']) ? (float) $data['keep_in_crm_usd'] : 0;
            $distributeAmount = $usdAmount - $keepInCrm;

            // Create fund transaction
            $transaction = $client->fundTransactions()->create([
                'transaction_type' => 'deposit',
                'amount_bdt' => $amountBdt,
                'amount_usd' => $usdAmount,
                'exchange_rate' => $client->current_usd_rate,
                'currency_from' => 'BDT',
                'currency_to' => 'USD',
                'status' => 'completed',
                'description' => $data['description'] ?? 'Fund deposit',
                'distribution_details' => [
                    'keep_in_crm' => $keepInCrm,
                    'distribute' => $distributeAmount,
                    'notes' => $data['distribution_notes'] ?? null,
                ],
                'remaining_balance_usd' => $keepInCrm,
                'processed_at' => now(),
            ]);

            // Update client balances
            $client->increment('balance_bdt', $amountBdt);
            $client->increment('total_deposited_bdt', $amountBdt);
            $client->increment('total_deposited_usd', $usdAmount);

            // If there's an amount to distribute, add it to USD balance
            if ($distributeAmount > 0) {
                $client->increment('credit_balance', $distributeAmount);
            }

            DB::commit();

            Notification::make()
                ->title('Funds Added Successfully')
                ->body("Added ৳{$amountBdt} (${$usdAmount}) to {$client->name}")
                ->success()
                ->send();

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to add funds to client: '.$e->getMessage(), [
                'client_id' => $client->id,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            Notification::make()
                ->title('Failed to Add Funds')
                ->body('An error occurred while processing the fund deposit.')
                ->danger()
                ->send();

            throw $e;
        }
    }
}
