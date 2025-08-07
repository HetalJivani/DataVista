<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JumboRollProduction extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'production_record_id',
        'production_line_id',
        'roll_number',
        'weight_kg',
        'width_cm',
        'thickness_mm',
        'length_meters',
        'grade',
        'status',
        'production_start',
        'production_end',
        'operator_name',
        'quality_notes'
    ];
    
    protected $casts = [
        'weight_kg' => 'decimal:2',
        'width_cm' => 'decimal:2',
        'thickness_mm' => 'decimal:2',
        'length_meters' => 'decimal:2',
        'production_start' => 'datetime',
        'production_end' => 'datetime'
    ];
    
    // Relationships
    public function productionRecord()
    {
        return $this->belongsTo(ProductionRecord::class);
    }
    
    public function productionLine()
    {
        return $this->belongsTo(ProductionLine::class);
    }
    
    // Business Logic Methods
    
    // Calculate production time in minutes
    public function getProductionTimeMinutes()
    {
        if (!$this->production_start || !$this->production_end) {
            return 0;
        }
        
        return $this->production_start->diffInMinutes($this->production_end);
    }
    
    // Calculate weight per meter
    public function getWeightPerMeter()
    {
        if (!$this->length_meters || $this->length_meters <= 0) {
            return 0;
        }
        
        return round($this->weight_kg / $this->length_meters, 4);
    }
    
    // Check if roll meets quality standards
    public function isQualityGrade()
    {
        return in_array($this->grade, ['A', 'B']);
    }
    
    // Calculate roll density (weight/volume approximation)
    public function getDensity()
    {
        if (!$this->width_cm || !$this->thickness_mm || !$this->length_meters) {
            return 0;
        }
        
        // Convert to cubic meters and calculate density (kg/m³)
        $volumeM3 = ($this->width_cm / 100) * ($this->thickness_mm / 1000) * $this->length_meters;
        
        if ($volumeM3 <= 0) {
            return 0;
        }
        
        return round($this->weight_kg / $volumeM3, 2);
    }
    
    // Scopes for easy querying
    public function scopeQualityGrades($query)
    {
        return $query->whereIn('grade', ['A', 'B']);
    }
    
    public function scopeRejected($query)
    {
        return $query->where('grade', 'Rejected');
    }
    
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
    
    public function scopeForLine($query, $lineId)
    {
        return $query->where('production_line_id', $lineId);
    }
    
    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }
    
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}