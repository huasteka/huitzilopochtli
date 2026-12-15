<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;

final class DeliveryAddress extends Contactable
{

    use HasFactory;

    const IS_DEFAULT = 'is_default';
    
    const RELATIONSHIP_CONTACTS = 'contacts';
    
    protected $fillable = [
        self::IS_DEFAULT,
    ];

    protected $casts = [
        self::IS_DEFAULT => 'boolean',
    ];
    
    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'delivery_address_id');
    }

    public function updateContact(Contact $contact)
    {
        $this->contacts()->first()->update($contact->attributesToArray());
    }

    public function isDefault()
    {
        return $this->getAttribute(self::IS_DEFAULT) === true;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->isDefault()) {
                static::where(self::IS_DEFAULT, true)
                    ->when($model->exists, function ($query) use ($model) {
                        $query->whereKeyNot($model->getKey());
                    })
                    ->update([self::IS_DEFAULT => false]);
            }
        });
        static::deleting(function ($model) {
            $model->contacts()->delete();
        });
    }
    
}
