<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oms\Business\OrderStateMachine;

use ArrayObject;
use Closure;
use Codeception\Test\Unit;
use Error;
use Exception;
use Generated\Shared\Transfer\OmsCheckConditionsQueryCriteriaTransfer;
use Generated\Shared\Transfer\OmsEventTriggerResponseTransfer;
use Generated\Shared\Transfer\ReservationRequestTransfer;
use Orm\Zed\Oms\Persistence\SpyOmsOrderItemState;
use Orm\Zed\Oms\Persistence\SpyOmsOrderItemStateHistoryQuery;
use Orm\Zed\Oms\Persistence\SpyOmsOrderProcess;
use Orm\Zed\Oms\Persistence\SpyOmsTransitionLogQuery;
use Orm\Zed\Sales\Persistence\SpySalesOrder as ChildSpySalesOrder;
use Orm\Zed\Sales\Persistence\SpySalesOrderItem;
use Propel\Runtime\Propel;
use ReflectionClass;
use Spryker\Zed\Oms\Business\Notifier\EventTriggeredNotifier;
use Spryker\Zed\Oms\Business\OmsBusinessFactory;
use Spryker\Zed\Oms\Business\OrderStateMachine\BuilderInterface;
use Spryker\Zed\Oms\Business\OrderStateMachine\OrderStateMachine;
use Spryker\Zed\Oms\Business\OrderStateMachine\TimeoutInterface;
use Spryker\Zed\Oms\Business\Process\EventInterface;
use Spryker\Zed\Oms\Business\Process\ProcessInterface;
use Spryker\Zed\Oms\Business\Process\State;
use Spryker\Zed\Oms\Business\Process\StateInterface;
use Spryker\Zed\Oms\Business\Process\Transition;
use Spryker\Zed\Oms\Business\Util\ReadOnlyArrayObject;
use Spryker\Zed\Oms\Business\Util\ReservationInterface;
use Spryker\Zed\Oms\Business\Util\TransitionLogInterface;
use Spryker\Zed\Oms\Communication\Plugin\Oms\Command\CommandCollection;
use Spryker\Zed\Oms\Communication\Plugin\Oms\Command\CommandCollectionInterface;
use Spryker\Zed\Oms\Communication\Plugin\Oms\Condition\ConditionCollection;
use Spryker\Zed\Oms\Dependency\Plugin\Command\CommandByOrderInterface;
use Spryker\Zed\Oms\Dependency\Plugin\Command\CommandInterface;
use Spryker\Zed\Oms\Dependency\Plugin\Condition\ConditionCollectionInterface;
use Spryker\Zed\Oms\Dependency\Plugin\Condition\ConditionInterface;
use Spryker\Zed\Oms\OmsConfig;
use Spryker\Zed\Oms\OmsDependencyProvider;
use Spryker\Zed\Oms\Persistence\OmsQueryContainer;
use Spryker\Zed\Oms\Persistence\OmsQueryContainerInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oms
 * @group Business
 * @group OrderStateMachine
 * @group OrderStateMachineTest
 * Add your own group annotations below this line
 */
class OrderStateMachineTest extends Unit
{
    /**
     * @var string
     */
    public const CONDITION_NAME = 'conditionName';

    /**
     * @var string
     */
    public const COMMAND_NAME = 'commandName';

    protected const string PROCESS_DUMMY_PAYMENT = 'DummyPayment01';

    protected const string STATE_RESERVED = 'payment pending';

    protected const string STATE_NOT_RESERVED = 'invalid';

    protected const string RESERVATION_KEY_PART_A = 'key-part-a';

    protected const string RESERVATION_KEY_PART_B = 'key-part-b';

    protected const string LOCK_WAIT_TIMEOUT_MESSAGE = 'Lock wait timeout exceeded';

    protected const string PAST_STATE_CHANGE_DATE_TIME = '2020-01-01 00:00:00';

    protected const string NAME_CHANGED_BY_CONDITION = 'changed-by-condition';

    protected const string CONDITION_EXCEPTION_MESSAGE = 'condition failed';

    /**
     * @var \SprykerTest\Zed\Oms\OmsBusinessTester
     */
    protected $tester;

    public function testInstantiationConditionsArrayShouldConvertedToCollection(): void
    {
        $orderStateMachine = new OrderStateMachine(
            $this->getQueryContainerMock(),
            $this->getBuilderMock(),
            $this->getTransitionLogMock(),
            $this->getTimeoutMock(),
            new ReadOnlyArrayObject(),
            [static::CONDITION_NAME => $this->getConditionMock()],
            [],
            $this->getReservationMock(),
            new OmsConfig(),
            new EventTriggeredNotifier([]),
        );
        $reflection = new ReflectionClass(OrderStateMachine::class);
        $reflectionProperty = $reflection->getProperty('conditions');
        $conditions = $reflectionProperty->getValue($orderStateMachine);

        $this->assertInstanceOf(ConditionCollectionInterface::class, $conditions);
        $this->assertInstanceOf(ConditionInterface::class, $conditions->get(static::CONDITION_NAME));
    }

    public function testInstantiationWithConditionCollection(): void
    {
        $conditionCollection = new ConditionCollection();
        $conditionCollection->add($this->getConditionMock(), static::CONDITION_NAME);

        $orderStateMachine = new OrderStateMachine(
            $this->getQueryContainerMock(),
            $this->getBuilderMock(),
            $this->getTransitionLogMock(),
            $this->getTimeoutMock(),
            new ReadOnlyArrayObject(),
            $conditionCollection,
            [],
            $this->getReservationMock(),
            new OmsConfig(),
            new EventTriggeredNotifier([]),
        );
        $reflection = new ReflectionClass(OrderStateMachine::class);
        $reflectionProperty = $reflection->getProperty('conditions');
        $conditions = $reflectionProperty->getValue($orderStateMachine);

        $this->assertInstanceOf(ConditionCollectionInterface::class, $conditions);
        $this->assertInstanceOf(ConditionInterface::class, $conditions->get(static::CONDITION_NAME));
    }

