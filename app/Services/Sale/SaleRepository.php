<?php

namespace App\Services\Sale;

use App\MerchandiseSale;
use App\Sale;
use App\Services\Deliverable\DeliverableRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @method SaleRequestReader getRequestReader
 */
class SaleRepository extends DeliverableRepository
{

    public function __construct(SaleRequestReader $requestReader)
    {
        parent::__construct($requestReader);
    }

    public function create(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $sale = new Sale($this->getRequestReader()->readAttributes($request, Sale::class));
            if ($sale->save()) {
                $this->createMerchandises($request, $sale);
                $this->createDelivery($request, $sale);
            }
            return $sale;
        });
    }

    /**
     * Changes only what was sent. A merchandise list replaces the whole list.
     * Delivery changes are rejected by the validator.
     */
    public function update(Request $request, Sale $sale)
    {
        DB::transaction(function () use ($request, $sale) {
            $attributes = $this->getRequestReader()->readAttributes($request, Sale::class);
            $sale->update(array_intersect_key($attributes, $request->all()));

            if ($this->hasMerchandises($request)) {
                $sale->merchandises()->detach();
                $this->createMerchandises($request, $sale);
            }
        });
    }

    private function createMerchandises(Request $request, Sale $sale)
    {
        if ($this->hasMerchandises($request)) {
            foreach ($request->get(static::$requestAttributeMerchandises) as $merchandise) {
                $sale->createMerchandise(
                    $merchandise[self::$requestAttributeId],
                    $merchandise[MerchandiseSale::QUANTITY],
                    $this->getByKey($merchandise, MerchandiseSale::RETAIL_PRICE, 0.00),
                    $this->getByKey($merchandise, MerchandiseSale::CLIENT_ID, null)
                );
            }
        }
    }

}
