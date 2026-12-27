<?php

namespace App\Services\Auth;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\UnauthorizedActionException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Auth\LoginDTO;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return array{user: User, token: string, token_type: string}
     */
    public function loginAdmin(LoginDTO $dto): array
    {
        $user = $this->users->findByEmail($dto->email);

        if (! $user || ! Hash::check($dto->password, $user->password)) {
            throw new BusinessRuleException(
                'البريد الإلكتروني أو كلمة المرور غير صحيحة',
                'INVALID_CREDENTIALS'
            );
        }

        if (! $user->isAdmin()) {
            throw new UnauthorizedActionException('هذا الحساب لا يملك صلاحية الدخول إلى لوحة التحكم');
        }

        if (! $user->is_active) {
            throw new UnauthorizedActionException('تم إيقاف هذا الحساب مؤقتاً، يرجى مراجعة الإدارة');
        }

        $this->users->touchLastLogin($user);

        $abilities = $user->isSuperAdmin() ? ['*'] : ['admin:read', 'orders:manage'];
        $token = $user->createToken($dto->deviceName, $abilities)->plainTextToken;

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::AUTH,
            action: 'تسجيل دخول',
            summary: sprintf('تم تسجيل دخول %s إلى لوحة التحكم', $user->name),
            entityId: (string) $user->id,
            actor: $user->name,
            userId: $user->id,
        ));

        return [
            'user' => $user->refresh(),
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::AUTH,
            action: 'تسجيل خروج',
            summary: sprintf('تم تسجيل خروج %s من لوحة التحكم', $user->name),
            entityId: (string) $user->id,
            actor: $user->name,
            userId: $user->id,
        ));
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new BusinessRuleException('كلمة المرور الحالية غير صحيحة', 'INVALID_CURRENT_PASSWORD');
        }

        $this->users->update($user, [
            'password' => Hash::make($newPassword),
        ]);

        // Revoke other tokens for security while preserving current session
        $currentId = $user->currentAccessToken()?->id;
        $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::AUTH,
            action: 'تغيير كلمة المرور',
            summary: sprintf('تم تحديث كلمة مرور الحساب %s', $user->email),
            entityId: (string) $user->id,
            actor: $user->name,
            userId: $user->id,
        ));
    }
}
