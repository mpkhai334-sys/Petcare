<?php

namespace App\Models;

use Database\Factories\VaccinationRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccinationRecord extends Model
{
    /** @use HasFactory<VaccinationRecordFactory> */
    use HasFactory;

    protected $fillable = [
        'pet_id',
        'doctor_id',
        'medical_record_id',
        'vaccine_name',
        'administered_at',
        'next_due_date',
        'batch_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'administered_at' => 'date',
            'next_due_date' => 'date',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }
}
