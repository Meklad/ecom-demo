<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Customer
 *
 * Represents a buyer in the system. Customers are standalone
 * records (not tied to the users table) so they can be managed
 * independently of Filament admin accounts.
 *
 * @property int         $id
 * @property string      $name
 * @property string      $email  Unique, used to look up customers in seeders and the n8n API
 * @property string|null $phone  Optional contact number
 */
class Customer extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
    ];

    /**
     * Get all orders placed by this customer.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}