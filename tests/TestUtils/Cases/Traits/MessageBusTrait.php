<?php

declare(strict_types=1);

namespace App\Tests\TestUtils\Cases\Traits;

use Veelkoov\Debris\Vecs\Base\DVec;
use Zenstruck\Messenger\Test\InteractsWithMessenger;
use Zenstruck\Messenger\Test\Transport\TestTransport;
use Zenstruck\Messenger\Test\Transport\TransportEnvelopeCollection;

trait MessageBusTrait
{
    use InteractsWithMessenger;

    private function assertMessageBusQueueEmpty(): void
    {
        $this->getQueue()->assertEmpty();
    }

    private function getQueue(): TransportEnvelopeCollection
    {
        return $this->getTransport()->queue();
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $messageClass
     *
     * @return DVec<T>
     */
    private function getQueued(string $messageClass): DVec
    {
        return new DVec($this->getQueue()->messages($messageClass));
    }

    private function clearQueue(): void
    {
        $this->getTransport()->reset();
    }

    private function getTransport(): TestTransport
    {
        return $this->transport('async-msg-queue'); // TODO: Support async-urgent-msg-queue
    }
}
