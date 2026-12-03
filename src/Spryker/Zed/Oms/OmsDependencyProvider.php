<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Oms;

use Orm\Zed\Sales\Persistence\SpySalesOrderItemQuery;
use Spryker\Zed\Graph\Communication\Plugin\GraphPlugin;
use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;
use Spryker\Zed\Oms\Communication\Plugin\Oms\Command\CommandCollection;
use Spryker\Zed\Oms\Communication\Plugin\Oms\Condition\ConditionCollection;
use Spryker\Zed\Oms\Dependency\Facade\OmsToMailBridge;
use Spryker\Zed\Oms\Dependency\Facade\OmsToMessageBrokerBridge;
use Spryker\Zed\Oms\Dependency\Facade\OmsToSalesBridge;
use Spryker\Zed\Oms\Dependency\Facade\OmsToStoreFacadeBridge;
use Spryker\Zed\Oms\Dependency\QueryContainer\OmsToSalesBridge as PersistenceOmsToSalesBridge;
use Spryker\Zed\Oms\Dependency\Service\OmsToUtilNetworkBridge;
use Spryker\Zed\Oms\Dependency\Service\OmsToUtilSanitizeBridge;
use Spryker\Zed\Oms\Dependency\Service\OmsToUtilTextBridge;
use Spryker\Zed\OmsExtension\Dependency\Plugin\OmsLockPluginInterface;

/**
 * @method \Spryker\Zed\Oms\OmsConfig getConfig()
 */
class OmsDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string CONDITION_PLUGINS = 'CONDITION_PLUGINS';

    public const string COMMAND_PLUGINS = 'COMMAND_PLUGINS';

    public const string QUERY_CONTAINER_SALES = 'QUERY_CONTAINER_SALES';

    public const string PLUGIN_GRAPH = 'PLUGIN_GRAPH';

    public const string PLUGINS_RESERVATION = 'PLUGIN_RESERVATION';

    public const string PLUGINS_RESERVATION_AGGREGATION = 'PLUGINS_RESERVATION_AGGREGATION';

    public const string PLUGINS_OMS_RESERVATION_AGGREGATION = 'PLUGINS_OMS_RESERVATION_AGGREGATION';

    public const string PLUGINS_RESERVATION_EXPORT = 'PLUGINS_RESERVATION_EXPORT';

    public const string PLUGINS_OMS_ORDER_MAIL_EXPANDER = 'PLUGINS_OMS_ORDER_MAIL_EXPANDER';

    public const string PLUGINS_OMS_MANUAL_EVENT_GROUPER = 'PLUGINS_OMS_MANUAL_EVENT_GROUPER';

    public const string PLUGINS_OMS_RESERVATION_READER_STRATEGY = 'PLUGINS_OMS_RESERVATION_READER_STRATEGY';

    public const string PLUGINS_OMS_RESERVATION_WRITER_STRATEGY = 'PLUGINS_OMS_RESERVATION_WRITER_STRATEGY';

    public const string PLUGINS_RESERVATION_REQUEST_EXPANDER = 'PLUGINS_RESERVATION_REQUEST_EXPANDER';

    public const string PLUGINS_OMS_RESERVATION_AGGREGATION_QUERY_CRITERIA_EXPANDER = 'PLUGINS_OMS_RESERVATION_AGGREGATION_QUERY_CRITERIA_EXPANDER';

    public const string PLUGINS_RESERVATION_HANDLER_TERMINATION_AWARE_STRATEGY = 'PLUGINS_RESERVATION_HANDLER_TERMINATION_AWARE_STRATEGY';

    public const string PLUGINS_STORE_AWARE_RESERVATION_POST_SAVE_TERMINATION_AWARE_STRATEGY = 'PLUGINS_STORE_AWARE_RESERVATION_POST_SAVE_TERMINATION_AWARE_STRATEGY';

    public const string PLUGINS_TIMEOUT_PROCESSOR = 'PLUGINS_TIMEOUT_PROCESSOR';

    public const string PLUGINS_OMS_EVENT_TRIGGERED_LISTENER = 'PLUGINS_OMS_EVENT_TRIGGERED_LISTENER';

    public const string PLUGIN_LOCK = 'PLUGIN_LOCK';

    public const string FACADE_MAIL = 'FACADE_MAIL';

    public const string FACADE_SALES = 'FACADE_SALES';

    public const string FACADE_STORE = 'FACADE_STORE';

    public const string FACADE_UTIL_TEXT = 'FACADE_UTIL_TEXT';

    public const string FACADE_LOCK = 'FACADE_LOCK';

    public const string SERVICE_UTIL_SANITIZE = 'SERVICE_UTIL_SANITIZE';

    public const string SERVICE_UTIL_NETWORK = 'SERVICE_UTIL_NETWORK';

    /**
     * @deprecated Use {@link \Spryker\Zed\Oms\OmsDependencyProvider::QUERY_CONTAINER_SALES} instead.
     */
    public const string PROPEL_QUERY_SALES_ORDER_ITEM = 'PROPEL_QUERY_SALES_ORDER_ITEM';

    public const string FACADE_MESSAGE_BROKER = 'FACADE_MESSAGE_BROKER';

    /**
     * @uses \Spryker\Zed\Form\Communication\Plugin\Application\FormApplicationPlugin::SERVICE_FORM_CSRF_PROVIDER
     */
    public const string SERVICE_FORM_CSRF_PROVIDER = 'form.csrf_provider';

    public function provideBusinessLayerDependencies(Container $container)
    {
        $container = $this->addConditionPlugins($container);
        $container = $this->addCommandPlugins($container);
        $container = $this->addMailFacade($container);
        $container = $this->addUtilTextFacade($container);
        $container = $this->addUtilSanitizeService($container);
        $container = $this->addUtilNetworkService($container);
        $container = $this->addSalesFacade($container);
        $container = $this->addGraphPlugin($container);
        $container = $this->addReservationHandlerPlugins($container);
        $container = $this->addReservationAggregationStrategyPlugins($container);
        $container = $this->addOmsReservationReaderStrategyPlugins($container);
        $container = $this->addOmsReservationAggregationPlugins($container);
        $container = $this->addStoreFacade($container);
        $container = $this->addReservationExportPlugins($container);
        $container = $this->addOmsOrderMailExpanderPlugins($container);
        $container = $this->addOmsManualEventGrouperPlugins($container);
        $container = $this->addOmsReservationWriterStrategyPlugins($container);
        $container = $this->addReservationRequestExpanderPlugins($container);
        $container = $this->addOmsReservationAggregationQueryCriteriaExpanderPlugins($container);
        $container = $this->addReservationPostSaveTerminationAwareStrategyPlugins($container);
        $container = $this->addStoreAwareReservationPostSaveTerminationAwareStrategyPlugins($container);
        $container = $this->addTimeoutProcessorPlugins($container);
        $container = $this->addOmsEventTriggeredListenerPlugins($container);
        $container = $this->addMessageBrokerFacade($container);
        $container = $this->addLockPlugin($container);

        return $container;
    }

    public function provideCommunicationLayerDependencies(Container $container): Container
    {
        $container = parent::provideCommunicationLayerDependencies($container);
        $container = $this->addCsrfProviderService($container);

        return $container;
    }

    /**
     * @api
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Oms\Communication\Plugin\Oms\Condition\ConditionCollection
     */
    protected function getConditionPlugins(Container $container)
    {
        return new ConditionCollection();
    }

    /**
     * @api
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Oms\Communication\Plugin\Oms\Command\CommandCollection
     */
    protected function getCommandPlugins(Container $container)
    {
        return new CommandCollection();
    }

    /**
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    public function providePersistenceLayerDependencies(Container $container)
    {
        $container = parent::providePersistenceLayerDependencies($container);

        $container = $this->addSalesQueryContainer($container);
        $container = $this->addSalesOrderItemPropelQuery($container);
        $container = $this->addOmsReservationAggregationQueryCriteriaExpanderPlugins($container);

        return $container;
    }

    protected function addSalesQueryContainer(Container $container): Container
    {
        $container->set(static::QUERY_CONTAINER_SALES, function (Container $container) {
            return new PersistenceOmsToSalesBridge(
                $container->getLocator()->sales()->queryContainer(),
            );
        });

        return $container;
    }

    /**
     * @api
     *
     * @return \Spryker\Zed\Graph\Communication\Plugin\GraphPlugin
     */
    protected function getGraphPlugin()
    {
        return new GraphPlugin();
    }

    /**
     * @api
     *
     * @deprecated Use {@link \Spryker\Zed\Oms\OmsDependencyProvider::getReservationPostSaveTerminationAwareStrategyPlugins()} instead.
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return array<\Spryker\Zed\Oms\Dependency\Plugin\ReservationHandlerPluginInterface>
     */
    protected function getReservationHandlerPlugins(Container $container)
    {
        return [];
    }

    /**
     * @api
     *
     * @deprecated Use {@link getOmsReservationAggregationPlugins()} instead.
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\ReservationAggregationStrategyPluginInterface>
     */
    protected function getReservationAggregationStrategyPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @deprecated Use {@link getOmsReservationAggregationQueryCriteriaExpanderPlugins()} instead.
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsReservationAggregationPluginInterface>
     */
    protected function getOmsReservationAggregationPlugins(): array
    {
        return [];
    }

    protected function addReservationExportPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_RESERVATION_EXPORT, function () {
            return $this->getReservationExportPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\Oms\Dependency\Plugin\ReservationExportPluginInterface>
     */
    protected function getReservationExportPlugins()
    {
        return [];
    }

    protected function addStoreFacade(Container $container): Container
    {
        $container->set(static::FACADE_STORE, function (Container $container) {
            return new OmsToStoreFacadeBridge($container->getLocator()->store()->facade());
        });

        return $container;
    }

    protected function addConditionPlugins(Container $container): Container
    {
        $container->set(static::CONDITION_PLUGINS, function (Container $container) {
            return $this->getConditionPlugins($container);
        });

        return $container;
    }

    protected function addCommandPlugins(Container $container): Container
    {
        $container->set(static::COMMAND_PLUGINS, function (Container $container) {
            return $this->getCommandPlugins($container);
        });

        return $container;
    }

    protected function addMailFacade(Container $container): Container
    {
        $container->set(static::FACADE_MAIL, function (Container $container) {
            return new OmsToMailBridge($container->getLocator()->mail()->facade());
        });

        return $container;
    }

    protected function addUtilTextFacade(Container $container): Container
    {
        $container->set(static::FACADE_UTIL_TEXT, function (Container $container) {
            return new OmsToUtilTextBridge($container->getLocator()->utilText()->service());
        });

        return $container;
    }

    protected function addUtilSanitizeService(Container $container): Container
    {
        $container->set(static::SERVICE_UTIL_SANITIZE, function (Container $container) {
            return new OmsToUtilSanitizeBridge($container->getLocator()->utilSanitize()->service());
        });

        return $container;
    }

    protected function addUtilNetworkService(Container $container): Container
    {
        $container->set(static::SERVICE_UTIL_NETWORK, function (Container $container) {
            return new OmsToUtilNetworkBridge($container->getLocator()->utilNetwork()->service());
        });

        return $container;
    }

    protected function addSalesFacade(Container $container): Container
    {
        $container->set(static::FACADE_SALES, function (Container $container) {
            return new OmsToSalesBridge($container->getLocator()->sales()->facade());
        });

        return $container;
    }

    /**
     * @deprecated Use {@link \Spryker\Zed\Oms\OmsDependencyProvider::addSalesQueryContainer()} instead.
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addSalesOrderItemPropelQuery(Container $container): Container
    {
        $container->set(static::PROPEL_QUERY_SALES_ORDER_ITEM, $container->factory(function () {
            return SpySalesOrderItemQuery::create();
        }));

        return $container;
    }

    protected function addGraphPlugin(Container $container): Container
    {
        $container->set(static::PLUGIN_GRAPH, function () {
            return $this->getGraphPlugin();
        });

        return $container;
    }

    protected function addReservationHandlerPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_RESERVATION, function (Container $container) {
            return $this->getReservationHandlerPlugins($container);
        });

        return $container;
    }

    /**
     * @deprecated Use {@link getOmsReservationAggregationPlugins()} instead.
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return \Spryker\Zed\Kernel\Container
     */
    protected function addReservationAggregationStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_RESERVATION_AGGREGATION, function () {
            return $this->getReservationAggregationStrategyPlugins();
        });

        return $container;
    }

    protected function addOmsReservationAggregationPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_RESERVATION_AGGREGATION, function () {
            return $this->getOmsReservationAggregationPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsOrderMailExpanderPluginInterface>
     */
    protected function getOmsOrderMailExpanderPlugins(Container $container)
    {
        return [];
    }

    protected function addOmsOrderMailExpanderPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_ORDER_MAIL_EXPANDER, function (Container $container) {
            return $this->getOmsOrderMailExpanderPlugins($container);
        });

        return $container;
    }

    /**
     * @api
     *
     * @param \Spryker\Zed\Kernel\Container $container
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsManualEventGrouperPluginInterface>
     */
    protected function getOmsManualEventGrouperPlugins(Container $container)
    {
        return [];
    }

    protected function addOmsManualEventGrouperPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_MANUAL_EVENT_GROUPER, function (Container $container) {
            return $this->getOmsManualEventGrouperPlugins($container);
        });

        return $container;
    }

    protected function addOmsReservationReaderStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_RESERVATION_READER_STRATEGY, function (Container $container) {
            return $this->getOmsReservationReaderStrategyPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsReservationReaderStrategyPluginInterface>
     */
    protected function getOmsReservationReaderStrategyPlugins(): array
    {
        return [];
    }

    protected function addOmsReservationWriterStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_RESERVATION_WRITER_STRATEGY, function () {
            return $this->getOmsReservationWriterStrategyPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsReservationWriterStrategyPluginInterface>
     */
    protected function getOmsReservationWriterStrategyPlugins(): array
    {
        return [];
    }

    protected function addReservationRequestExpanderPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_RESERVATION_REQUEST_EXPANDER, function () {
            return $this->getReservationRequestExpanderPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\ReservationRequestExpanderPluginInterface>
     */
    protected function getReservationRequestExpanderPlugins(): array
    {
        return [];
    }

    protected function addOmsReservationAggregationQueryCriteriaExpanderPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_RESERVATION_AGGREGATION_QUERY_CRITERIA_EXPANDER, function () {
            return $this->getOmsReservationAggregationQueryCriteriaExpanderPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsReservationAggregationQueryCriteriaExpanderPluginInterface>
     */
    protected function getOmsReservationAggregationQueryCriteriaExpanderPlugins(): array
    {
        return [];
    }

    protected function addReservationPostSaveTerminationAwareStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_RESERVATION_HANDLER_TERMINATION_AWARE_STRATEGY, function () {
            return $this->getReservationPostSaveTerminationAwareStrategyPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\ReservationPostSaveTerminationAwareStrategyPluginInterface>
     */
    protected function getReservationPostSaveTerminationAwareStrategyPlugins(): array
    {
        return [];
    }

    protected function addStoreAwareReservationPostSaveTerminationAwareStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_STORE_AWARE_RESERVATION_POST_SAVE_TERMINATION_AWARE_STRATEGY, function () {
            return $this->getStoreAwareReservationPostSaveTerminationAwareStrategyPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\ReservationPostSaveTerminationAwareStrategyPluginInterface>
     */
    protected function getStoreAwareReservationPostSaveTerminationAwareStrategyPlugins(): array
    {
        return [];
    }

    protected function addTimeoutProcessorPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_TIMEOUT_PROCESSOR, function () {
            return $this->getTimeoutProcessorPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\TimeoutProcessorPluginInterface>
     */
    protected function getTimeoutProcessorPlugins(): array
    {
        return [];
    }

    protected function addOmsEventTriggeredListenerPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_OMS_EVENT_TRIGGERED_LISTENER, function () {
            return $this->getOmsEventTriggeredListenerPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return array<\Spryker\Zed\OmsExtension\Dependency\Plugin\OmsEventTriggeredListenerPluginInterface>
     */
    protected function getOmsEventTriggeredListenerPlugins(): array
    {
        return [];
    }

    protected function addMessageBrokerFacade(Container $container): Container
    {
        $container->set(static::FACADE_MESSAGE_BROKER, function (Container $container) {
            return new OmsToMessageBrokerBridge($container->getLocator()->messageBroker()->facade());
        });

        return $container;
    }

    protected function addCsrfProviderService(Container $container): Container
    {
        $container->set(static::SERVICE_FORM_CSRF_PROVIDER, function (Container $container) {
            return $container->getApplicationService(static::SERVICE_FORM_CSRF_PROVIDER);
        });

        return $container;
    }

    protected function addLockPlugin(Container $container): Container
    {
        $container->set(static::PLUGIN_LOCK, function (Container $container) {
            return $this->getLockPlugin();
        });

        return $container;
    }

    /**
     * @api
     */
    protected function getLockPlugin(): ?OmsLockPluginInterface
    {
        return null;
    }
}
