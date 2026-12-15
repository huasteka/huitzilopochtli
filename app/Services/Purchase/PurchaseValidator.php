<?php

namespace App\Services\Purchase;

use App\MerchandisePurchase;
use App\Purchase;
use App\Services\Deliverable\DeliverableValidator;
use Illuminate\Http\Request;

class PurchaseValidator extends DeliverableValidator
{

    public function getValidationRulesOnCreate(Request $request)
    {
        return array_merge($this->getValidationRules($request), [
            Purchase::CODE => 'required|unique:purchases',
            static::$requestAttributeMerchandises => 'required|array',
        ]);
    }

    public function getValidationRulesOnUpdate(Request $request)
    {
        // the path ends in the id of the record being updated
        $id = (int) basename($request->path());

        return array_merge($this->getValidationRules($request), [
            Purchase::CODE => "required|unique:purchases,code,{$id}",
            static::$requestAttributeMerchandises => 'sometimes|required|array',
            static::$requestAttributeDelivery => 'prohibited',
        ]);
    }

    protected function getValidationRulesForMerchandises(Request $request)
    {
        $rules = [];
        if ($this->hasMerchandises($request)) {
            $rules = array_merge($rules, [
                $this->getMerchandiseProperty(MerchandisePurchase::SUPPLIER_ID) => 'sometimes|nullable|integer|exists:suppliers,id',
                $this->getMerchandiseProperty(static::$requestAttributeId) => 'required|exists:merchandises,id',
                $this->getMerchandiseProperty(MerchandisePurchase::QUANTITY) => 'required|numeric|min:1',
                $this->getMerchandiseProperty(MerchandisePurchase::PURCHASE_PRICE) => 'required|numeric|min:0',
            ]);
        }
        return $rules;
    }

}
