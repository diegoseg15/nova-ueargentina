<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function novaRole(): BelongsTo
    {
        return $this->belongsTo(
            NovaRole::class,
            'role',
            'slug'
        );
    }

    public function hasPermission(
        string $permissionKey
    ): bool {
        /*
         * El administrador de plataforma conserva
         * acceso completo independientemente de la
         * tabla de permisos.
         */
        if ($this->role === 'admin') {
            return true;
        }

        return NovaPermission::query()
            ->where('key', $permissionKey)
            ->whereHas(
                'roles',
                function ($query) {
                    $query->where(
                        'nova_roles.slug',
                        $this->role
                    );
                }
            )
            ->exists();
    }

    public function isPlatformAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isInstitutionAdmin(): bool
    {
        return $this->role === 'admin_institucion';
    }

    public function isPaymentAdministrator(): bool
    {
        return in_array(
            $this->role,
            [
                'admin',
                'admin_institucion',
            ],
            true
        );
    }

    public function canEditPayment(
        StudentPayment $payment
    ): bool {
        if (
            ! $this->hasPermission(
                'payments.edit'
            )
        ) {
            return false;
        }

        /*
         * Conservamos el aislamiento institucional
         * existente del módulo.
         */
        if (
            ! $this->institution_id
            || (int) $payment->institution_id
                !== (int) $this->institution_id
        ) {
            return false;
        }

        /*
         * Administradores pueden editar cualquier
         * pago de su institución.
         */
        if ($this->isPaymentAdministrator()) {
            return true;
        }

        /*
         * El resto únicamente puede modificar
         * pagos registrados por ellos mismos.
         */
        return (int) $payment->registered_by
            === (int) $this->id;
    }

    public function canViewPaymentReport(): bool
    {
        return $this->isPaymentAdministrator()
            && $this->hasPermission(
                'payments.report'
            );
    }
}