<?php

namespace Modules\Core\Services;

abstract class BaseService
{
    /**
     * Execute a callback within a database transaction.
     *
     * @template TValue
     *
     * @param  callable(): TValue  $callback
     * @return TValue
     *
     * @throws \Throwable
     */
    protected function transaction(callable $callback): mixed
    {
        return \DB::transaction($callback);
    }

    /**
     * Log an error message.
     */
    protected function logError(string $message, array $context = []): void
    {
        \Log::error($message, $context);
    }

    /**
     * Log an info message.
     */
    protected function logInfo(string $message, array $context = []): void
    {
        \Log::info($message, $context);
    }
}
