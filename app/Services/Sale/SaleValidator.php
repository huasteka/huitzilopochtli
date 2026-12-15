<?php

namespace App\Services\Sale;

use App\MerchandiseSale;
use App\Sale;
use App\Services\Deliverable\DeliverableValidator;
use Illuminate\Http\Request;

class SaleValidator extends DeliverableValidator
{

    public function getValidationRulesOnCreate(Request $request)
    {
        return array_merge($this->getValidationRules($request), [
            Sale::CODE => 'required|unique:sales',
            static::$requestAttributeMerchandises => 'required|array',
        ]);
    }

    public function getValidationRulesOnUpdate(Request $request)
    {
        // the path ends in the id of the record being updated
        $id = (int) basename($request->path());

        return array_merge($this->getValidationRules($request), [
            Sale::CODE => "required|unique:sales,code,{$id}",
            static::$requestAttributeMerchandises => 'sometimes|required|array',
            static::$requestAttributeDelivery => 'prohibited',
        ]);
    }

    protected function getValidationRulesForMerchandises(Request $request)
    {
        $rules = [];
        if ($this->hasMerchandises($request)) {
            $rules = array_merge($rules, [
                $this->getMerchandiseProperty(MerchandiseSale::CLIENT_ID) => 'sometimes|nullable|integer|exists:clients,id',
                $this->getMerchandiseProperty(static::$requestAttributeId) => 'required|exists:merchandises,id',
                $this->getMerchandiseProperty(MerchandiseSale::QUANTITY) => 'required|numeric|min:1',
                $this->getMerchandiseProperty(MerchandiseSale::RETAIL_PRICE) => 'required|numeric|min:0',
            ]);
        }
        return $rules;
    }
    
}