    public function testInstantiationCommandsArrayShouldConvertedToCollection(): void
    {
        $orderStateMachine = new OrderStateMachine(
            $this->getQueryContainerMock(),
            $this->getBuilderMock(),
            $this->getTransitionLogMock(),
            $this->getTimeoutMock(),
            new ReadOnlyArrayObject(),
            [],
            [static::COMMAND_NAME => $this->getCommandMock()],
            $this->getReservationMock(),
            new OmsConfig(),
            new EventTriggeredNotifier([]),
        );
        $reflection = new ReflectionClass(OrderStateMachine::class);
        $reflectionProperty = $reflection->getProperty('commands');
        $commands = $reflectionProperty->getValue($orderStateMachine);

        $this->assertInstanceOf(CommandCollectionInterface::class, $commands);
        $this->assertInstanceOf(CommandInterface::class, $commands->get(static::COMMAND_NAME));
    }

    public function testInstantiationWithCommandCollection(): void
    {
        $commandCollection = new CommandCollection();
        $commandCollection->add($this->getCommandMock(), static::COMMAND_NAME);

        $orderStateMachine = new OrderStateMachine(
            $this->getQueryContainerMock(),
            $this->getBuilderMock(),
            $this->getTransitionLogMock(),
            $this->getTimeoutMock(),
            new ReadOnlyArrayObject(),
            [],
            $commandCollection,
            $this->getReservationMock(),
            new OmsConfig(),
            new EventTriggeredNotifier([]),
        );
        $reflection = new ReflectionClass(OrderStateMachine::class);
        $reflectionProperty = $reflection->getProperty('commands');
        $commands = $reflectionProperty->getValue($orderStateMachine);

        $this->assertInstanceOf(CommandCollectionInterface::class, $commands);
        $this->assertInstanceOf(CommandInterface::class, $commands->get(static::COMMAND_NAME));
    }

    /**
     * @return array<array>
     */
    public function conditionDataProvider(): array
    {
        return [
            'no store name, no limit' => [3, null, null],
            'no store name, limit' => [1, null, 1], // Will take only first created order
            'US store, no limit' => [2, 'US', null],
            'DE store, no limit' => [1, 'DE', null],
            'US store, no limit, single processor identifier' => [2, 'US', null, [2]],
            'US store, no limit, multiple processor identifiers' => [2, 'US', null, [1, 2]],
        ];
    }

    /**
     * This method will always create 2 orders:
     * - One DE order with one order item in a defined state.
     * - One US order with two order items in a defined state.
     *
     * @dataProvider conditionDataProvider
     *
     * @param int $expectedAffectedOrderItemsCount
     * @param string|null $storeName
     * @param int|null $limit
     * @param array<int> $omsProcessorIdentifiers
     *
     * @return void
     */
    public function testCheckConditionsWithCriteria(
        int $expectedAffectedOrderItemsCount,
        ?string $storeName = null,
        ?int $limit = null,
        array $omsProcessorIdentifiers = []
    ): void {
        // Arrange
        $stateName = 'condition-test';
        $processName = 'DummyPayment01';

        $methods = [
            'createStateToTransitionMap',
            'updateStateByTransition',
            'saveOrderItems',
            'filterItemsWithOnEnterEvent',
            'triggerOnEnterEvents',
            'runCommand',
        ];

        $orderStateMachineMock = $this->getOrderStatemachineMockForConditionsWithCriteriaTest($methods);
        $orderStateMachineMock->method('createStateToTransitionMap')->willReturn([$stateName => $stateName]);
        $orderStateMachineMock->method('updateStateByTransition')->willReturn([]);
        $orderStateMachineMock->method('filterItemsWithOnEnterEvent')->willReturn([]);

        $this->tester->createOrderWithOrderItemsInStateAndProcessForStore('DE', $stateName, $processName, 1, 1);
        $this->tester->createOrderWithOrderItemsInStateAndProcessForStore('US', $stateName, $processName, 2, 2);

        $omsCheckConditionQueryCriteriaTransfer = new OmsCheckConditionsQueryCriteriaTransfer();
        $omsCheckConditionQueryCriteriaTransfer
            ->setStoreName($storeName)
            ->setOmsProcessorIdentifiers($omsProcessorIdentifiers)
            ->setLimit($limit);

        // Act
        $affectedOrderItems = $orderStateMachineMock->checkConditions([], $omsCheckConditionQueryCriteriaTransfer);

        // Assert
        $this->assertSame(
            $expectedAffectedOrderItemsCount,
            $affectedOrderItems,
            sprintf('Expected "%s" sales order items but "%s" are processed.', $expectedAffectedOrderItemsCount, $affectedOrderItems),
        );
    }

    /**
     * @param array $methods
     *
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\OrderStateMachine\OrderStateMachine
     */
    protected function getOrderStatemachineMockForConditionsWithCriteriaTest(array $methods): OrderStateMachine
    {
        $conditionCollection = new ConditionCollection();
        $conditionCollection->add($this->getConditionMock(), static::CONDITION_NAME);

        /** @var \Spryker\Zed\Oms\OmsConfig $omsConfigMock */
        $omsConfigMock = $this->tester->getModuleConfig();
        $omsBusinessFactory = new OmsBusinessFactory();
        $omsBusinessFactory->setConfig($omsConfigMock);

        $orderStateMachineMockBuilder = $this
            ->getMockBuilder(OrderStateMachine::class)
            ->setConstructorArgs([
                new OmsQueryContainer(),
                $omsBusinessFactory->createOrderStateMachineBuilder(),
                $omsBusinessFactory->createUtilTransitionLog([]),
                $omsBusinessFactory->createOrderStateMachineTimeout(),
                $omsBusinessFactory->createUtilReadOnlyArrayObject($omsConfigMock->getActiveProcesses()),
                $conditionCollection,
                [],
                $omsBusinessFactory->createUtilReservation(),
                $omsConfigMock,
                $omsBusinessFactory->createEventTriggeredNotifier(),
            ])
            ->onlyMethods($methods);

        return $orderStateMachineMockBuilder->getMock();
    }

