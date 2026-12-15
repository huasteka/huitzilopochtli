<?php

class SaleTest extends DeliverableTest
{

    public function testShouldFindAllSalesRequest()
    {
        $saleQuantity = 10;
        $salesList = $this->createSale($saleQuantity);
        $salesList = $this->convertObjectToArray($salesList);
        $this->assertThat(count($salesList), $this->equalTo($saleQuantity));
        foreach ($salesList as $saleInDatabase) {
            $this->seeInDatabase('sales', $saleInDatabase);
        }
        $this->json('GET', '/api/sales')
            ->seeStatusCode(Illuminate\Http\Response::HTTP_OK)
            ->seeJsonStructure([
                'data' => [
                    '*' => [
                        'attributes' => [
                            App\Sale::CODE,
                            App\Sale::DESCRIPTION,
                            App\Sale::GROSS_VALUE,
                            App\Sale::NET_VALUE,
                            App\Sale::DISCOUNT,
                        ]
                    ]
                ]
            ]);
    }

    public function testShouldFindOneSaleRequest()
    {
        $sale = $this->createSale(1)->first();
        $this->json('GET', "/api/sales/{$sale->getKey()}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_OK)
            ->seeJson([App\Sale::CODE => $sale->getAttribute(App\Sale::CODE)])
            ->seeJson([App\Sale::DESCRIPTION => $sale->getAttribute(App\Sale::DESCRIPTION)])
            ->seeJson([App\Sale::GROSS_VALUE => $sale->getAttribute(App\Sale::GROSS_VALUE)])
            ->seeJson([App\Sale::NET_VALUE => $sale->getAttribute(App\Sale::NET_VALUE)])
            ->seeJson([App\Sale::DISCOUNT => $sale->getAttribute(App\Sale::DISCOUNT)]);
    }

    public function testShouldCreateSaleRequest()
    {
        $delivery = $this->createDelivery();
        $saleRequest = $this->createSaleRequest($delivery);
        $this->assertThatSalePostIsValid($saleRequest);
    }

    public function testShouldCreateSaleAndDeliveryRequest()
    {
        $delivery = $this->createDeliveryWithAddressAndContacts();
        $saleRequest = $this->createSaleRequest($delivery);
        $this->assertThatSalePostIsValid($saleRequest);
    }

    private function assertThatSalePostIsValid(array $saleRequest)
    {
        $request = $this->json('POST', '/api/sales', $saleRequest)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED)
            ->seeJson([App\Sale::CODE => $saleRequest[App\Sale::CODE]])
            ->seeJson([App\Sale::DESCRIPTION => $saleRequest[App\Sale::DESCRIPTION]])
            ->seeJson([App\Sale::GROSS_VALUE => $saleRequest[App\Sale::GROSS_VALUE]])
            ->seeJson([App\Sale::DISCOUNT => $saleRequest[App\Sale::DISCOUNT]])
            ->seeJson([App\Sale::NET_VALUE => $saleRequest[App\Sale::NET_VALUE]])
            ->seeInDatabase('sales',  [
                App\Sale::CODE => $saleRequest[App\Sale::CODE]
            ])
            ->seeInDatabase('deliveries',  [
                App\Delivery::SENT_AT => $saleRequest['delivery'][App\Delivery::SENT_AT],
                App\Delivery::ARRIVED_AT => $saleRequest['delivery'][App\Delivery::ARRIVED_AT],
                App\Delivery::DELIVERY_TIME => $saleRequest['delivery'][App\Delivery::DELIVERY_TIME],
            ]);
        foreach ($saleRequest['merchandises'] as $merchandise) {
            $request->seeInDatabase('merchandise_sale', [
                'merchandise_id' => $merchandise['id']
            ]);
        }
    }

    public function testShouldUpdateSaleRequest()
    {
        $sale = $this->createSale(1)->first();
        $merchandise = $this->createMerchandises(1)->first();

        $this->json('PUT', "/api/sales/{$sale->getKey()}", [
            'code' => 'CHANGED',
            'discount' => 7,
            'merchandises' => [['id' => $merchandise->getKey(), 'retail_price' => 10, 'quantity' => 2]],
        ])->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT);

