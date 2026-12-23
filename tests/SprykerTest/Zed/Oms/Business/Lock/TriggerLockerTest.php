<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oms\Business\Lock;

use Closure;
use Codeception\Test\Unit;
use DateInterval;
use DateTime;
use Orm\Zed\Oms\Persistence\SpyOmsStateMachineLock;
use Orm\Zed\Oms\Persistence\SpyOmsStateMachineLockQuery;
use Propel\Runtime\Exception\PropelException;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionHandlerFactory;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionHandlerInterface;
use Spryker\Zed\Oms\Business\Exception\LockException;
use Spryker\Zed\Oms\Business\Lock\TriggerLocker;
use Spryker\Zed\Oms\OmsConfig;
use Spryker\Zed\Oms\Persistence\OmsQueryContainer;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oms
 * @group Business
 * @group Lock
 * @group TriggerLockerTest
 * Add your own group annotations below this line
 */
class TriggerLockerTest extends Unit
{
    /**
     * @var int
     */
    protected const INTEGER_OVERFLOW_VALUE = 2147483648;

    /**
     * @var \SprykerTest\Zed\Oms\OmsBusinessTester
     */
    protected $tester;

    public function testAcquireWithSingleIdentifierWillAcquireSingleLockEntry(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $triggerLocker->acquire('1');

        $this->tester->assertLockedEntityCount(1);
    }

    public function testAcquireWithAnArrayOfIdentifierWillAcquireMultipleLockEntries(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $triggerLocker->acquire([1, 2]);

        $this->tester->assertLockedEntityCount(2);
    }

    public function testAcquireWithSingleIdentifierThrowsExceptionWhenEntryIsAlreadyLocked(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $triggerLocker->acquire('1');

        $this->expectException(LockException::class);
        $triggerLocker->acquire('1');
    }

    public function testAcquireWithAnArrayOfIdentifierThrowsExceptionWhenAtLEastOneEntryIsAlreadyLocked(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $triggerLocker->acquire([1, 2, 3]);

        $this->expectException(LockException::class);
        $triggerLocker->acquire([2]);
    }

    /**
     * @disableTransaction
     */
    public function testAcquireKeepsNoLocksWhenIdentifierInLaterChunkIsAlreadyLocked(): void
    {
        // Arrange
        $identifiers = range(static::INTEGER_OVERFLOW_VALUE, static::INTEGER_OVERFLOW_VALUE + 249);
        $lockedIdentifier = end($identifiers);
        $this->tester->createTriggerLocker()->acquire([$lockedIdentifier]);
        $isLockExceptionThrown = false;

        // Act
        try {
            $this->tester->createTriggerLocker()->acquire($identifiers);
        } catch (LockException) {
            $isLockExceptionThrown = true;
        } finally {
            $lockedIdentifiers = SpyOmsStateMachineLockQuery::create()->filterByIdentifier_In($identifiers)->select(['Identifier'])->find()->getData();
            $this->tester->createTriggerLocker()->release($identifiers);
        }

        // Assert
        $this->assertTrue($isLockExceptionThrown);
        $this->assertSame([(string)$lockedIdentifier], $lockedIdentifiers);
    }

    /**
     * @disableTransaction
     */
    public function testAcquireLocksFreeIdentifierWhenPreviousAcquireOfSameLockerFailed(): void
    {
        // Arrange
        $lockedIdentifier = static::INTEGER_OVERFLOW_VALUE;
        $freeIdentifier = static::INTEGER_OVERFLOW_VALUE + 1;
        $identifiers = [$lockedIdentifier, $freeIdentifier];
        $this->tester->createTriggerLocker()->acquire([$lockedIdentifier]);
        $triggerLocker = $this->tester->createTriggerLocker();
        $isLockExceptionThrown = false;

        // Act
        try {
            try {
                $triggerLocker->acquire([$lockedIdentifier]);
            } catch (LockException) {
                $isLockExceptionThrown = true;
            }

            $isAcquired = $triggerLocker->acquire([$freeIdentifier]);
        } finally {
            $locksCount = SpyOmsStateMachineLockQuery::create()->filterByIdentifier_In($identifiers)->count();
            $this->tester->createTriggerLocker()->release($identifiers);
        }

        // Assert
        $this->assertTrue($isLockExceptionThrown);
        $this->assertTrue($isAcquired);
        $this->assertSame(2, $locksCount);
    }

    public function testReleaseSingleIdentifier(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $triggerLocker->acquire('1');
        $this->tester->assertLockedEntityCount(1);
        $triggerLocker->release('1');
        $this->tester->assertLockedEntityCount(0);
    }