    /**
     * @dataProvider errorMessagesDataProvider
     *
     * @param string $messageText
     * @param \Exception $exception
     *
     * @return void
     */
    public function testTriggerEventReturnsCorrectErrorMessageInCaseOfCommandException(
        string $messageText,
        Exception $exception
    ) {
        // Arrange
        $commandMock = $this->getMockBuilder(CommandByOrderInterface::class)->getMock();
        $commandMock->method('run')->willThrowException($exception);

        $spySalesOrderItemMock = $this->getMockBuilder(SpySalesOrderItem::class)->getMock();
        $spyOmsOrderItemStateMock = $this->getMockBuilder(SpyOmsOrderItemState::class)->getMock();
        $spyOmsOrderProcessMock = $this->getMockBuilder(SpyOmsOrderProcess::class)->getMock();
        $spyOmsOrderProcessMock->method('getName')->willReturn('test');
        $spySalesOrderItemMock->method('getState')->willReturn($spyOmsOrderItemStateMock);
        $spySalesOrderItemMock->method('getProcess')->willReturn($spyOmsOrderProcessMock);
        $spySalesOrderItemMock->method('getOrder')->willReturn(
            $this->getMockBuilder(ChildSpySalesOrder::class)->getMock(),
        );

        $orderStateMachineMock = $this->getOrderStatemachineMockForConditionsWithCriteriaTest([
            'getCommand',
            'groupByOrderAndState',
            'logSourceState',
            'getProcesses',
            'initTransitionLog',
        ]);
        $orderStateMachineMock->method('getCommand')->willReturn($commandMock);
        $orderStateMachineMock->method('groupByOrderAndState')->willReturn(['key' => [$spySalesOrderItemMock]]);
        $eventMock = $this->getMockBuilder(EventInterface::class)->getMock();
        $eventMock->method('hasCommand')->willReturn(true);
        $stateMock = $this->getMockBuilder(StateInterface::class)->getMock();
        $stateMock->method('getEvent')->willReturn($eventMock);
        $processMock = $this->getMockBuilder(ProcessInterface::class)->getMock();
        $processMock->method('getStateFromAllProcesses')->willReturn($stateMock);
        $orderStateMachineMock->method('getProcesses')->willReturn(['test' => $processMock]);
        $transitionLogMock = $this->getMockBuilder(TransitionLogInterface::class)->getMock();
        $orderStateMachineMock->method('initTransitionLog')->willReturn($transitionLogMock);

        // Act
        $triggerEventReturnData = $orderStateMachineMock->triggerEvent('test', [], []);

        // Assert
        $this->assertInstanceOf(
            OmsEventTriggerResponseTransfer::class,
            $triggerEventReturnData[OmsConfig::OMS_EVENT_TRIGGER_RESPONSE],
        );
        $this->assertFalse($triggerEventReturnData[OmsConfig::OMS_EVENT_TRIGGER_RESPONSE]->getIsSuccessful());
        $this->assertCount(1, $triggerEventReturnData[OmsConfig::OMS_EVENT_TRIGGER_RESPONSE]->getMessages());
        $this->assertEquals($messageText, $triggerEventReturnData[OmsConfig::OMS_EVENT_TRIGGER_RESPONSE]->getMessages()[0]->getValue());
    }

    public function testTriggerEventShouldFilterOrderItemsWhenCommandReturnsUpdatedOrderItems(): void
    {
        // Arrange
        $orderItemId1 = 1;
        $orderItemId2 = 2;
        $processName = 'test-process';

        $salesOrderItemMock1 = $this->createSalesOrderItemMock($orderItemId1, $processName);
        $salesOrderItemMock2 = $this->createSalesOrderItemMock($orderItemId2, $processName);

        $commandMock = $this->getMockBuilder(CommandByOrderInterface::class)->getMock();
        $commandMock->method('run')->willReturn([
            'updatedOrderItems' => [$salesOrderItemMock1],
        ]);

        $transitionLogMock = $this->getMockBuilder(TransitionLogInterface::class)->getMock();
        $transitionLogMock->expects($this->once())->method('deleteLog')->with($orderItemId2);

        $orderStateMachineMock = $this->createOrderStateMachineForTriggerEventTest(
            $commandMock,
            $transitionLogMock,
            $processName,
        );
        $orderStateMachineMock->method('groupByOrderAndState')->willReturn(['key' => [$salesOrderItemMock1, $salesOrderItemMock2]]);

        // Act
        $orderStateMachineMock->triggerEvent('test-event', [$salesOrderItemMock1, $salesOrderItemMock2], []);
    }

    /**
     * @return array<array>
     */
    public function errorMessagesDataProvider(): array
    {
        return [
            ['test exception', new Exception('test exception')],
            ['Currently not executable.', new Exception()],
        ];
    }

    public function transitionOrderItemsDataProvider(): array
    {
        return [
            'fallback query' => [null, null],
            'store filter query' => ['DE', null],
            'limit filter query' => [null, 1],
            'store and limit filter query' => ['DE', 1],
        ];
    }

