<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'order_number',
        'customer_name',
        'product_type',
        'quantity',
        'unit_price',
        'total_amount',
        'order_date',
        'delivery_date',
        'status',
        'priority',
        'specifications',
        'notes'
    ];
    
    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'order_date' => 'date',
        'delivery_date' => 'date',
        'quantity' => 'integer'
    ];
    
    // Relationships
    public function productionRecords()
    {
        return $this->hasMany(ProductionRecord::class);
    }
    
    // Get total produced quantity
    public function getProducedQuantity()
    {
        return $this->productionRecords->sum('actual_quantity');
    }
    
    // Get remaining quantity to produce
    public function getRemainingQuantity()
    {
        return max(0, $this->quantity - $this->getProducedQuantity());
    }
    
    // Check if order is delayed
    public function isDelayed()
    {
        return $this->delivery_date < now() && $this->status !== 'completed';
    }
    
    // Get completion percentage
    public function getCompletionPercentage()
    {
        if ($this->quantity <= 0) return 0;
        return round(($this->getProducedQuantity() / $this->quantity) * 100, 1);
    }
}