    public function testReleaseMultipleIdentifier(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $triggerLocker->acquire([1, 2]);
        $this->tester->assertLockedEntityCount(2);
        $triggerLocker->release([1, 2]);
        $this->tester->assertLockedEntityCount(0);
    }

    public function testReleaseUsesOneTransactionPerChunkAndKeepsOtherLocksWhenIdentifiersExceedChunkSize(): void
    {
        // Arrange
        $identifiers = range(1, 401);
        $otherIdentifier = 402;
        $triggerLocker = $this->createTriggerLockerExpectingTransactions(3);
        $this->tester->createTriggerLocker()->acquire([...$identifiers, $otherIdentifier]);

        // Act
        $triggerLocker->release($identifiers);

        // Assert
        $this->tester->assertLockedEntityCount(1);
        $this->assertNotNull(SpyOmsStateMachineLockQuery::create()->findOneByIdentifier((string)$otherIdentifier));
    }

    /**
     * @disableTransaction
     */
    public function testReleaseRemovesAllLocksWhenTransactionOfFirstChunkFails(): void
    {
        // Arrange
        $identifiers = range(static::INTEGER_OVERFLOW_VALUE, static::INTEGER_OVERFLOW_VALUE + 249);
        $this->tester->createTriggerLocker()->acquire($identifiers);
        $triggerLocker = $this->createTriggerLockerWithFailingFirstTransaction();

        // Act
        try {
            $triggerLocker->release($identifiers);
        } finally {
            $remainingLocksCount = SpyOmsStateMachineLockQuery::create()->filterByIdentifier_In($identifiers)->count();
            $this->tester->createTriggerLocker()->release($identifiers);
        }

        // Assert
        $this->assertSame(0, $remainingLocksCount);
    }

    public function testClearLocksWillRemoveAllLockEntries(): void
    {
        $triggerLocker = $this->tester->createTriggerLocker();
        $dateTime = new DateTime();
        $dateTime->sub(DateInterval::createFromDateString('1 day'));
        $omsStateMachineLockEntity = new SpyOmsStateMachineLock();
        $omsStateMachineLockEntity
            ->setIdentifier('1')
            ->setExpires($dateTime)
            ->save();
        $this->tester->assertLockedEntityCount(1);
        $triggerLocker->clearLocks();
        $this->tester->assertLockedEntityCount(0);
    }

    public function testBigintLockIdIsSupported(): void
    {
        // Act
        $this->tester->insertOmsStateMachineLockByIdUsingRawQuery(static::INTEGER_OVERFLOW_VALUE);

        $omsStateMachineLockQuery = new SpyOmsStateMachineLockQuery();
        $lockEntity = $omsStateMachineLockQuery->findOneByIdOmsStateMachineLock(static::INTEGER_OVERFLOW_VALUE);

        //Assert
        $this->assertNotNull($lockEntity);
    }

    protected function createTriggerLockerWithFailingFirstTransaction(): TriggerLocker
    {
        $transactionHandler = (new TransactionHandlerFactory())->createHandler();
        $failingTransactionHandlerMock = $this->createMock(TransactionHandlerInterface::class);
        $failingTransactionHandlerMock->method('handleTransaction')->willReturnCallback(fn (Closure $callback) => $transactionHandler->handleTransaction(function () use ($callback): void {
            $callback();

            throw new PropelException();
        }));
        $triggerLockerMock = $this->getMockBuilder(TriggerLocker::class)
            ->setConstructorArgs([new OmsQueryContainer(), new OmsConfig()])
            ->onlyMethods(['getTransactionHandler'])
            ->getMock();
        $triggerLockerMock->method('getTransactionHandler')->willReturnOnConsecutiveCalls($failingTransactionHandlerMock, $transactionHandler);

        return $triggerLockerMock;
    }

    protected function createTriggerLockerExpectingTransactions(int $expectedTransactionCount): TriggerLocker
    {
        $triggerLockerMock = $this->getMockBuilder(TriggerLocker::class)
            ->setConstructorArgs([new OmsQueryContainer(), new OmsConfig()])
            ->onlyMethods(['getTransactionHandler'])
            ->getMock();
        $triggerLockerMock->expects($this->exactly($expectedTransactionCount))
            ->method('getTransactionHandler')
            ->willReturnCallback(fn () => (new TransactionHandlerFactory())->createHandler());

        return $triggerLockerMock;
    }
}