    /**
     * @dataProvider transitionOrderItemsDataProvider
     *
     * @param string|null $storeName
     * @param int|null $limit
     *
     * @return void
     */
    public function testCheckConditionsWillTransitionItemsToNewState(?string $storeName = null, ?int $limit = null)
    {
        // Arrange
        $orderItemStateName = 'payment pending';
        $salesOrderEntity = $this->tester->createOrderWithExpiredEventTimeoutOrderItemsForStore('DE', 'pay', $orderItemStateName, 1);
        $salesOrderItemCollection = $salesOrderEntity->getItems();
        $itemsWithExpectedSourceState = [];
        foreach ($salesOrderItemCollection as $salesOrderItem) {
            if ($salesOrderItem->getState()->getName() === $orderItemStateName) {
                $itemsWithExpectedSourceState[] = $salesOrderItem;
            }
        }

        $omsCheckConditionsQueryCriteriaTransfer = new OmsCheckConditionsQueryCriteriaTransfer();
        $omsCheckConditionsQueryCriteriaTransfer
            ->setStoreName($storeName)
            ->setLimit($limit);

        $orderStateMachineMock = $this->createOrderStatemachineMockForCheckConditionsWillTransitionOrderItem($orderItemStateName, 'paid');

        // Act
        $affectedOrderItems = $orderStateMachineMock->checkConditions([], $omsCheckConditionsQueryCriteriaTransfer);

        // Assert
        $expectedAffectedOrderItemsCount = 1;
        $this->assertSame(
            $expectedAffectedOrderItemsCount,
            $affectedOrderItems,
            sprintf('Expected "%s" sales order items but "%s" are processed.', $expectedAffectedOrderItemsCount, $affectedOrderItems),
        );

        $this->assertOrderItemsTransitionedIntoNewState($itemsWithExpectedSourceState, 'paid');
    }

    /**
     * @return array<string, array<bool>>
     */
    public function reservedFlagChangePositionDataProvider(): array
    {
        return [
            'item with changed reserved flag is first in batch' => [false],
            'item with changed reserved flag is last in batch' => [true],
        ];
    }

