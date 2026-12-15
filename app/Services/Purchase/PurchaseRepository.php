<?php

namespace App\Services\Purchase;

use App\MerchandisePurchase;
use App\Purchase;
use App\Services\Deliverable\DeliverableRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @method PurchaseRequestReader getRequestReader
 */
class PurchaseRepository extends DeliverableRepository
{

    public function __construct(PurchaseRequestReader $requestReader)
    {
        parent::__construct($requestReader);
    }

    public function create(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $purchase = new Purchase($this->getRequestReader()->readAttributes($request, Purchase::class));
            if ($purchase->save()) {
                $this->createMerchandises($request, $purchase);
                $this->createDelivery($request, $purchase);
            }
            return $purchase;
        });
    }

    /**
     * Changes only what was sent. A merchandise list replaces the whole list.
     * Delivery changes are rejected by the validator.
     */
    public function update(Request $request, Purchase $purchase)
    {
        DB::transaction(function () use ($request, $purchase) {
            $attributes = $this->getRequestReader()->readAttributes($request, Purchase::class);
            $purchase->update(array_intersect_key($attributes, $request->all()));

            if ($this->hasMerchandises($request)) {
                $purchase->merchandises()->detach();
                $this->createMerchandises($request, $purchase);
            }
        });
    }

    private function createMerchandises(Request $request, Purchase $purchase)
    {
        if ($this->hasMerchandises($request)) {
            foreach ($request->get(static::$requestAttributeMerchandises) as $merchandise) {
                $purchase->createMerchandise(
                    $merchandise[self::$requestAttributeId],
                    $merchandise[MerchandisePurchase::QUANTITY],
                    $this->getByKey($merchandise, MerchandisePurchase::PURCHASE_PRICE, 0.00),
                    $this->getByKey($merchandise, MerchandisePurchase::SUPPLIER_ID, null)
                );
            }
        }
    }

}
