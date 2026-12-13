<?php

abstract class DeliverableTest extends TestCase
{

    /**
     * @param $amount
     * @return Illuminate\Database\Eloquent\Collection
     */
    protected function createMerchandises($amount)
    {
        $merchandiseList = App\Merchandise::factory()->count($amount)->make();
        /* @var $merchandise App\Merchandise */
        foreach ($merchandiseList as $merchandise) {
            $merchandise->setAttribute('product_id', App\Product::factory()->create()->getKey());
            $resultSet[] = $merchandise->save();
        }
        return $merchandiseList;
    }

    /**
     * @return App\Delivery
     */
    protected function createDelivery()
    {
        $deliveryAddress = App\DeliveryAddress::factory()->create();
        $deliveryAddress->contacts()->save(App\Contact::factory()->make());
        $delivery = App\Delivery::factory()->make();
        $delivery->setAttribute('delivery_address_id', $deliveryAddress->getKey());
        return $delivery;
    }

    /**
     * @return App\Delivery
     */
    protected function createDeliveryWithAddressAndContacts()
    {
        $deliveryAddress = App\DeliveryAddress::factory()->make();
        $deliveryAddress->setAttribute('contacts', [App\Contact::factory()->make()]);
        $delivery = App\Delivery::factory()->make();
        $delivery->setAttribute('delivery_address', $deliveryAddress);
        return $delivery;
    }

    protected function getRandomBoolean()
    {
        return mt_rand(1, 10) % 2 == 0;
    }
    
}
