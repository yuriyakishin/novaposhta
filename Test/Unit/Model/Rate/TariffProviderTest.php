<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Rate;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Exception\NotConfiguredException;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Cache\Type as CacheType;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Data\Parcel;
use Yu\NovaPoshta\Model\Rate\CurrencyConverter;
use Yu\NovaPoshta\Model\Rate\TariffProvider;
use Yu\NovaPoshta\Test\Unit\FakeNovaPoshtaTrait;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

class TariffProviderTest extends TestCase
{
    use FakeNovaPoshtaTrait;

    private const SENDER_CITY = '00000000-0000-0000-0000-000000000001';
    private const RECIPIENT_CITY = '00000000-0000-0000-0000-000000000002';

    private FakeTransport $transport;
    private Config&MockObject $config;
    private CurrencyConverter&MockObject $currencyConverter;
    /** @var array<string, string> */
    private array $cached = [];

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->config = $this->createMock(Config::class);
        $this->config->method('getSenderCityRef')->willReturn(self::SENDER_CITY);
        $this->currencyConverter = $this->createMock(CurrencyConverter::class);
        $this->currencyConverter->method('toUah')->willReturnArgument(0);
        $this->currencyConverter->method('fromUah')->willReturnArgument(0);
    }

    /**
     * @dataProvider roundingProvider
     */
    public function testRequestIsRoundedToCacheSteps(
        float $weight,
        float $cost,
        string $sentWeight,
        string $sentCost
    ): void {
        $this->transport->addSuccess([['Cost' => 80]]);

        $this->provider()->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel($weight, $cost));

        $payload = $this->transport->getRequestPayload();
        $this->assertSame('InternetDocument', $payload['modelName']);
        $this->assertSame('getDocumentPrice', $payload['calledMethod']);
        $properties = $payload['methodProperties'];
        $this->assertSame($sentWeight, $properties['Weight']);
        $this->assertSame($sentCost, $properties['Cost']);
        $this->assertSame('Parcel', $properties['CargoType']);
        $this->assertSame('1', $properties['SeatsAmount']);
        $this->assertSame(self::SENDER_CITY, $properties['CitySender']);
        $this->assertSame(self::RECIPIENT_CITY, $properties['CityRecipient']);
        $this->assertSame(
            (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Kyiv')))->format('d.m.Y'),
            $properties['DateTime']
        );
    }

    public static function roundingProvider(): array
    {
        return [
            'light parcel' => [0.3, 20.0, '0.5', '100'],
            'weight step' => [1.2, 150.0, '1.5', '200'],
            'exact steps' => [2.0, 300.0, '2', '300'],
        ];
    }

    public function testTariffIsCachedForTheSameParcel(): void
    {
        $this->transport->addSuccess([['Cost' => 80]]);
        $provider = $this->provider();

        $this->assertSame(80.0, $provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 500)));
        $this->assertSame(80.0, $provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 500)));
        $this->assertSame(1, $this->transport->getRequestCount());
    }

    public function testFailureIsRememberedBriefly(): void
    {
        $this->transport->addFailure();
        $provider = $this->provider();

        $this->assertNull($provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 500)));
        $this->assertNull($provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 500)));
        $this->assertSame(1, $this->transport->getRequestCount());
        $this->assertContains('failed', $this->cached);
    }

    public function testNoSenderCityAsksNothing(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getSenderCityRef')->willReturn(null);

        $provider = new TariffProvider(
            $this->givenNovaPoshta($this->transport),
            $config,
            $this->currencyConverter,
            $this->givenCache(),
            $this->createMock(LoggerInterface::class)
        );

        $this->assertNull($provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 500)));
        $this->assertSame(0, $this->transport->getRequestCount());
    }

    public function testMissingKeyIsNotCachedAsFailure(): void
    {
        $novaPoshtaProvider = $this->createMock(NovaPoshtaProvider::class);
        $novaPoshtaProvider->method('forStore')
            ->willThrowException(new NotConfiguredException(__('Nova Poshta API key is not configured.')));
        $provider = new TariffProvider(
            $novaPoshtaProvider,
            $this->config,
            $this->currencyConverter,
            $this->givenCache(),
            $this->createMock(LoggerInterface::class)
        );

        $this->assertNull($provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 500)));
        $this->assertSame([], $this->cached);
    }

    public function testPricesAreConvertedFromAndToTheBaseCurrency(): void
    {
        $converter = $this->createMock(CurrencyConverter::class);
        $converter->method('toUah')->with(10.0)->willReturn(415.0);
        $converter->method('fromUah')->with(83.0)->willReturn(2.0);
        $this->transport->addSuccess([['Cost' => 83]]);
        $provider = new TariffProvider(
            $this->givenNovaPoshta($this->transport),
            $this->config,
            $converter,
            $this->givenCache(),
            $this->createMock(LoggerInterface::class)
        );

        $this->assertSame(2.0, $provider->getCost('WarehouseWarehouse', self::RECIPIENT_CITY, $this->parcel(1, 10)));
        $this->assertSame('500', $this->transport->getRequestPayload()['methodProperties']['Cost']);
    }

    private function provider(): TariffProvider
    {
        return new TariffProvider(
            $this->givenNovaPoshta($this->transport),
            $this->config,
            $this->currencyConverter,
            $this->givenCache(),
            $this->createMock(LoggerInterface::class)
        );
    }

    private function givenCache(): CacheType&MockObject
    {
        $cache = $this->createMock(CacheType::class);
        $cache->method('load')->willReturnCallback(fn (string $id): string|false => $this->cached[$id] ?? false);
        $cache->method('save')->willReturnCallback(function (string $data, string $id): bool {
            $this->cached[$id] = $data;

            return true;
        });

        return $cache;
    }

    private function parcel(float $weight, float $declaredCost): Parcel
    {
        return (new Parcel())->setWeight($weight)->setDeclaredCost($declaredCost);
    }
}
