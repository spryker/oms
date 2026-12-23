<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Oms\Business\Lock;

use DateInterval;
use DateMalformedIntervalStringException;
use DateTime;
use Exception;
use Generated\Shared\Transfer\LockTransfer;
use Orm\Zed\Oms\Persistence\SpyOmsStateMachineLock;
use Propel\Runtime\Exception\PropelException;
use Propel\Runtime\Propel;
use RuntimeException;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use Spryker\Zed\Oms\Business\Exception\LockException;
use Spryker\Zed\Oms\OmsConfig;
use Spryker\Zed\Oms\Persistence\OmsQueryContainerInterface;
use Spryker\Zed\OmsExtension\Dependency\Plugin\OmsLockPluginInterface;
use Spryker\Zed\Propel\Persistence\BatchProcessor\ActiveRecordBatchProcessorTrait;

class TriggerLocker implements LockerInterface
{
    use ActiveRecordBatchProcessorTrait;
    use TransactionTrait;

    protected const int RELEASE_CHUNK_SIZE = 200;

    /**
     * @var string
     */
    protected const LOCK_ENTITY_ITEM = 'oms_trigger_locker_item';

    /**
     * @var string
     */
    protected const LOCK_ENTITY_ORDER = 'oms_trigger_locker_order';

    public function __construct(
        protected OmsQueryContainerInterface $queryContainer,
        protected OmsConfig $omsConfig,
        protected ?OmsLockPluginInterface $omsLockPlugin = null
    ) {
    }

    /**
     * Attempts to save a lock entity, and if it fails due to unique identifier constraint (entity already locked) -
     * throws a LockException
     *
     * @param array<string>|string $identifiers
     * @param string|null $details
     * @param bool $blocking
     *
     * @throws \Spryker\Zed\Oms\Business\Exception\LockException
     *
     * @return bool
     */
    public function acquire($identifiers, $details = null, bool $blocking = false)
    {
        if (is_array($identifiers)) {
            return $this->acquireBatch($identifiers, $details);
        }

        if ($this->omsLockPlugin) {
            return $this->acquireLockWithExternalMechanism([$identifiers], $blocking);
        }

        $stateMachineLockEntity = $this->createStateMachineLockEntity();

        $stateMachineLockEntity->setIdentifier($identifiers);
        $stateMachineLockEntity->setExpires($this->createExpirationDate());
        $stateMachineLockEntity->setDetails($details);

        try {
            $affectedRows = $stateMachineLockEntity->save();
        } catch (PropelException $exception) {
            throw new LockException(
                sprintf(
                    'State machine trigger is locked. Propel exception: %s',
                    $exception->getMessage(),
                ),
                $exception->getCode(),
                $exception,
            );
        }

        return $affectedRows > 0;
    }

    /**
     * @param array<string>|string $identifiers
     * @param bool $blocking
     *
     * @return bool
     */
    public function acquireForOrder($identifiers, bool $blocking = false): bool
    {
        return $this->acquireLockWithExternalMechanism([$identifiers], $blocking, static::LOCK_ENTITY_ORDER);
    }

    /**
     * @param array<string>|string $identifiers
     *
     * @return void
     */
    public function releaseForOrder($identifiers): void
    {
        if (!is_array($identifiers)) {
            $identifiers = [$identifiers];
        }

        $lockTransfers = $this->mapLockTransfers($identifiers, false, static::LOCK_ENTITY_ORDER);
        foreach ($lockTransfers as $lockTransfer) {
            $this->omsLockPlugin->releaseLock($lockTransfer);
        }
    }

    /**
     * @param array<string>|string $identifiers
     *
     * @return void
     */
    public function release($identifiers)
    {
        if ($this->omsLockPlugin) {
            if (!is_array($identifiers)) {
                $identifiers = [$identifiers];
            }

            $lockTransfers = $this->mapLockTransfers($identifiers);
            foreach ($lockTransfers as $lockTransfer) {
                $this->omsLockPlugin->releaseLock($lockTransfer);
            }

            return;
        }

        $identifiers = array_unique((array)$identifiers);
        sort($identifiers, SORT_STRING);
        $isCallerTransactionOpen = Propel::getConnection()->inTransaction();

        foreach (array_chunk($identifiers, max(1, static::RELEASE_CHUNK_SIZE)) as $identifierChunk) {
            $this->releaseChunk($identifierChunk, $isCallerTransactionOpen);
        }
    }

