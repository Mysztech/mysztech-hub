<?php

namespace App\Services\Webhooks;

use App\Jobs\DeliverReceiptCreatedWebhook;
use App\Models\Receipt;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Str;

class ReceiptWebhookDispatcher
{
    /**
     * Pending lifecycle events, isolated by connection and transaction depth.
     * This turns multiple receipt-item changes in one transaction into one
     * post-commit delivery per receipt and event type.
     *
     * @var array<string, array<int, array<string, array<string, array{receipt_id: string, item_ids: array<int, string>}>>>
     */
    private static array $pending = [];

    /** @var array<string, int> */
    private static array $callbackTransactionLevels = [];

    public static function queue(Receipt $receipt, string $event, array $affectedReceiptItemIds = []): void
    {
        self::queueByReceiptId(
            (string) $receipt->getKey(),
            $event,
            $affectedReceiptItemIds,
            $receipt->getConnection(),
        );
    }

    /**
     * @param  array<int, string>  $affectedReceiptItemIds
     */
    public static function queueByReceiptId(
        string $receiptId,
        string $event,
        array $affectedReceiptItemIds,
        Connection $connection,
    ): void {
        $connectionName = $connection->getName();
        $transactionLevel = $connection->transactionLevel();

        $entry = self::$pending[$connectionName][$transactionLevel][$receiptId][$event]
            ?? ['receipt_id' => $receiptId, 'item_ids' => []];
        $entry['item_ids'] = array_values(array_unique(array_merge(
            $entry['item_ids'],
            array_values(array_filter($affectedReceiptItemIds, fn ($id) => $id !== '')),
        )));
        self::$pending[$connectionName][$transactionLevel][$receiptId][$event] = $entry;

        if (isset(self::$callbackTransactionLevels[$connectionName])) {
            return;
        }

        self::$callbackTransactionLevels[$connectionName] = $transactionLevel;
        $connection->afterCommit(fn () => self::flush($connectionName));
    }

    /**
     * Drop only work created inside the rolled-back transaction/savepoint.
     */
    public static function discardRolledBack(TransactionRolledBack $event): void
    {
        $connectionName = $event->connectionName;
        $transactionLevel = $event->connection->transactionLevel();

        foreach (array_keys(self::$pending[$connectionName] ?? []) as $level) {
            if ($level > $transactionLevel) {
                unset(self::$pending[$connectionName][$level]);
            }
        }

        if ((self::$callbackTransactionLevels[$connectionName] ?? -1) > $transactionLevel) {
            unset(self::$callbackTransactionLevels[$connectionName]);
        }
    }

    private static function flush(string $connectionName): void
    {
        $pending = self::$pending[$connectionName] ?? [];
        unset(self::$pending[$connectionName], self::$callbackTransactionLevels[$connectionName]);

        foreach ($pending as $eventsAtLevel) {
            foreach ($eventsAtLevel as $eventsForReceipt) {
                foreach ($eventsForReceipt as $event => $entry) {
                    DeliverReceiptCreatedWebhook::dispatch(
                        $entry['receipt_id'],
                        (string) Str::uuid(),
                        $event,
                        $entry['item_ids'],
                    )->onQueue(config('services.receipt_webhook.queue', 'default'));
                }
            }
        }
    }
}
