<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Role extends Model
{
    use HasFactory;

    public const SUPER_ADMIN = 'super-admin';
    public const ADMIN = 'admin';
    public const TEACHER = 'teacher';
    public const STUDENT = 'student';
    public const PARENT = 'parent';
    public const ACCOUNTANT = 'accountant';
    public const LIBRARIAN = 'librarian';

    public const ALL = [
        self::SUPER_ADMIN,
        self::ADMIN,
        self::TEACHER,
        self::STUDENT,
        self::PARENT,
        self::ACCOUNTANT,
        self::LIBRARIAN,
    ];

    protected $fillable = [
        'name',
        'guard_name',
    ];

    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'model', 'model_has_roles', 'role_id', 'model_id');
    }
}
