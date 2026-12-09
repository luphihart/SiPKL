<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    protected $fillable = [
        'author_id',
        'title',
        'body',
        'target_scope',
        'target_company_id',
        'target_role',
        'is_pinned',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function targetCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'target_company_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function isReadBy(User $user): bool
    {
        if ($this->relationLoaded('reads')) {
            return $this->reads->contains('user_id', $user->id);
        }

        return $this->reads()->where('user_id', $user->id)->exists();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('author_id', $user->id)
                ->orWhere('target_scope', 'all')
                ->orWhere(function (Builder $r) use ($user) {
                    $r->where('target_scope', 'role')
                        ->where('target_role', $user->role->value);
                });

            if ($user->isStudent()) {
                $placement = $user->activePlacement;
                if ($placement) {
                    $q->orWhere(function (Builder $c) use ($placement) {
                        $c->where('target_scope', 'company')
                            ->where('target_company_id', $placement->company_id);
                    });

                    if ($placement->school_supervisor_id) {
                        $q->orWhere(function (Builder $s) use ($placement) {
                            $s->where('target_scope', 'supervisor_students')
                                ->where('author_id', $placement->school_supervisor_id);
                        });
                    }
                    if ($placement->industry_supervisor_id) {
                        $q->orWhere(function (Builder $s) use ($placement) {
                            $s->where('target_scope', 'supervisor_students')
                                ->where('author_id', $placement->industry_supervisor_id);
                        });
                    }
                    // Pembimbing industri dari perusahaan yang sama juga berwenang mengumumkan ke siswa bimbingannya
                    $q->orWhere(function (Builder $s) use ($placement) {
                        $s->where('target_scope', 'supervisor_students')
                            ->whereHas('author.supervisorProfile', fn (Builder $sp) => $sp->where('company_id', $placement->company_id));
                    });
                }
            } elseif ($user->isIndustrySupervisor()) {
                $companyId = $user->supervisorProfile?->company_id;
                if ($companyId) {
                    $q->orWhere(function (Builder $c) use ($companyId) {
                        $c->where('target_scope', 'company')
                            ->where('target_company_id', $companyId);
                    });
                }
            }
        });
    }

    public function scopeLabel(): string
    {
        return match ($this->target_scope) {
            'all' => 'Semua Peserta',
            'company' => 'Industri: '.($this->targetCompany?->name ?? '-'),
            'supervisor_students' => 'Siswa Bimbingan',
            'role' => 'Peran: '.(UserRole::tryFrom((string) $this->target_role)?->label() ?? ucfirst((string) $this->target_role)),
            default => $this->target_scope,
        };
    }
}
