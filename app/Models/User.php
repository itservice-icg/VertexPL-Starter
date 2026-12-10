<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property-read Department|null $department
 * @property-read DepartmentRole|null $departmentRole
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'department_id',
        'department_role',
        'password',
        'is_active',
        'last_login_at',
        'last_login_ip',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Same department, including soft-deleted rows. Used to tell
     * "no department" apart from "department was deleted".
     */
    public function departmentWithTrashed(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id')->withTrashed();
    }

    public const DEPARTMENT_STATUS_LABELS = [
        'active' => 'เปิด',
        'inactive' => 'ปิด',
        'none' => 'ไม่มี',
        'deleted' => 'ถูกลบ',
    ];

    /**
     * Status of the user's department, independent of the user's own is_active.
     * Eager-load `departmentWithTrashed` on lists to avoid N+1 queries.
     *
     * @return 'active'|'inactive'|'none'|'deleted'
     */
    public function departmentStatus(): string
    {
        $department = $this->department_id ? $this->departmentWithTrashed : null;

        if (! $department) {
            return 'none';
        }
        if ($department->trashed()) {
            return 'deleted';
        }

        return $department->is_active ? 'active' : 'inactive';
    }

    public function departmentRole(): BelongsTo
    {
        return $this->belongsTo(DepartmentRole::class, 'department_role', 'code');
    }

    public function canApproveCorrectiveActionIn(?int $departmentId): bool
    {
        if ($departmentId === null) {
            return false;
        }

        $matchesResponsibleDepartment = (int) $this->department_id === $departmentId;
        $isDepartmentApprover = $matchesResponsibleDepartment
            && in_array($this->department_role, ['DEPARTMENT_HEAD', 'ADMIN'], true);
        $isSystemAdministrator = $this->hasAnyRole(['Administrator', 'Super Admin']);

        return $isDepartmentApprover || $isSystemAdministrator;
    }
}
