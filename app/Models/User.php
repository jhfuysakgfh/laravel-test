<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use App\Models\Product;
use App\Models\Student;
use App\Models\Profile;
use App\Models\Payment;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'class_start_date' => 'date:Y-m-d',
            'password' => 'hashed',
        ];
    }

    public function teachingSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_subjects');
    }

    public function preferredClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'preferred_class_id');
    }

    public function hasApprovedTeachingDemo(): bool
    {
        return DemoVideo::approvedWithFee()->where('user_id', $this->id)->exists();
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
