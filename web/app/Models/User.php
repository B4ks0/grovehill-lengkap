<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['backend_student_id', 'name', 'nickname', 'email', 'password', 'role', 'phone', 'timezone', 'english_level', 'package', 'program', 'instructor_name', 'guardian_name', 'age', 'gender', 'domicile', 'meet_link', 'meet_unlocked', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function assignedAssignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'assigned_user_id');
    }

    public function assignedResources(): HasMany
    {
        return $this->hasMany(ResourceItem::class, 'assigned_user_id');
    }

    public function assignedQuizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'assigned_user_id');
    }

    public function learningPlans(): HasMany
    {
        return $this->hasMany(LearningPlan::class);
    }

    public function lessonSessions(): HasMany
    {
        return $this->hasMany(LessonSession::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(StudentInvoice::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }
}