        $this->seeInDatabase('sales', [
            'id' => $sale->getKey(),
            'code' => 'CHANGED',
            'discount' => 7,
            'gross_value' => $sale->gross_value,
        ]);
        $this->assertSame(
            [$merchandise->getKey()],
            $sale->merchandises()->pluck('merchandises.id')->all()
        );
    }

    public function testShouldNotUpdateSaleWithNegativeValuesOrTakenCode()
    {
        [$sale, $other] = $this->createSale(2)->all();
        $url = "/api/sales/{$sale->getKey()}";
        $merchandise = ['id' => $sale->merchandises()->first()->getKey(), 'retail_price' => 10, 'quantity' => 2];

        $invalid = [
            ['code' => $other->code],
            ['code' => $sale->code, 'gross_value' => -1],
            ['code' => $sale->code, 'merchandises' => []],
            ['code' => $sale->code, 'merchandises' => [['quantity' => -5] + $merchandise]],
            ['code' => $sale->code, 'merchandises' => [['retail_price' => -100] + $merchandise]],
        ];
        foreach ($invalid as $payload) {
            $this->json('PUT', $url, $payload)->seeStatusCode(422);
        }
    }

    public function testShouldNotCreateHalfASale()
    {
        $merchandise = $this->createMerchandises(1)->first();

        $this->json('POST', '/api/sales', [
            'code' => 'HALF',
            'merchandises' => [['id' => $merchandise->getKey(), 'retail_price' => 10, 'quantity' => 2, 'client_id' => 999999]],
        ])->seeStatusCode(422);

        $this->notSeeInDatabase('sales', ['code' => 'HALF']);

        $this->json('POST', '/api/sales', ['code' => 'HALF', 'merchandises' => 'none'])->seeStatusCode(422);
    }

    public function testShouldSendEveryOrderLineWithItsOwnId()
    {
        $merchandise = $this->createMerchandises(1)->first();
        $line = ['id' => $merchandise->getKey(), 'retail_price' => 10, 'quantity' => 1];

        // the same merchandise twice in one order, and again in another order
        foreach (['FIRST' => [$line, ['quantity' => 2] + $line], 'SECOND' => [['quantity' => 3] + $line]] as $code => $lines) {
            $this->json('POST', '/api/sales', ['code' => $code, 'merchandises' => $lines])
                ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED);
        }

        $response = json_decode($this->json('GET', '/api/sales')->response->getContent(), true);
        $sent = array_filter($response['included'], function ($resource) {
            return strpos($resource['type'], 'merchandises_') === 0;
        });
        $quantities = array_map(function ($resource) {
            return (int) $resource['attributes']['quantity'];
        }, array_values($sent));
        sort($quantities);

        $this->assertEquals([1, 2, 3], $quantities);
    }

    public function testShouldRejectADeliveryThatArrivesBeforeItIsSent()
    {
        $merchandise = $this->createMerchandises(1)->first();

        $this->json('POST', '/api/sales', [
            'code' => 'LATE',
            'merchandises' => [['id' => $merchandise->getKey(), 'retail_price' => 10, 'quantity' => 1]],
            'delivery' => ['sent_at' => '2026-02-02', 'arrived_at' => '2026-02-01'],
        ])->seeStatusCode(422);
    }

    public function testShouldListSalesWithTheSameQueriesWhateverTheirNumber()
    {
        $this->createSale(1);
        $one = $this->countListQueries();
        $this->createSale(3);

        $this->assertEquals($one, $this->countListQueries());
    }

    private function countListQueries()
    {
        Illuminate\Support\Facades\DB::flushQueryLog();
        Illuminate\Support\Facades\DB::enableQueryLog();
        $this->json('GET', '/api/sales')->seeStatusCode(Illuminate\Http\Response::HTTP_OK);

        return count(Illuminate\Support\Facades\DB::getQueryLog());
    }

    public function testShouldDestroySaleRequest()
    {
        $sale = $this->createSale(1)->first();
        $this->json('DELETE', "/api/sales/{$sale->getKey()}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->seeInDatabase('sales', [
                'id' => $sale->getKey(),
                'code' => $sale->getAttribute(App\Sale::CODE),
            ]);
    }

    /**
     * @param $amount
     * @return Illuminate\Database\Eloquent\Collection
     */
    private function createSale($amount)
    {
        return App\Sale::factory()
            ->count($amount)
            ->create()
            ->each(function (App\Sale $sale) {
                $sale->delivery()->save($this->createDelivery());
                $merchandiseList = $this->createMerchandises(5);
                foreach ($merchandiseList as $merchandise) {
                    $sale->merchandises()->save($merchandise, [
                        App\MerchandiseSale::RETAIL_PRICE => mt_rand(1, 99999),
                        App\MerchandiseSale::QUANTITY => mt_rand(1, 99),
                    ]);
                }
            });
    }

    private function createSaleRequest(App\Delivery $delivery)
    {
        $clientId = App\Client::factory()->create()->getKey();
        
        $sale = App\Sale::factory()->make();
        $sale->setAttribute('delivery', $delivery);
        $saleRequest = $this->convertObjectToArray($sale);
        $saleRequest['merchandises'] = [];

        $merchandises = $this->createMerchandises(5);
        foreach ($merchandises as $merchandise) {
            $merchandiseProperties = [
                'id' => $merchandise->getKey(),
                'retail_price' => mt_rand(1, 99999),
                'quantity' => mt_rand(1, 99),
            ];
            if ($this->getRandomBoolean()) {
                $merchandiseProperties['client_id'] = $clientId;
            }
            $saleRequest['merchandises'][] = $merchandiseProperties;
        }
        return $saleRequest;
    }

}
