<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bus extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'bus_class',
        'capacity',
        'plate_number',
        'facilities',
    ];

    protected $casts = [
        'capacity' => 'integer',
    ];

    /** Fasilitas sebagai array: "AC, Toilet" → ['AC', 'Toilet']. */
    public function getFacilitiesArrayAttribute(): array
    {
        if (is_array($this->facilities)) {
            return $this->facilities;
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $this->facilities))));
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}
