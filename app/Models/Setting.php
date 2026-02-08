<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'company_name',
        'waba_id',
        'access_token',
        'catalog_id',
        'phone_number_id',
        'currency',
    ];

    /**
     * Retrieve the single settings row (singleton pattern).
     */
    public static function instance(): static
    {
        return static::query()->firstOrFail();
    }

    /**
     * Return the WhatsApp credentials as an array.
     */
    public function getCredentials(): array
    {
        return [
            'access_token' => $this->access_token,
            'catalog_id' => $this->catalog_id,
            'phone_number_id' => $this->phone_number_id,
            'waba_id' => $this->waba_id,
        ];
    }
}
