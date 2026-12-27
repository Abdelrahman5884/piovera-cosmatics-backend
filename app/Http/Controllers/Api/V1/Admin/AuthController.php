<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Auth\LoginDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\AdminLoginRequest;
use App\Http\Requests\Api\V1\Auth\ChangePasswordRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AuthService $authService,
    ) {
    }

    public function login(AdminLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->authService->loginAdmin(new LoginDTO(
            email: (string) $validated['email'],
            password: (string) $validated['password'],
            deviceName: (string) ($validated['device_name'] ?? 'piovera-admin-panel'),
        ));

        return $this->successResponse([
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
            'tokenType' => $result['token_type'],
        ], 'مرحباً بك في لوحة تحكم Piovera');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->resourceResponse(new UserResource($user), 'تم جلب بيانات الحساب بنجاح');
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authService->logout($user);

        return $this->successResponse(null, 'تم تسجيل الخروج بنجاح');
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $this->authService->changePassword(
            user: $user,
            currentPassword: (string) $validated['current_password'],
            newPassword: (string) $validated['new_password'],
        );

        return $this->successResponse(null, 'تم تحديث كلمة المرور بنجاح');
    }
}
