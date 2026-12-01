<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Data\InternetDocumentRequest;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\InternetDocument\DocumentBuilder;
use Yu\NovaPoshta\Model\InternetDocument\RecipientBuilder;
use Yu\NovaPoshta\Model\Sender\SenderDirectory;
use Yu\NovaPoshtaApi\Enum\PayerType;
use Yu\NovaPoshtaApi\Model\InternetDocument;
use Yu\NovaPoshtaApi\NovaPoshta;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

class DocumentBuilderTest extends TestCase
{
    private const SENDER = '00000000-0000-0000-0000-0000000000a1';
    private const CONTACT = '00000000-0000-0000-0000-0000000000a2';
    private const SENDER_CITY = '00000000-0000-0000-0000-0000000000a3';
    private const SENDER_POINT = '00000000-0000-0000-0000-0000000000a4';
    private const SENDER_ADDRESS = '00000000-0000-0000-0000-0000000000a5';
    private const CITY = '00000000-0000-0000-0000-000000000002';
    private const POINT = '00000000-0000-0000-0000-000000000003';

    /** @var array<string, mixed> */
    private array $sender = [];
    private SenderDirectory&MockObject $senderDirectory;
    private RecipientBuilder&MockObject $recipientBuilder;
    private NovaPoshta $novaPoshta;
    private DocumentBuilder $builder;

    protected function setUp(): void
    {
        $this->sender = [
            'getSenderCounterpartyRef' => self::SENDER,
            'getSenderContactRef' => self::CONTACT,
            'getSenderCityRef' => self::SENDER_CITY,
            'getSenderType' => Config::SENDER_TYPE_WAREHOUSE,
            'getSenderWarehouseRef' => self::SENDER_POINT,
            'getSenderAddressRef' => self::SENDER_ADDRESS,
            'getSenderPhone' => '+38 (067) 000-00-01',
        ];
        $config = $this->createMock(Config::class);
        foreach (array_keys($this->sender) as $method) {
            $config->method($method)->willReturnCallback(fn () => $this->sender[$method]);
        }
        $this->senderDirectory = $this->createMock(SenderDirectory::class);
        $this->recipientBuilder = $this->createMock(RecipientBuilder::class);
        $this->recipientBuilder->method('build')->willReturn([
            'Recipient' => '00000000-0000-0000-0000-0000000000b1',
            'ContactRecipient' => '00000000-0000-0000-0000-0000000000b2',
            'RecipientsPhone' => '380501234567',
            'CityRecipient' => self::CITY,
            'RecipientAddress' => self::POINT,
        ]);
        $this->novaPoshta = NovaPoshta::create('test-key', new FakeTransport(), null, []);
        $this->builder = new DocumentBuilder($config, $this->senderDirectory, $this->recipientBuilder);
    }

    public function testOrderWithoutChoiceIsRejected(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Order 100000001 has no Nova Poshta delivery data.');

        $this->build($this->order([AddressFields::SERVICE_TYPE => null]), $this->request());
    }

    public function testMissingSenderIsRejected(): void
    {
        $this->sender['getSenderContactRef'] = null;
        $this->expectExceptionMessage('Fill in the sender');

        $this->build($this->order(), $this->request());
    }

    /**
     * @dataProvider serviceTypeProvider
     */
    public function testServiceTypeJoinsSenderAndRecipientSides(
        string $senderType,
        string $chosen,
        array $address,
        string $expected,
        string $senderPlace
    ): void {
        $this->sender['getSenderType'] = $senderType;

        $document = $this->build(
            $this->order([AddressFields::SERVICE_TYPE => $chosen] + $address),
            $this->request(['width' => 20, 'height' => 10, 'length' => 30])
        );

        $this->assertSame($expected, $document['ServiceType']->value);
        $this->assertSame($senderPlace, $document['SenderAddress']);
    }

    public static function serviceTypeProvider(): array
    {
        $point = [AddressFields::WAREHOUSE_REF => self::POINT];
        $door = [AddressFields::STREET_NAME => 'вул. Нова', AddressFields::HOUSE => '1'];
        $fromPoint = self::SENDER_POINT;
        $fromAddress = self::SENDER_ADDRESS;

        return [
            'branch from branch' => ['warehouse', 'WarehouseWarehouse', $point, 'WarehouseWarehouse', $fromPoint],
            'locker from branch' => ['warehouse', 'WarehousePostomat', $point, 'WarehousePostomat', $fromPoint],
            'door from branch' => ['warehouse', 'WarehouseDoors', $door, 'WarehouseDoors', $fromPoint],
            'branch from address' => ['doors', 'WarehouseWarehouse', $point, 'DoorsWarehouse', $fromAddress],
            'locker from address' => ['doors', 'WarehousePostomat', $point, 'DoorsPostomat', $fromAddress],
            'door from address' => ['doors', 'WarehouseDoors', $door, 'DoorsDoors', $fromAddress],
        ];
    }