    /**
     * @dataProvider reservedFlagChangePositionDataProvider
     */
    public function testCheckConditionsForProcessUpdatesReservationOnlyForItemsWithChangedReservedFlag(bool $isChangedItemLast): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, 3);
        $changedOrderItem = $isChangedItemLast ? $orderItems[2] : $orderItems[0];
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState([$changedOrderItem], static::STATE_NOT_RESERVED, $this->createReservationSpyExpectingSingleUpdateForSku($changedOrderItem->getSku()));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);
    }

    public function testCheckConditionsForProcessUpdatesReservationOnceWhenSeveralItemsOfOneSkuChangeReservedFlag(): void
    {
        // Arrange
        $sku = uniqid('sku-', true);
        $orderItems = $this->createOrderItemsInStateWithSkus(static::STATE_RESERVED, [$sku, $sku, $sku]);
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyExpectingSingleUpdateForSku($sku));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);
    }

    public function testCheckConditionsForProcessUpdatesReservationsOrderedBySku(): void
    {
        // Arrange
        $skuPrefix = uniqid('sku-', true);
        $orderItems = $this->createOrderItemsInStateWithSkus(static::STATE_RESERVED, [$skuPrefix . 'c', $skuPrefix . 'a', $skuPrefix . 'b']);
        $updatedSkus = new ArrayObject();
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyCollectingUpdatedSkus($updatedSkus));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);

        // Assert
        $this->assertSame([$skuPrefix . 'a', $skuPrefix . 'b', $skuPrefix . 'c'], $updatedSkus->getArrayCopy());
    }

    public function testCheckConditionsForProcessUpdatesRemainingReservationsWithoutThrowingWhenOneReservationUpdateFails(): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, 3);
        $failingSku = $orderItems[1]->getSku();
        $updatedSkus = new ArrayObject();
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyFailingUpdatesOfSku($failingSku, $updatedSkus));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);

        // Assert
        $this->assertEqualsCanonicalizing([$orderItems[0]->getSku(), $failingSku, $failingSku, $orderItems[2]->getSku()], $updatedSkus->getArrayCopy());
    }

    public function testCheckConditionsForProcessRetriesFailedReservationUpdateOnce(): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, 1);
        $updatedSkus = new ArrayObject();
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyFailingFirstUpdate($updatedSkus));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);

        // Assert
        $this->assertSame([$orderItems[0]->getSku(), $orderItems[0]->getSku()], $updatedSkus->getArrayCopy());
    }

    public function testCheckConditionsForProcessThrowsReservationUpdateExceptionWithoutRetryWhenCallerTransactionIsOpen(): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, 2);
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyExpectingSingleUpdateThrowing(new Exception(static::LOCK_WAIT_TIMEOUT_MESSAGE)), true);

        // Expect
        $this->expectExceptionMessage(static::LOCK_WAIT_TIMEOUT_MESSAGE);

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);
    }

    public function testCheckConditionsForProcessThrowsErrorWhenReservationUpdateFailsWithError(): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, 2);
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyThrowing(new Error('Call to undefined method')));

        // Expect
        $this->expectException(Error::class);

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);
    }

    /**
     * @return array<string, array<\Closure>>
     */
    public function reservationKeyPartDataProvider(): array
    {
        return [
            'product offer reference' => [
                fn (SpySalesOrderItem $salesOrderItem, string $productOfferReference): SpySalesOrderItem => $salesOrderItem->setProductOfferReference($productOfferReference),
                fn (ReservationRequestTransfer $reservationRequestTransfer): ?string => $reservationRequestTransfer->getProductOfferReference(),
            ],
            'amount sku' => [
                fn (SpySalesOrderItem $salesOrderItem, string $amountSku): SpySalesOrderItem => $salesOrderItem->setAmountSku($amountSku),
                fn (ReservationRequestTransfer $reservationRequestTransfer): ?string => $reservationRequestTransfer->getAmountSku(),
            ],
        ];
    }

    /**
     * @dataProvider reservationKeyPartDataProvider
     */
    public function testCheckConditionsForProcessUpdatesReservationPerKeyPartWhenItemsOfOneSkuHaveDifferentKeyParts(
        Closure $orderItemKeyPartSetter,
        Closure $reservationRequestKeyPartReader
    ): void {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithOneSkuAndKeyParts(static::STATE_RESERVED, [static::RESERVATION_KEY_PART_B, static::RESERVATION_KEY_PART_A, static::RESERVATION_KEY_PART_B], $orderItemKeyPartSetter);
        $updatedKeyParts = new ArrayObject();
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyCollecting($updatedKeyParts, $reservationRequestKeyPartReader));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);

        // Assert
        $this->assertSame([static::RESERVATION_KEY_PART_A, static::RESERVATION_KEY_PART_B], $updatedKeyParts->getArrayCopy());
    }

    public function testCheckConditionsForProcessUpdatesEachReservationInOwnTransactionAfterOrderItemSaveTransactionIsClosed(): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, 2);
        $transactionNestingLevels = new ArrayObject();
        $orderStateMachine = $this->createOrderStateMachineMovingItemsToState($orderItems, static::STATE_NOT_RESERVED, $this->createReservationSpyCollectingTransactionNestingLevels($transactionNestingLevels));

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, [static::STATE_RESERVED => [static::STATE_NOT_RESERVED]], $orderItems);

        // Assert
        $expectedTransactionNestingLevel = $this->getTransactionNestingLevel() + 1;
        $this->assertSame([$expectedTransactionNestingLevel, $expectedTransactionNestingLevel], $transactionNestingLevels->getArrayCopy());
    }

    public function testCheckConditionsForProcessKeepsLastStateChangeAndWritesNoLogWhenStateDoesNotChange(): void
    {
        // Arrange
        [$orderItem] = $this->createOrderItemsWithPastLastStateChange(1);
        $orderStateMachine = $this->createOrderStateMachineWithConditionCheck(fn (): bool => false);

        // Act
        $affectedOrderItemsCount = $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, $this->createConditionalStateToTransitionsMap(), [$orderItem]);

        // Assert
        $this->assertSame(1, $affectedOrderItemsCount);
        $this->assertOrderItemIsNotTransitioned($orderItem);
    }

    /**
     * @dataProvider changedOrderItemPositionDataProvider
     */
    public function testCheckConditionsForProcessWritesOnlyItemsWithChangedStateWhenBatchIsMixed(int $changedOrderItemPosition): void
    {
        // Arrange
        $orderItems = $this->createOrderItemsWithPastLastStateChange(3);
        $changedOrderItem = $orderItems[$changedOrderItemPosition];
        $stateHistoryCount = $this->countStateHistoryEntries($changedOrderItem);
        $orderStateMachine = $this->createOrderStateMachineWithConditionCheck(fn (SpySalesOrderItem $orderItem): bool => $orderItem->getIdSalesOrderItem() === $changedOrderItem->getIdSalesOrderItem());

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, $this->createConditionalStateToTransitionsMap(), $orderItems);

        // Assert
        unset($orderItems[$changedOrderItemPosition]);
        array_map(fn (SpySalesOrderItem $orderItem) => $this->assertOrderItemIsNotTransitioned($orderItem), $orderItems);
        $changedOrderItem->reload();
        $this->assertSame(static::STATE_NOT_RESERVED, $changedOrderItem->getState()->getName());
        $this->assertNotSame(static::PAST_STATE_CHANGE_DATE_TIME, $changedOrderItem->getLastStateChange('Y-m-d H:i:s'));
        $this->assertSame($stateHistoryCount + 1, $this->countStateHistoryEntries($changedOrderItem));
        $this->assertSame(1, $this->countTransitionLogs($changedOrderItem));
    }

    /**
     * @return array<string, array<int>>
     */
    public function changedOrderItemPositionDataProvider(): array
    {
        return [
            'changed item is first in batch' => [0],
            'changed item is last in batch' => [2],
        ];
    }

    public function testCheckConditionsForProcessSavesItemModifiedByConditionWhenStateDoesNotChange(): void
    {
        // Arrange
        [$orderItem] = $this->createOrderItemsWithPastLastStateChange(1);
        $orderStateMachine = $this->createOrderStateMachineWithConditionCheck(function (SpySalesOrderItem $orderItem): bool {
            $orderItem->setName(static::NAME_CHANGED_BY_CONDITION);

            return false;
        });

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, $this->createConditionalStateToTransitionsMap(), [$orderItem]);

        // Assert
        $this->assertOrderItemIsNotTransitioned($orderItem);
        $this->assertSame(static::NAME_CHANGED_BY_CONDITION, $orderItem->getName());
    }

    public function testCheckConditionsForProcessKeepsLastStateChangeAndWritesNoLogWhenConditionIsTrueAndTargetStateIsSourceState(): void
    {
        // Arrange
        [$orderItem] = $this->createOrderItemsWithPastLastStateChange(1);
        $orderStateMachine = $this->createOrderStateMachineWithConditionCheck(fn (): bool => true);

        // Act
        $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, $this->createConditionalStateToTransitionsMap(static::STATE_RESERVED), [$orderItem]);

        // Assert
        $this->assertOrderItemIsNotTransitioned($orderItem);
    }

    public function testCheckConditionsForProcessWritesErrorLogWhenConditionOfLaterItemThrowsException(): void
    {
        // Arrange
        [$unchangedOrderItem, $failedOrderItem] = $this->createOrderItemsWithPastLastStateChange(2);
        $orderStateMachine = $this->createOrderStateMachineWithConditionCheck(fn (SpySalesOrderItem $orderItem): bool => $orderItem->getIdSalesOrderItem() === $failedOrderItem->getIdSalesOrderItem() ? throw new Exception(static::CONDITION_EXCEPTION_MESSAGE) : false);
        $exceptionMessage = null;

        // Act
        try {
            $orderStateMachine->checkConditionsForProcess($this->createDummyPaymentProcess(), null, $this->createConditionalStateToTransitionsMap(), [$unchangedOrderItem, $failedOrderItem]);
        } catch (Exception $exception) {
            $exceptionMessage = $exception->getMessage();
        }

        // Assert
        $this->assertSame(static::CONDITION_EXCEPTION_MESSAGE, $exceptionMessage);
        $transitionLogEntity = SpyOmsTransitionLogQuery::create()->filterByIsError(true)->findOneByFkSalesOrderItem($failedOrderItem->getIdSalesOrderItem());
        $this->assertNotNull($transitionLogEntity);
        $this->assertStringContainsString(static::CONDITION_EXCEPTION_MESSAGE, $transitionLogEntity->getErrorMessage());
    }

    /**
     * @return array<\Orm\Zed\Sales\Persistence\SpySalesOrderItem>
     */
    protected function createOrderItemsWithPastLastStateChange(int $orderItemsAmount): array
    {
        $orderItems = $this->createOrderItemsInStateWithUniqueSkus(static::STATE_RESERVED, $orderItemsAmount);
        foreach ($orderItems as $orderItem) {
            $orderItem->setLastStateChange(static::PAST_STATE_CHANGE_DATE_TIME)->save();
        }

        return $orderItems;
    }

    /**
     * @return array<string, array<\Spryker\Zed\Oms\Business\Process\TransitionInterface>>
     */
    protected function createConditionalStateToTransitionsMap(string $targetStateName = self::STATE_NOT_RESERVED): array
    {
        $targetState = new State();
        $targetState->setName($targetStateName);
        $transition = new Transition();
        $transition->setCondition(static::CONDITION_NAME);
        $transition->setTarget($targetState);

        return [static::STATE_RESERVED => [$transition]];
    }

    protected function createOrderStateMachineWithConditionCheck(Closure $conditionCheck): OrderStateMachine
    {
        $conditionMock = $this->getConditionMock();
        $conditionMock->method('check')->willReturnCallback($conditionCheck);
        /** @var \Spryker\Zed\Oms\OmsConfig $omsConfig */
        $omsConfig = $this->tester->getModuleConfig();
        $omsBusinessFactory = new OmsBusinessFactory();
        $omsBusinessFactory->setConfig($omsConfig);

        return new OrderStateMachine(
            new OmsQueryContainer(),
            $omsBusinessFactory->createOrderStateMachineBuilder(),
            $omsBusinessFactory->createUtilTransitionLog([]),
            $omsBusinessFactory->createOrderStateMachineTimeout(),
            $omsBusinessFactory->createUtilReadOnlyArrayObject([static::PROCESS_DUMMY_PAYMENT]),
            (new ConditionCollection())->add($conditionMock, static::CONDITION_NAME),
            [],
            $this->getReservationMock(),
            $omsConfig,
            $omsBusinessFactory->createEventTriggeredNotifier(),
        );
    }

    protected function assertOrderItemIsNotTransitioned(SpySalesOrderItem $orderItem): void
    {
        $orderItem->reload();

        $this->assertSame(static::STATE_RESERVED, $orderItem->getState()->getName());
        $this->assertSame(static::PAST_STATE_CHANGE_DATE_TIME, $orderItem->getLastStateChange('Y-m-d H:i:s'));
        $this->assertSame(0, $this->countTransitionLogs($orderItem));
    }

    protected function countTransitionLogs(SpySalesOrderItem $orderItem): int
    {
        return SpyOmsTransitionLogQuery::create()->filterByFkSalesOrderItem($orderItem->getIdSalesOrderItem())->count();
    }

    protected function countStateHistoryEntries(SpySalesOrderItem $orderItem): int
    {
        return SpyOmsOrderItemStateHistoryQuery::create()->filterByFkSalesOrderItem($orderItem->getIdSalesOrderItem())->count();
    }

    /**
     * @return array<\Orm\Zed\Sales\Persistence\SpySalesOrderItem>
     */
    protected function createOrderItemsInStateWithUniqueSkus(string $stateName, int $orderItemsAmount): array
    {
        $skus = [];
        for ($i = 0; $i < $orderItemsAmount; $i++) {
            $skus[] = uniqid('sku-', true);
        }

        return $this->createOrderItemsInStateWithSkus($stateName, $skus);
    }

    /**
     * @param array<string> $skus
     *
     * @return array<\Orm\Zed\Sales\Persistence\SpySalesOrderItem>
     */
    protected function createOrderItemsInStateWithSkus(string $stateName, array $skus): array
    {
        $salesOrderEntity = $this->tester->createOrderWithOrderItemsInStateAndProcessForStore('DE', $stateName, static::PROCESS_DUMMY_PAYMENT, count($skus));

        $orderItems = [];
        foreach (array_values($salesOrderEntity->getItems()->getData()) as $i => $salesOrderItemEntity) {
            $salesOrderItemEntity->setSku($skus[$i])->save();
            $orderItems[] = $salesOrderItemEntity;
        }

        return $orderItems;
    }

    /**
     * @param array<string> $keyParts
     *
     * @return array<\Orm\Zed\Sales\Persistence\SpySalesOrderItem>
     */
    protected function createOrderItemsInStateWithOneSkuAndKeyParts(string $stateName, array $keyParts, Closure $orderItemKeyPartSetter): array
    {
        $orderItems = $this->createOrderItemsInStateWithSkus($stateName, array_fill(0, count($keyParts), uniqid('sku-', true)));

        foreach ($orderItems as $i => $orderItem) {
            $orderItemKeyPartSetter($orderItem, $keyParts[$i])->save();
        }

        return $orderItems;
    }

    protected function createReservationSpyCollectingUpdatedSkus(ArrayObject $updatedSkus): ReservationInterface
    {
        return $this->createReservationSpyCollecting($updatedSkus, fn (ReservationRequestTransfer $reservationRequestTransfer): ?string => $reservationRequestTransfer->getSku());
    }

    protected function createReservationSpyCollectingTransactionNestingLevels(ArrayObject $transactionNestingLevels): ReservationInterface
    {
        return $this->createReservationSpyCollecting($transactionNestingLevels, fn (): int => $this->getTransactionNestingLevel());
    }

    protected function createReservationSpyCollecting(ArrayObject $collectedValues, Closure $valueReader): ReservationInterface
    {
        $reservationMock = $this->getReservationMock();
        $reservationMock->method('updateReservation')
            ->willReturnCallback(function (ReservationRequestTransfer $reservationRequestTransfer) use ($collectedValues, $valueReader): void {
                $collectedValues->append($valueReader($reservationRequestTransfer));
            });

        return $reservationMock;
    }

    protected function getTransactionNestingLevel(): int
    {
        /** @var \Propel\Runtime\Connection\ConnectionWrapper $connection */
        $connection = Propel::getConnection();

        return $connection->getNestedTransactionCount();
    }

    protected function createReservationSpyFailingUpdatesOfSku(string $failingSku, ArrayObject $updatedSkus): ReservationInterface
    {
        $reservationMock = $this->getReservationMock();
        $reservationMock->method('updateReservation')
            ->willReturnCallback(function (ReservationRequestTransfer $reservationRequestTransfer) use ($failingSku, $updatedSkus): void {
                $updatedSkus->append($reservationRequestTransfer->getSku());
                if ($reservationRequestTransfer->getSku() === $failingSku) {
                    throw new Exception(static::LOCK_WAIT_TIMEOUT_MESSAGE);
                }
            });

        return $reservationMock;
    }

    protected function createReservationSpyFailingFirstUpdate(ArrayObject $updatedSkus): ReservationInterface
    {
        $reservationMock = $this->getReservationMock();
        $reservationMock->method('updateReservation')
            ->willReturnCallback(function (ReservationRequestTransfer $reservationRequestTransfer) use ($updatedSkus): void {
                $updatedSkus->append($reservationRequestTransfer->getSku());
                if ($updatedSkus->count() === 1) {
                    throw new Exception(static::LOCK_WAIT_TIMEOUT_MESSAGE);
                }
            });

        return $reservationMock;
    }

    protected function createReservationSpyExpectingSingleUpdateThrowing(Exception $exception): ReservationInterface
    {
        $reservationMock = $this->getReservationMock();
        $reservationMock->expects($this->once())
            ->method('updateReservation')
            ->willThrowException($exception);

        return $reservationMock;
    }

    protected function createReservationSpyThrowing(Error $error): ReservationInterface
    {
        $reservationMock = $this->getReservationMock();
        $reservationMock->method('updateReservation')->willThrowException($error);

        return $reservationMock;
    }

    protected function createReservationSpyExpectingSingleUpdateForSku(string $sku): ReservationInterface
    {
        $reservationMock = $this->getReservationMock();
        $reservationMock->expects($this->once())
            ->method('updateReservation')
            ->with($this->callback(function (ReservationRequestTransfer $reservationRequestTransfer) use ($sku): bool {
                return $reservationRequestTransfer->getSku() === $sku;
            }));

        return $reservationMock;
    }

    protected function createDummyPaymentProcess(): ProcessInterface
    {
        $omsBusinessFactory = new OmsBusinessFactory();
        $omsBusinessFactory->setConfig($this->tester->getModuleConfig());

        return $omsBusinessFactory->createOrderStateMachineBuilder()->createProcess(static::PROCESS_DUMMY_PAYMENT);
    }

    /**
     * @param array<\Orm\Zed\Sales\Persistence\SpySalesOrderItem> $changedOrderItems
     */
    protected function createOrderStateMachineMovingItemsToState(
        array $changedOrderItems,
        string $targetStateName,
        ReservationInterface $reservation,
        bool $isCallerTransactionOpen = false
    ): OrderStateMachine {
        $changedOrderItemIds = array_map(fn (SpySalesOrderItem $changedOrderItem): int => $changedOrderItem->getIdSalesOrderItem(), $changedOrderItems);
        /** @var \Spryker\Zed\Oms\OmsConfig $omsConfig */
        $omsConfig = $this->tester->getModuleConfig();
        $omsBusinessFactory = new OmsBusinessFactory();
        $omsBusinessFactory->setConfig($omsConfig);

        $orderStateMachineMock = $this->getMockBuilder(OrderStateMachine::class)
            ->setConstructorArgs([
                new OmsQueryContainer(),
                $omsBusinessFactory->createOrderStateMachineBuilder(),
                $omsBusinessFactory->createUtilTransitionLog([]),
                $omsBusinessFactory->createOrderStateMachineTimeout(),
                $omsBusinessFactory->createUtilReadOnlyArrayObject([static::PROCESS_DUMMY_PAYMENT]),
                new ConditionCollection(),
                [],
                $reservation,
                $omsConfig,
                $omsBusinessFactory->createEventTriggeredNotifier(),
            ])
            ->onlyMethods(['checkCondition', 'filterItemsWithOnEnterEvent', 'triggerOnEnterEvents', 'isCallerTransactionOpen'])
            ->getMock();

        $orderStateMachineMock->method('isCallerTransactionOpen')->willReturn($isCallerTransactionOpen);
        $orderStateMachineMock->method('filterItemsWithOnEnterEvent')->willReturn([]);
        $orderStateMachineMock->method('checkCondition')->willReturnCallback(
            function (array $transitions, SpySalesOrderItem $orderItem, StateInterface $sourceState) use ($changedOrderItemIds, $targetStateName): StateInterface {
                if (!in_array($orderItem->getIdSalesOrderItem(), $changedOrderItemIds, true)) {
                    return $sourceState;
                }

                $targetState = new State();
                $targetState->setName($targetStateName);

                return $targetState;
            },
        );

        return $orderStateMachineMock;
    }

    /**
     * @param array<\Orm\Zed\Sales\Persistence\SpySalesOrderItem> $salesOrderItems
     * @param string $expectedOrderItemStateAfterTransition
     *
     * @return void
     */
    protected function assertOrderItemsTransitionedIntoNewState(array $salesOrderItems, string $expectedOrderItemStateAfterTransition): void
    {
        foreach ($salesOrderItems as $salesOrderItem) {
            $salesOrderItem->reload();
            $orderItemStateName = $salesOrderItem->getState()->getName();

            $this->assertSame(
                $expectedOrderItemStateAfterTransition,
                $orderItemStateName,
                sprintf(
                    'Expected order item "%s" to be in state "%s" but state is "%s"',
                    $salesOrderItem->getIdSalesOrderItem(),
                    $expectedOrderItemStateAfterTransition,
                    $orderItemStateName,
                ),
            );
        }
    }

    protected function createOrderStatemachineMockForCheckConditionsWillTransitionOrderItem(string $sourceStateName, string $targetStateName): OrderStateMachine
    {
        $this->tester->mockConfigMethod('getActiveProcesses', ['DummyPayment01']);
        $orderStateMachineMock = $this->getOrderStatemachineMockForConditionsWithCriteriaTest(['runCommand', 'createStateToTransitionMap', 'checkCondition']);

        $stateToTransitionMap = [$sourceStateName => [$targetStateName]];
        $orderStateMachineMock->method('createStateToTransitionMap')->willReturn($stateToTransitionMap);

        $state = new State();
        $state->setName($targetStateName);

        $orderStateMachineMock->method('checkCondition')->willReturn($state);

        return $orderStateMachineMock;
    }

    /**
     * @param array $methods
     *
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\OrderStateMachine\OrderStateMachine
     */
    protected function createOrderStateMachineMock(array $methods): OrderStateMachine
    {
        /** @var \Spryker\Zed\Oms\OmsConfig $omsConfigMock */
        $omsConfigMock = $this->tester->getModuleConfig();
        $omsBusinessFactory = new OmsBusinessFactory();
        $omsBusinessFactory->setConfig($omsConfigMock);

        return $this->getMockBuilder(OrderStateMachine::class)
            ->setConstructorArgs([
                new OmsQueryContainer(),
                $omsBusinessFactory->createOrderStateMachineBuilder(),
                $omsBusinessFactory->createUtilTransitionLog([]),
                $omsBusinessFactory->createOrderStateMachineTimeout(),
                $omsBusinessFactory->createUtilReadOnlyArrayObject($omsConfigMock->getActiveProcesses()),
                $omsBusinessFactory->getProvidedDependency(OmsDependencyProvider::CONDITION_PLUGINS),
                $omsBusinessFactory->getProvidedDependency(OmsDependencyProvider::COMMAND_PLUGINS),
                $omsBusinessFactory->createUtilReservation(),
                $omsConfigMock,
            ])
            ->onlyMethods($methods)
            ->getMock();
    }

    /**
     * @param \Spryker\Zed\Oms\Dependency\Plugin\Command\CommandInterface $commandMock
     * @param \Spryker\Zed\Oms\Business\Util\TransitionLogInterface $transitionLogMock
     * @param string $processName
     *
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\OrderStateMachine\OrderStateMachine
     */
    protected function createOrderStateMachineForTriggerEventTest(
        CommandInterface $commandMock,
        TransitionLogInterface $transitionLogMock,
        string $processName
    ): OrderStateMachine {
        $orderStateMachineMock = $this->getOrderStatemachineMockForConditionsWithCriteriaTest([
            'getCommand',
            'groupByOrderAndState',
            'logSourceState',
            'getProcesses',
            'initTransitionLog',
            'updateStateByEvent',
            'saveOrderItems',
        ]);

        $orderStateMachineMock->method('getCommand')->willReturn($commandMock);
        $orderStateMachineMock->method('initTransitionLog')->willReturn($transitionLogMock);

        $eventMock = $this->getMockBuilder(EventInterface::class)->getMock();
        $eventMock->method('hasCommand')->willReturn(true);
        $stateMock = $this->getMockBuilder(StateInterface::class)->getMock();
        $stateMock->method('getEvent')->willReturn($eventMock);
        $processMock = $this->getMockBuilder(ProcessInterface::class)->getMock();
        $processMock->method('getStateFromAllProcesses')->willReturn($stateMock);

        $orderStateMachineMock->method('getProcesses')->willReturn([$processName => $processMock]);
        $orderStateMachineMock->method('updateStateByEvent')->willReturn([]);

        return $orderStateMachineMock;
    }

    /**
     * @param int $orderItemId
     * @param string $processName
     *
     * @return \PHPUnit\Framework\MockObject\MockObject|\Orm\Zed\Sales\Persistence\SpySalesOrderItem
     */
    protected function createSalesOrderItemMock(int $orderItemId, string $processName): SpySalesOrderItem
    {
        $salesOrderItemMock = $this->getMockBuilder(SpySalesOrderItem::class)->getMock();
        $salesOrderItemMock->method('getIdSalesOrderItem')->willReturn($orderItemId);
        $salesOrderItemMock->method('getState')->willReturn($this->getMockBuilder(SpyOmsOrderItemState::class)->getMock());
        $salesOrderItemMock->method('getOrder')->willReturn($this->getMockBuilder(ChildSpySalesOrder::class)->getMock());

        $processMock = $this->getMockBuilder(SpyOmsOrderProcess::class)->getMock();
        $processMock->method('getName')->willReturn($processName);
        $salesOrderItemMock->method('getProcess')->willReturn($processMock);

        return $salesOrderItemMock;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Persistence\OmsQueryContainerInterface
     */
    private function getQueryContainerMock(): OmsQueryContainerInterface
    {
        return $this->getMockBuilder(OmsQueryContainerInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\OrderStateMachine\BuilderInterface
     */
    private function getBuilderMock(): BuilderInterface
    {
        return $this->getMockBuilder(BuilderInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\Util\TransitionLogInterface
     */
    private function getTransitionLogMock(): TransitionLogInterface
    {
        return $this->getMockBuilder(TransitionLogInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\OrderStateMachine\TimeoutInterface
     */
    private function getTimeoutMock(): TimeoutInterface
    {
        return $this->getMockBuilder(TimeoutInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Dependency\Plugin\Condition\ConditionInterface
     */
    private function getConditionMock(): ConditionInterface
    {
        return $this->getMockBuilder(ConditionInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Dependency\Plugin\Command\CommandInterface
     */
    private function getCommandMock(): CommandInterface
    {
        return $this->getMockBuilder(CommandInterface::class)->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Oms\Business\Util\ReservationInterface
     */
    private function getReservationMock(): ReservationInterface
    {
        return $this->getMockBuilder(ReservationInterface::class)
            ->getMock();
    }
}
