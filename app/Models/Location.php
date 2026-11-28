<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $street
 * @property string|null $zip_code
 * @property string $city
 * @property-read string $address
 */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'street', 'zip_code', 'city'];

    /**
     * @return Attribute<string, never>
     */
    protected function address(): Attribute
    {
        return Attribute::get(fn (): string => collect([
            $this->name,
            $this->street,
            trim(($this->zip_code ?? '').' '.$this->city),
        ])->filter()->unique()->implode(', '));
    }

    /**
     * @return HasMany<CourseDate, $this>
     */
    public function courseDates(): HasMany
    {
        return $this->hasMany(CourseDate::class);
    }
}
