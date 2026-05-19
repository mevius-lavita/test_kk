<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'staff_id',
        'clock_in_at',
        'clock_out_at',
        'note',
    ];

    protected $casts = [
        'clock_in_at'  => 'datetime',
        'clock_out_at' => 'datetime',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(\App\Models\BreakTime::class, 'attendance_id');
    }

    /** 未終了の休憩レコードを返す */
    public function activeBreak(): ?\App\Models\BreakTime
    {
        return $this->breaks()->whereNull('break_end_at')->latest()->first();
    }
    
    public function getStatusAttribute()
    {
        if ($this->clock_out_at) {
            return '退勤済';
        }

        // 未終了の休憩があれば「休憩中」
        if ($this->breaks()->whereNull('break_end_at')->exists()) {
            return '休憩中';
        }

        if ($this->clock_in_at) {
            return '勤務中';
        }

        return '勤務外';
    }
}
