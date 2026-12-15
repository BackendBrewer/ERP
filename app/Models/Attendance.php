<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    public const STATUSES = ['Present', 'Absent', 'Leave', 'Late'];

    protected $guarded = ['id']; // Allow all mass assignments except ID

    // Casts for date and time fields
    protected $casts = [
        'date' => 'date',
        'is_biometric' => 'boolean',
    ];

    public function scopeOnDay(Builder $query, string $date): Builder
    {
        return $query->where('date', '>=', $date)->where('date', '<', CarbonImmutable::parse($date)->addDay()->toDateString());
    }

    protected function date(): Attribute
    {
        return Attribute::set(fn ($value) => CarbonImmutable::parse($value)->toDateString());
    }

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicClass()
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }
}