    /**
     * @param array<string> $identifiers
     *
     * @throws \Exception
     */
    protected function releaseChunk(array $identifiers, bool $isCallerTransactionOpen): void
    {
        try {
            $this->getTransactionHandler()->handleTransaction(function () use ($identifiers): void {
                $this->deleteLocksOneByOne($identifiers);
            });
        } catch (Exception $exception) {
            if ($isCallerTransactionOpen) {
                throw $exception;
            }

            $this->deleteLocksOneByOne($identifiers);
        }
    }

    /**
     * @param array<string> $identifiers
     */
    protected function deleteLocksOneByOne(array $identifiers): void
    {
        // To avoid deadlocks in concurrent requests removing is done one by one,
        // see https://dev.mysql.com/doc/refman/8.4/en/innodb-locking.html#innodb-gap-locks
        // The gap locks stay until the chunk is committed, so inserts of other identifiers between the deleted ones can wait.
        foreach ($identifiers as $identifier) {
            $this->queryContainer
                ->queryLockItemsByIdentifier($identifier)
                ->delete();
        }
    }

    /**
     * @return void
     */
    public function clearLocks()
    {
        $this->queryContainer
            ->queryLockedItemsByExpirationDate(new DateTime('now'))
            ->delete();
    }

    /**
     * @param array $identifiers
     * @param string|null $details
     *
     * @throws \Spryker\Zed\Oms\Business\Exception\LockException
     *
     * @return bool
     */
    protected function acquireBatch(array $identifiers, ?string $details = null): bool
    {
        if ($this->omsLockPlugin) {
            return $this->acquireLockWithExternalMechanism($identifiers);
        }

        $expirationDate = $this->createExpirationDate();

        foreach ($identifiers as $identifier) {
            $stateMachineLockEntity = $this->createStateMachineLockEntity();

            $stateMachineLockEntity->setIdentifier($identifier);
            $stateMachineLockEntity->setExpires($expirationDate);
            $stateMachineLockEntity->setDetails($details);

            $this->persist($stateMachineLockEntity);
        }

        try {
            $isCommitSuccess = $this->getTransactionHandler()->handleTransaction(fn (): bool => $this->commitIdentical());
        } catch (Exception $exception) {
            throw new LockException(
                sprintf(
                    'State machine trigger is locked. Propel exception: %s',
                    $exception->getMessage(),
                ),
                $exception->getCode(),
                $exception,
            );
        } finally {
            $this->resetEntitiesForCommit();
        }

        return $isCommitSuccess;
    }

    /**
     * @throws \RuntimeException
     *
     * @return \DateTime
     */
    protected function createExpirationDate()
    {
        $lockerTimeoutInterval = $this->omsConfig->getStateMachineLockerTimeoutInterval();

        try {
            $dateInterval = DateInterval::createFromDateString($lockerTimeoutInterval);
        } catch (DateMalformedIntervalStringException $exception) {
            throw new RuntimeException(
                sprintf('Cannot create a DateInterval from `OmsConfig::getStateMachineLockerTimeoutInterval()` value "%s".', $lockerTimeoutInterval),
                0,
                $exception,
            );
        }

        $expirationDate = new DateTime();
        $expirationDate->add($dateInterval);

        return $expirationDate;
    }

    /**
     * @return \Orm\Zed\Oms\Persistence\SpyOmsStateMachineLock
     */
    protected function createStateMachineLockEntity()
    {
        return new SpyOmsStateMachineLock();
    }

    protected function acquireLockWithExternalMechanism(array $identifiers, bool $blocking = false, string $entity = self::LOCK_ENTITY_ITEM): bool
    {
        $lockTransfers = $this->mapLockTransfers($identifiers, $blocking, $entity);

        foreach ($lockTransfers as $lockTransfer) {
            if ($this->omsLockPlugin->acquireLock($lockTransfer)->getResult() === false) {
                return false;
            }
        }

        return true;
    }

    protected function mapLockTransfers(array $identifiers, bool $blocking = false, string $entity = self::LOCK_ENTITY_ITEM): array
    {
        $lockTransfers = [];
        $expiration = $this->omsConfig->getStateMachineLockerTimeoutIntervalInSeconds();
        foreach ($identifiers as $identifier) {
            $lockTransfers[] = (new LockTransfer())
                ->setEntityName($entity)
                ->setKey($identifier)
                ->setBlocking($blocking)
                ->setExpiration($expiration);
        }

        return $lockTransfers;
    }
}