    public function testDocumentCarriesSenderRecipientAndParcel(): void
    {
        $document = $this->build($this->order(), $this->request());

        $this->assertSame(self::SENDER, $document['Sender']);
        $this->assertSame(self::CONTACT, $document['ContactSender']);
        $this->assertSame('380670000001', $document['SendersPhone']);
        $this->assertSame(self::SENDER_CITY, $document['CitySender']);
        $this->assertSame(self::CITY, $document['CityRecipient']);
        $this->assertSame(self::POINT, $document['RecipientAddress']);
        $this->assertSame('Sender', $document['PayerType']);
        $this->assertSame(1.5, $document['Weight']);
        $this->assertSame(500.0, $document['Cost']);
        $this->assertSame('2030-01-02', $document['DateTime']->format('Y-m-d'));
        $this->assertSame('Europe/Kyiv', $document['DateTime']->getTimezone()->getName());
        $this->assertArrayNotHasKey('OptionsSeat', $document);
        $this->assertArrayNotHasKey('BackwardDeliveryData', $document);
        $this->assertArrayNotHasKey('AfterpaymentOnGoodsCost', $document);
    }

    public function testSenderPhoneComesFromTheContactWhenNotSet(): void
    {
        $this->sender['getSenderPhone'] = null;
        $this->senderDirectory->method('getContacts')->with(self::SENDER)->willReturn([
            ['ref' => 'other', 'phone' => '380000000000'],
            ['ref' => self::CONTACT, 'phone' => '380670000002'],
        ]);

        $this->assertSame('380670000002', $this->build($this->order(), $this->request())['SendersPhone']);
    }

    public function testParcelLockerNeedsTheBoxSize(): void
    {
        $this->recipientBuilder->expects($this->never())->method('build');
        $this->expectExceptionMessage('Enter the box size: parcel lockers need it.');

        $this->build($this->order([AddressFields::SERVICE_TYPE => 'WarehousePostomat']), $this->request());
    }

    public function testBoxSizeGoesToTheSeat(): void
    {
        $document = $this->build(
            $this->order([AddressFields::SERVICE_TYPE => 'WarehousePostomat']),
            $this->request(['width' => 20, 'height' => 10, 'length' => 30])
        );

        $seat = $document['OptionsSeat'][0];
        $this->assertSame(1.5, $seat['weight']);
        $this->assertSame(20, $seat['volumetricWidth']);
        $this->assertSame(10, $seat['volumetricHeight']);
        $this->assertSame(30, $seat['volumetricLength']);
    }

    public function testCashOnDeliveryWithPaymentControl(): void
    {
        $this->senderDirectory->method('canUsePaymentControl')->with(self::SENDER)->willReturn(true);

        $document = $this->build($this->order(), $this->request(['cod_amount' => 1234.5]));

        $this->assertSame(1234.5, $document['AfterpaymentOnGoodsCost']);
        $this->assertArrayNotHasKey('BackwardDeliveryData', $document);
    }

    public function testCashOnDeliveryAsMoneyTransfer(): void
    {
        $this->senderDirectory->method('canUsePaymentControl')->willReturn(false);

        $document = $this->build($this->order(), $this->request(['cod_amount' => 1234.5]));

        $backward = $document['BackwardDeliveryData'][0];
        $this->assertSame(PayerType::Recipient, $backward['PayerType']);
        $this->assertSame('Money', $backward['CargoType']);
        $this->assertSame('1234.5', $backward['RedeliveryString']);
        $this->assertArrayNotHasKey('AfterpaymentOnGoodsCost', $document);
    }

    private function order(array $address = []): Order&MockObject
    {
        $shippingAddress = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $shippingAddress->setData(array_merge([
            'firstname' => 'Тарас',
            'lastname' => 'Шевченко',
            'telephone' => '0501234567',
            AddressFields::SERVICE_TYPE => 'WarehouseWarehouse',
            AddressFields::CITY_REF => self::CITY,
            AddressFields::WAREHOUSE_REF => self::POINT,
        ], $address));
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getShippingAddress'])
            ->getMock();
        $order->method('getShippingAddress')->willReturn($shippingAddress);
        $order->setData(['increment_id' => '100000001', 'store_id' => 1]);

        return $order;
    }

    private function build(Order $order, InternetDocumentRequest $request): InternetDocument
    {
        return $this->builder->build($order, $request, $this->novaPoshta);
    }

    private function request(array $data = []): InternetDocumentRequest
    {
        return new InternetDocumentRequest($data + [
            'weight' => 1.5,
            'seats_amount' => 1,
            'declared_cost' => 500.0,
            'description' => 'Order 100000001',
            'cargo_type' => 'Parcel',
            'payer_type' => 'Sender',
            'payment_method' => 'Cash',
            'send_date' => '2030-01-02',
        ]);
    }
}
