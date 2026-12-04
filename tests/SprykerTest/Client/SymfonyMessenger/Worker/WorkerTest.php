<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Client\SymfonyMessenger\Worker;

use ArrayObject;
use Codeception\Test\Unit;
use Generator;
use Spryker\Client\SymfonyMessenger\Worker\Worker;
use stdClass;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Client
 * @group SymfonyMessenger
 * @group Worker
 * @group WorkerTest
 * Add your own group annotations below this line
 */
class WorkerTest extends Unit
{
    protected const string TRANSPORT_NAME = 'queue-worker-start';

    protected const int TIME_LIMIT_SECONDS = 60;

    protected const int SECONDS_PER_MESSAGE = 30;

    protected const int AVAILABLE_MESSAGES = 100;

    /**
     * A scheduler transport that replays missed runs yields them all from one call of get(), so the worker
     * must check its time limit between messages and not only after the receiver has no more messages.
     */
    public function testRunStopsAtTheTimeLimitWhileTheReceiverStillYieldsMessages(): void
    {
        // Arrange
        $clock = new MockClock();
        $handledMessages = new ArrayObject();
        $worker = $this->createWorker($clock, $handledMessages);

        // Act
        $worker->run(['time-limit' => static::TIME_LIMIT_SECONDS, 'output' => new BufferedOutput()]);

        // Assert
        $this->assertCount(intdiv(static::TIME_LIMIT_SECONDS, static::SECONDS_PER_MESSAGE), $handledMessages);
    }

    public function testRunWithoutATimeLimitHandlesEveryMessageUntilTheWorkerIsStopped(): void
    {
        // Arrange
        $handledMessages = new ArrayObject();
        $worker = $this->createWorker(new MockClock(), $handledMessages, static::AVAILABLE_MESSAGES);

        // Act
        $worker->run(['output' => new BufferedOutput()]);

        // Assert
        $this->assertCount(static::AVAILABLE_MESSAGES, $handledMessages);
    }

    /**
     * @param \ArrayObject<int, \Symfony\Component\Messenger\Envelope> $handledMessages
     */
    protected function createWorker(MockClock $clock, ArrayObject $handledMessages, ?int $stopAfterMessageCount = null): Worker
    {
        $workerHolder = new ArrayObject();
        $messageBusMock = $this->createMock(MessageBusInterface::class);
        $messageBusMock
            ->method('dispatch')
            ->willReturnCallback(function (Envelope $envelope) use ($clock, $handledMessages, $workerHolder, $stopAfterMessageCount): Envelope {
                $handledMessages->append($envelope);
                $clock->sleep(static::SECONDS_PER_MESSAGE);

                if ($handledMessages->count() === $stopAfterMessageCount) {
                    $workerHolder[0]->stop();
                }

                return $envelope;
            });

        $workerHolder[0] = new Worker(
            [static::TRANSPORT_NAME => $this->createEndlessReceiver()],
            $messageBusMock,
            clock: $clock,
        );

        return $workerHolder[0];
    }

    protected function createEndlessReceiver(): ReceiverInterface
    {
        return new class (static::AVAILABLE_MESSAGES) implements ReceiverInterface {
            public function __construct(protected int $availableMessages)
            {
            }

            public function get(): Generator
            {
                for ($i = 0; $i < $this->availableMessages; $i++) {
                    yield new Envelope(new stdClass());
                }
            }

            public function ack(Envelope $envelope): void
            {
            }

            public function reject(Envelope $envelope): void
            {
            }
        };
    }
}
