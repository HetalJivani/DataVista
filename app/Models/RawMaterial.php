<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'material_code',
        'material_name',
        'supplier',
        'category',
        'unit_of_measure',
        'cost_per_unit',
        'current_stock',
        'minimum_stock',
        'maximum_stock',
        'specifications',
        'status'
    ];
    
    protected $casts = [
        'cost_per_unit' => 'decimal:4',
        'current_stock' => 'decimal:4',
        'minimum_stock' => 'decimal:4',
        'maximum_stock' => 'decimal:4'
    ];
    
    // Relationships
    public function materialConsumptions()
    {
        return $this->hasMany(MaterialConsumption::class);
    }
    
    // Check if stock is low
    public function isLowStock()
    {
        return $this->current_stock <= $this->minimum_stock;
    }
    
    // Check if stock is out
    public function isOutOfStock()
    {
        return $this->current_stock <= 0;
    }
    
    // Get stock status
    public function getStockStatus()
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        } elseif ($this->isLowStock()) {
            return 'low_stock';
        } else {
            return 'adequate';
        }
    }
    
    // Calculate reorder quantity
    public function getReorderQuantity()
    {
        if ($this->maximum_stock) {
            return max(0, $this->maximum_stock - $this->current_stock);
        }
        return $this->minimum_stock * 2; // Default to 2x minimum
    }
}
