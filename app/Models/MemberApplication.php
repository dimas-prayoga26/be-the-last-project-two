<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\Discipline;
use App\Enums\UserRole;
use Database\Factories\MemberApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * A designer asking to join the collective through Studio > Join.
 */
#[Fillable(['name', 'email', 'phone', 'city', 'discipline', 'portfolio_url', 'instagram', 'message'])]
class MemberApplication extends Model
{
    /** @use HasFactory<MemberApplicationFactory> */
    use HasFactory;

    /**
     * New applications wait for review.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discipline' => Discipline::class,
            'status' => ApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The profile created when the application was approved, if any.
     *
     * @return BelongsTo<Designer, $this>
     */
    public function designer(): BelongsTo
    {
        return $this->belongsTo(Designer::class);
    }

    /**
     * Whether an admin can still turn the application into a member. Also true for
     * applications accepted before approval created the member's profile and login.
     */
    public function canBeApproved(): bool
    {
        return $this->status !== ApplicationStatus::Accepted || $this->designer_id === null;
    }

    /**
     * Make the applicant a member: a designer profile, hidden until an admin shows it
     * on the website, and a login for editing that profile and its works.
     */
    public function approve(string $email, string $password): User
    {
        return DB::transaction(function () use ($email, $password): User {
            $designer = Designer::create([
                'name' => $this->name,
                'location' => $this->city,
                'is_published' => false,
            ]);

            $user = User::create([
                'name' => $this->name,
                'email' => $email,
                'password' => $password,
                'role' => UserRole::Designer,
                'designer_id' => $designer->id,
            ]);

            $this->designer()->associate($designer);
            $this->review(ApplicationStatus::Accepted);

            return $user;
        });
    }

    /**
     * Record an admin's decision.
     */
    public function review(ApplicationStatus $status): void
    {
        $this->forceFill(['status' => $status, 'reviewed_at' => now()])->save();
    }

    /**
     * @param  Builder<MemberApplication>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', ApplicationStatus::Pending);
    }
}
