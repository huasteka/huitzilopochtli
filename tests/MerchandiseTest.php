<?php

class MerchandiseTest extends TestCase
{

    public function testShouldFindAllMerchandisesRequest()
    {
        $productsQuantity = 10;
        $collection = App\Product::factory()
            ->count($productsQuantity)
            ->create()
            ->each(function (App\Product $product) {
                $product->merchandises()->save(App\Merchandise::factory()->make());
            });
        $productsList = $collection->all();
        $this->assertThat(count($productsList), $this->equalTo($productsQuantity));
        foreach ($productsList as $product) {
            $this->seeInDatabase('merchandises', $this->convertObjectToArray($product->merchandises()->first()));
        }
        $this->json('GET', '/api/merchandises')
            ->seeStatusCode(Illuminate\Http\Response::HTTP_OK)
            ->seeJsonStructure([
                'data' => [
                    '*' => [
                        'attributes' => [
                            App\Merchandise::PURCHASE_PRICE,
                            App\Merchandise::RETAIL_PRICE,
                        ],
                    ]
                ],
                'included' => [
                    '*' => [
                        'attributes' => [
                            App\Product::NAME,
                            App\Product::CODE,
                            App\Product::DESCRIPTION,
                        ]
                    ]
                ]
            ]);
    }

    public function testShouldFindOneMerchandiseRequest()
    {
        $merchandise = App\Product::factory()
            ->create()
            ->merchandises()
            ->save(App\Merchandise::factory()->make());
        $this->json('GET', "/api/merchandises/{$merchandise->getKey()}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_OK)
            ->seeJson([App\Merchandise::RETAIL_PRICE => $merchandise->getAttribute(App\Merchandise::RETAIL_PRICE)])
            ->seeJson([App\Merchandise::PURCHASE_PRICE => $merchandise->getAttribute(App\Merchandise::PURCHASE_PRICE)]);
    }

    public function testShouldCreateMerchandiseRequest()
    {
        $product = App\Product::factory()->create();
        $merchandise = App\Merchandise::factory()->make();
        $merchandiseArray = $this->convertObjectToArray($merchandise);
        $merchandiseArray['product_id'] = $product->getKey();
        $this->json('POST', '/api/merchandises', $merchandiseArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED)
            ->seeJson([App\Merchandise::PURCHASE_PRICE => $merchandise->getAttribute(App\Merchandise::PURCHASE_PRICE)])
            ->seeJson([App\Merchandise::RETAIL_PRICE => $merchandise->getAttribute(App\Merchandise::RETAIL_PRICE)]);
    }

    public function testShouldCreateMerchandiseWithProductRequest()
    {
        $merchandise = App\Merchandise::factory()->make();
        $merchandiseArray = $this->convertObjectToArray($merchandise);
        $productArray = $this->convertObjectToArray(App\Product::factory()->make());
        $merchandiseArray['product'] = $productArray;
        $this->json('POST', '/api/merchandises', $merchandiseArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED)
            ->seeJson([App\Merchandise::PURCHASE_PRICE => $merchandise->getAttribute(App\Merchandise::PURCHASE_PRICE)])
            ->seeJson([App\Merchandise::RETAIL_PRICE => $merchandise->getAttribute(App\Merchandise::RETAIL_PRICE)])
            ->seeJson([App\Product::NAME => $productArray[App\Product::NAME]])
            ->seeJson([App\Product::CODE => $productArray[App\Product::CODE]])
            ->seeJson([App\Product::DESCRIPTION => $productArray[App\Product::DESCRIPTION]]);
    }

    public function testShouldUpdateMerchandiseRequest()
    {
        $merchandise = App\Product::factory()
            ->create()
            ->merchandises()
            ->save(App\Merchandise::factory()->make());
        $merchandise->setAttribute(App\Merchandise::PURCHASE_PRICE, 666.66);
        $merchandise->setAttribute(App\Merchandise::RETAIL_PRICE, 666.66);
        $merchandiseArray = $this->convertObjectToArray($merchandise);
        $this->json('PUT', "/api/merchandises/{$merchandise->getKey()}", $merchandiseArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->seeInDatabase('merchandises', $merchandiseArray);
    }

    public function testShouldKeepThePurchasePriceWhenAnUpdateOmitsIt()
    {
        $product = App\Product::factory()->create();
        $merchandise = $product->createMerchandise(['retail_price' => 5, 'purchase_price' => 3]);

        $this->json('PUT', "/api/merchandises/{$merchandise->getKey()}", [
            'product_id' => $product->getKey(),
            'retail_price' => 7,
        ])->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT);

        $this->seeInDatabase('merchandises', ['id' => $merchandise->getKey(), 'retail_price' => 7, 'purchase_price' => 3]);
    }

    public function testShouldDestroyMerchandiseRequest()
    {
        $merchandise = App\Product::factory()
            ->create()
            ->merchandises()
            ->save(App\Merchandise::factory()->make());
        $merchandiseArray = $this->convertObjectToArray($merchandise);
        $this->json('DELETE', "/api/merchandises/{$merchandise->getKey()}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->seeInDatabase('merchandises', $merchandiseArray);
    }
    
}
