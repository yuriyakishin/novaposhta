<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Address;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\InternetDocument\PhoneNormalizer;
use Yu\NovaPoshta\Model\InternetDocument\RecipientBuilder;
use Yu\NovaPoshtaApi\NovaPoshta;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

class RecipientBuilderTest extends TestCase
{
    private const CITY = '00000000-0000-0000-0000-000000000002';
    private const POINT = '00000000-0000-0000-0000-000000000003';
    private const STREET = '00000000-0000-0000-0000-000000000004';
    private const RECIPIENT = '00000000-0000-0000-0000-0000000000c1';
    private const CONTACT = '00000000-0000-0000-0000-0000000000c2';
    private const DOOR_ADDRESS = '00000000-0000-0000-0000-0000000000c3';

    private FakeTransport $transport;
    private NovaPoshta $novaPoshta;
    private RecipientBuilder $builder;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->novaPoshta = NovaPoshta::create('test-key', $this->transport, null, []);
        $this->builder = new RecipientBuilder(new PhoneNormalizer());
    }

    public function testPointRecipientIsSavedFirst(): void
    {
        $this->givenRecipientSaved();

        $fields = $this->builder->build(
            $this->address([AddressFields::WAREHOUSE_REF => self::POINT, 'middlename' => 'Григорович']),
            DeliveryMethod::Postomat,
            $this->novaPoshta
        );

        $this->assertSame([
            'Recipient' => self::RECIPIENT,
            'ContactRecipient' => self::CONTACT,
            'RecipientsPhone' => '380501234567',
            'CityRecipient' => self::CITY,
            'RecipientAddress' => self::POINT,
        ], $fields);
        $payload = $this->transport->getRequestPayload(0);
        $this->assertSame('save', $payload['calledMethod']);
        $this->assertSame('Тарас', $payload['methodProperties']['FirstName']);
        $this->assertSame('Шевченко', $payload['methodProperties']['LastName']);
        $this->assertSame('Григорович', $payload['methodProperties']['MiddleName']);
        $this->assertSame('380501234567', $payload['methodProperties']['Phone']);
        $this->assertSame(1, $this->transport->getRequestCount());
    }

    public function testCourierAddressUsesTheChosenStreet(): void
    {
        $this->givenRecipientSaved();
        $this->transport->addSuccess([['Ref' => self::DOOR_ADDRESS, 'Description' => 'вул. Хрещатик 22 кв. 5']]);

        $fields = $this->builder->build($this->address([
            AddressFields::STREET_REF => self::STREET,
            AddressFields::STREET_NAME => 'вул. Хрещатик',
            AddressFields::HOUSE => '22',
            AddressFields::FLAT => '5',
        ]), DeliveryMethod::Door, $this->novaPoshta);

        $this->assertSame(self::DOOR_ADDRESS, $fields['RecipientAddress']);
        $this->assertSame([
            'CounterpartyRef' => self::RECIPIENT,
            'StreetRef' => self::STREET,
            'BuildingNumber' => '22',
            'Flat' => '5',
        ], $this->transport->getRequestPayload(1)['methodProperties']);
    }

    public function testTypedStreetIsFoundByItsName(): void
    {
        $this->givenRecipientSaved();
        $this->transport->addSuccess([
            ['Ref' => 'other', 'Description' => 'Нова Гвардія', 'StreetsType' => 'вул.'],
            ['Ref' => self::STREET, 'Description' => 'Нова', 'StreetsType' => 'вул.'],
        ]);
        $this->transport->addSuccess([['Ref' => self::DOOR_ADDRESS]]);

        $this->builder->build($this->address([
            AddressFields::STREET_NAME => 'Вул.  Нова',
            AddressFields::HOUSE => '1',
        ]), DeliveryMethod::Door, $this->novaPoshta);

        $this->assertSame('Нова', $this->transport->getRequestPayload(1)['methodProperties']['FindByString']);
        $this->assertSame(self::STREET, $this->transport->getRequestPayload(2)['methodProperties']['StreetRef']);
        $this->assertSame('', $this->transport->getRequestPayload(2)['methodProperties']['Flat']);
    }

    public function testUnknownStreetIsRejected(): void
    {
        $this->givenRecipientSaved();
        $this->transport->addSuccess([['Ref' => 'other', 'Description' => 'Нова Гвардія', 'StreetsType' => 'вул.']]);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Street "вул. Нова" is not in the Nova Poshta street list of the city.');

        $this->builder->build($this->address([
            AddressFields::STREET_NAME => 'вул. Нова',
            AddressFields::HOUSE => '1',
        ]), DeliveryMethod::Door, $this->novaPoshta);
    }

    public function testRefusalIsShownToTheManager(): void
    {
        $this->transport->addJsonResponse(['success' => false, 'data' => [], 'errors' => ['FirstName is invalid']]);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Nova Poshta refused the recipient: FirstName is invalid');

        $this->builder->build(
            $this->address([AddressFields::WAREHOUSE_REF => self::POINT]),
            DeliveryMethod::Warehouse,
            $this->novaPoshta
        );
    }

    public function testNoAnswerAsksToTryAgain(): void
    {
        $this->transport->addFailure();

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Nova Poshta did not answer while saving the recipient. Try again.');

        $this->builder->build(
            $this->address([AddressFields::WAREHOUSE_REF => self::POINT]),
            DeliveryMethod::Warehouse,
            $this->novaPoshta
        );
    }

    /**
     * @dataProvider incompleteProvider
     */
    public function testIncompleteOrderSavesNothing(array $data, DeliveryMethod $method, string $message): void
    {
        try {
            $this->builder->build($this->address($data), $method, $this->novaPoshta);
            $this->fail('LocalizedException expected');
        } catch (LocalizedException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
            $this->assertSame(0, $this->transport->getRequestCount());
        }
    }

    public static function incompleteProvider(): array
    {
        return [
            'no city' => [[AddressFields::CITY_REF => null], DeliveryMethod::Warehouse, 'no Nova Poshta city'],
            'no point' => [[], DeliveryMethod::Warehouse, 'no Nova Poshta point'],
            'no house' => [[AddressFields::STREET_NAME => 'вул. Нова'], DeliveryMethod::Door, 'no street and house'],
            'no last name' => [
                [AddressFields::WAREHOUSE_REF => self::POINT, 'lastname' => ' '],
                DeliveryMethod::Warehouse,
                'no recipient first and last name',
            ],
        ];
    }

    private function givenRecipientSaved(): void
    {
        $this->transport->addSuccess([[
            'Ref' => self::RECIPIENT,
            'CounterpartyType' => 'PrivatePerson',
            'ContactPerson' => ['success' => true, 'data' => [['Ref' => self::CONTACT]]],
        ]]);
    }

    private function address(array $data): Address
    {
        $address = $this->getMockBuilder(Address::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $address->setData(array_merge([
            'firstname' => 'Тарас',
            'lastname' => 'Шевченко',
            'telephone' => '050 123 45 67',
            AddressFields::CITY_REF => self::CITY,
        ], $data));

        return $address;
    }
}
