<?php

declare(strict_types=1);

namespace App\Tests\TestUtils\Cases\Traits;

use Symfony\Component\Messenger\Envelope;
use Veelkoov\Debris\Vecs\Base\DVec;

trait MessageBusTrait
{
    /**
     * @template T of object
     *
     * @param class-string<T> $messageClass
     * @param string[]        $transports
     *
     * @return DVec<T>
     */
    private static function fzrkGetQueued(string $messageClass, array $transports = ['async-msg-queue', 'async-urgent-msg-queue']): DVec
    {
        /**
         * @var DVec<T> $result;
         */
        $result = new DVec();

        foreach ($transports as $transport) {
            foreach (static::getQueuedMessages($transport) as $envelope) {
                /** @var Envelope $envelope */
                if ($envelope->getMessage()::class === $messageClass) {
                    $result->add($envelope->getMessage());
                }
            }
        }

        return $result;
    }

    /** @param string[] $transports */
    private static function clearQueues(array $transports = ['async-msg-queue', 'async-urgent-msg-queue']): void
    {
        foreach ($transports as $transport) {
            static::getMessengerTransport($transport)->reset();

            // @phpstan-ignore foreach.nonIterable,method.notFound (I need this working NOW)
            foreach (static::getContainer()->getKeptState('messenger.transport.'.$transport) as $copy) {
                $copy->reset(); // @phpstan-ignore method.nonObject (I need this working NOW)
            }
        }
    }

    /** @param string[] $transports */
    public static function fzrkAssertNoQueuedMessages(array $transports = ['async-msg-queue', 'async-urgent-msg-queue']): void
    {
        foreach ($transports as $transport) {
            static::assertQueuedMessageCount(0, $transport);
        }
    }
}
