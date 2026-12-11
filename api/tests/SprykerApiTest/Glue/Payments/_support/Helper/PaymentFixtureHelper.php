<?php

/**
 * This file is part of the Spryker Suite.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace SprykerApiTest\Glue\Payments\Helper;

use Codeception\Module;
use Codeception\Stub;
use Generated\Shared\Transfer\AcpHttpRequestTransfer;
use Generated\Shared\Transfer\AcpHttpResponseTransfer;
use Generated\Shared\Transfer\EndpointTransfer;
use Generated\Shared\Transfer\PaymentMethodAppConfigurationTransfer;
use Generated\Shared\Transfer\PaymentMethodTransfer;
use Generated\Shared\Transfer\PaymentProviderTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Spryker\Client\KernelApp\Dependency\External\KernelAppToHttpClientAdapterInterface;
use Spryker\Client\KernelApp\KernelAppDependencyProvider as KernelAppClientDependencyProvider;
use Spryker\Client\KernelApp\KernelAppFactory as KernelAppClientFactory;
use Spryker\Zed\KernelApp\Business\KernelAppBusinessFactory;
use Spryker\Zed\KernelApp\KernelAppDependencyProvider as KernelAppZedDependencyProvider;
use Spryker\Zed\Payment\PaymentConfig;
use Spryker\Zed\PaymentApp\PaymentAppConfig;
use SprykerTest\Shared\Payment\Helper\PaymentDataHelperTrait;
use SprykerTest\Shared\Testify\Helper\DependencyHelperTrait;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shared Arrange of every payments scenario: the payment method the request names, and the
 * payment service provider it talks to.
 *
 * The request bodies stay on the test case, because they are encoded through the request helpers
 * that live there.
 */
class PaymentFixtureHelper extends Module
{
    use DependencyHelperTrait;
    use PaymentDataHelperTrait;

    public const string PAYMENT_PROVIDER_NAME = 'DummyPayment';

    public const string PAYMENT_METHOD_NAME = 'Invoice';

    public const string PAYMENT_SERVICE_PROVIDER_BASE_URL = 'https://psp.example.com';

    protected const string PAYMENT_METHOD_KEY = 'DummyPayment-invoice';

    protected const string PAYMENT_SERVICE_PROVIDER_AUTHORIZATION_PATH = '/authorize';

    protected const string PAYMENT_SERVICE_PROVIDER_CANCELLATION_PATH = '/cancel';

    protected const string PAYMENT_SERVICE_PROVIDER_CUSTOMER_PATH = '/customer';

    protected ?AcpHttpRequestTransfer $lastPaymentServiceProviderRequest = null;

    /**
     * The payment method a request resolves by `<provider>-<lower-cased method>`, carrying the app
     * configuration whose endpoints the pre-order payment, cancellation and customer legs call.
     */
    public function arrangePaymentMethod(): void
    {
        $this->getPaymentDataHelper()->havePaymentMethodWithPaymentProviderPersisted([
            PaymentMethodTransfer::NAME => static::PAYMENT_METHOD_NAME,
            PaymentMethodTransfer::PAYMENT_METHOD_KEY => static::PAYMENT_METHOD_KEY,
            PaymentMethodTransfer::IS_ACTIVE => true,
            PaymentMethodTransfer::PAYMENT_METHOD_APP_CONFIGURATION => [
                PaymentMethodAppConfigurationTransfer::BASE_URL => static::PAYMENT_SERVICE_PROVIDER_BASE_URL,
                PaymentMethodAppConfigurationTransfer::ENDPOINTS => [
                    [
                        EndpointTransfer::NAME => PaymentConfig::PAYMENT_SERVICE_PROVIDER_ENDPOINT_NAME_AUTHORIZATION,
                        EndpointTransfer::PATH => static::PAYMENT_SERVICE_PROVIDER_AUTHORIZATION_PATH,
                    ],
                    [
                        EndpointTransfer::NAME => PaymentConfig::PAYMENT_SERVICE_PROVIDER_ENDPOINT_NAME_PRE_ORDER_CANCELLATION,
                        EndpointTransfer::PATH => static::PAYMENT_SERVICE_PROVIDER_CANCELLATION_PATH,
                    ],
                    [
                        EndpointTransfer::NAME => PaymentAppConfig::PAYMENT_SERVICE_PROVIDER_ENDPOINT_NAME_CUSTOMER,
                        EndpointTransfer::PATH => static::PAYMENT_SERVICE_PROVIDER_CUSTOMER_PATH,
                    ],
                ],
            ],
            PaymentMethodTransfer::PAYMENT_PROVIDER => [
                PaymentProviderTransfer::NAME => static::PAYMENT_PROVIDER_NAME,
                PaymentProviderTransfer::PAYMENT_PROVIDER_KEY => static::PAYMENT_PROVIDER_NAME,
            ],
        ]);
    }

    /**
     * The payment service provider is a third-party HTTP app, so its transport is the one seam a
     * success scenario needs. Everything below it runs for real: the Glue kernel, validation, the
     * in-process Zed request, the Payment repository lookup and the endpoint resolution.
     *
     * Two dependencies, because the ACP request path makes two outbound calls — the request expander
     * fetches an OAuth token from an endpoint this lane does not configure, and the HTTP adapter
     * sends the payment request itself.
     *
     * @param array<string, mixed> $responseBody
     */
    public function stubPaymentServiceProviderResponse(array $responseBody): void
    {
        $this->getDependencyHelper()->setDependency(
            KernelAppZedDependencyProvider::REQUEST_EXPANDER_PLUGINS,
            [],
            KernelAppBusinessFactory::class,
        );

        $this->lastPaymentServiceProviderRequest = null;

        /** @var \Spryker\Client\KernelApp\Dependency\External\KernelAppToHttpClientAdapterInterface $httpClientAdapter */
        $httpClientAdapter = Stub::makeEmpty(KernelAppToHttpClientAdapterInterface::class, [
            'send' => function (AcpHttpRequestTransfer $acpHttpRequestTransfer) use ($responseBody): AcpHttpResponseTransfer {
                $this->lastPaymentServiceProviderRequest = $acpHttpRequestTransfer;

                return (new AcpHttpResponseTransfer())
                    ->setHttpStatusCode(Response::HTTP_OK)
                    ->setContent((string)json_encode($responseBody));
            },
        ]);

        $this->getDependencyHelper()->setDependency(
            KernelAppClientDependencyProvider::CLIENT_HTTP,
            $httpClientAdapter,
            KernelAppClientFactory::class,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLastPaymentServiceProviderRequestBody(): ?array
    {
        if ($this->lastPaymentServiceProviderRequest === null) {
            return null;
        }

        return json_decode((string)$this->lastPaymentServiceProviderRequest->getBody(), true);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPaymentSelection(): array
    {
        return [
            PaymentTransfer::PAYMENT_PROVIDER_NAME => static::PAYMENT_PROVIDER_NAME,
            PaymentTransfer::PAYMENT_METHOD_NAME => static::PAYMENT_METHOD_NAME,
        ];
    }
}
