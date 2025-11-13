<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Permissions\OutletPermissions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Outlet\InviteEmployeeRequest;
use App\Http\Requests\Api\V1\Outlet\StoreOutletRequest;
use App\Http\Resources\Api\V1\OutletResource;
use App\Http\Resources\Api\V1\UserOutletResource;
use App\Models\Outlet;
use App\Models\User;
use App\Models\UserOutlet;
use App\Services\Api\V1\OutletService;
use App\Services\Api\V1\UserService;
use App\Support\ResponseJson;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OutletController extends Controller
{
    use AuthorizesRequests, ResponseJson;

    public function __construct(
        private OutletService $outletService,
        private UserService $userService
    ) {}

    /**
     * Display list of outlets for authenticated user.
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();

        // Get outlets for the user using direct query to avoid relationship method issues
        $userOutlets = UserOutlet::where('user_id', $user->id)
            ->where('is_active', true)
            ->with('outlet')
            ->get();

        $outlets = $userOutlets->map(function ($userOutlet) {
            $outlet = $userOutlet->outlet;
            // Add user role and permissions for each outlet
            $outlet->user_role = $userOutlet->role;
            $outlet->user_permissions = $userOutlet->permissions_json;

            return $outlet;
        });

        return $this->ok(
            data: OutletResource::collection($outlets),
            message: 'Daftar outlet berhasil diambil'
        );
    }

    /**
     * Check outlet status for authenticated user (for Flutter UI logic).
     */
    public function checkStatus(): JsonResponse
    {
        $user = Auth::user();

        // Count active outlets for the user
        $outletCount = UserOutlet::where('user_id', $user->id)
            ->where('is_active', true)
            ->count();

        return $this->ok(
            data: [
                'has_outlets' => $outletCount > 0,
                'outlet_count' => $outletCount,
                'show_manage_button' => $outletCount === 0,
                'user_id' => $user->id,
            ],
            message: 'Status outlet berhasil dicek'
        );
    }

    /**
     * Get simplified outlet list for Flutter app.
     */
    public function getForFlutter(): JsonResponse
    {
        $user = Auth::user();

        // Get outlets for the user with minimal data needed for Flutter
        $userOutlets = UserOutlet::where('user_id', $user->id)
            ->where('is_active', true)
            ->with(['outlet:id,name,address,phone,is_active'])
            ->get();

        $outlets = $userOutlets->map(function ($userOutlet) {
            $outlet = $userOutlet->outlet;
            return [
                'id' => $outlet->id,
                'name' => $outlet->name,
                'address' => $outlet->address,
                'phone' => $outlet->phone,
                'is_active' => $outlet->is_active,
                'user_role' => $userOutlet->role,
                'can_manage' => $userOutlet->role === UserOutlet::ROLE_OWNER,
                'joined_at' => $userOutlet->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return $this->ok(
            data: [
                'outlets' => $outlets,
                'total_count' => $outlets->count(),
                'has_outlets' => $outlets->count() > 0,
                'show_manage_button' => $outlets->count() === 0,
            ],
            message: 'Daftar outlet untuk Flutter berhasil diambil'
        );
    }

    /**
     * Get staff/members for a specific outlet.
     */
    public function getStaff(Outlet $outlet): JsonResponse
    {
        $this->authorize('view', $outlet);

        // Get all active staff for the outlet
        $staff = UserOutlet::where('outlet_id', $outlet->id)
            ->where('is_active', true)
            ->with(['user:id,name,email,phone,is_active,created_at'])
            ->orderBy('role', 'asc') // Owner first, then karyawan
            ->orderBy('created_at', 'asc')
            ->get();

        $staffData = $staff->map(function ($userOutlet) {
            $user = $userOutlet->user;
            return [
                'id' => $userOutlet->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $userOutlet->role,
                'permissions' => $userOutlet->permissions_json,
                'is_active' => $user->is_active,
                'joined_at' => $userOutlet->created_at->format('Y-m-d H:i:s'),
                'last_login' => $user->last_login_at?->format('Y-m-d H:i:s'),
                'can_edit' => $userOutlet->role !== UserOutlet::ROLE_OWNER || $this->canEditOwner($userOutlet),
            ];
        });

        // Group staff by role for easier UI handling
        $groupedStaff = $staffData->groupBy('role');

        return $this->ok(
            data: [
                'outlet' => [
                    'id' => $outlet->id,
                    'name' => $outlet->name,
                ],
                'staff' => $staffData,
                'grouped_staff' => [
                    'owners' => $groupedStaff->get('owner', collect())->values(),
                    'employees' => $groupedStaff->get('karyawan', collect())->values(),
                ],
                'total_count' => $staffData->count(),
                'owner_count' => $groupedStaff->get('owner', collect())->count(),
                'employee_count' => $groupedStaff->get('karyawan', collect())->count(),
            ],
            message: 'Daftar staff outlet berhasil diambil'
        );
    }

    /**
     * Check if the current user can edit an owner.
     */
    private function canEditOwner(UserOutlet $userOutlet): bool
    {
        // Only allow editing if current user is also an owner and not editing themselves
        $currentUser = Auth::user();

        if ($userOutlet->user_id === $currentUser->id) {
            return false; // Can't edit yourself
        }

        $currentUserOutlet = UserOutlet::where('outlet_id', $userOutlet->outlet_id)
            ->where('user_id', $currentUser->id)
            ->where('role', UserOutlet::ROLE_OWNER)
            ->where('is_active', true)
            ->exists();

        return $currentUserOutlet;
    }

    /**
     * Store a newly created outlet.
     */
    public function store(StoreOutletRequest $request): JsonResponse
    {
        try {
            $this->authorize('create', Outlet::class);

            $outlet = $this->outletService->createForOwner(
                Auth::user(),
                $request->validated()
            );

            // Add user role and permissions for the response using direct query
            $userOutlet = UserOutlet::where('outlet_id', $outlet->id)
                ->where('user_id', Auth::id())
                ->first();
            if ($userOutlet) {
                $outlet->user_role = $userOutlet->role;
                $outlet->user_permissions = $userOutlet->permissions_json;
            }

            return $this->created(new OutletResource($outlet), 'Outlet berhasil dibuat');
        } catch (Exception $e) {
            return $this->badRequest('Gagal membuat outlet: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified outlet.
     */
    public function show(Outlet $outlet): JsonResponse
    {
        $this->authorize('view', $outlet);

        $user = Auth::user();

        // Load the user's role and permissions for this outlet
        $userOutlet = UserOutlet::where('user_id', $user->id)
            ->where('outlet_id', $outlet->id)
            ->where('is_active', true)
            ->first();

        if ($userOutlet) {
            // Set the user role and permissions on the outlet model for the resource
            $outlet->user_role = $userOutlet->role;
            $outlet->user_permissions = $userOutlet->permissions_json;
        }

        return $this->ok(new OutletResource($outlet));
    }

    /**
     * Update the specified outlet.
     */
    public function update(StoreOutletRequest $request, Outlet $outlet): JsonResponse
    {
        try {
            $this->authorize('update', $outlet);

            $outlet->update($request->validated());

            return $this->ok(new OutletResource($outlet), 'Outlet berhasil diperbarui');
        } catch (Exception $e) {
            return $this->badRequest('Gagal memperbarui outlet: ' . $e->getMessage());
        }
    }

    /**
     * Invite user to outlet.
     */
    public function invite(InviteEmployeeRequest $request, Outlet $outlet): JsonResponse
    {
        try {
            $this->authorize('invite', $outlet);

            $data = $request->validated();

            // Find or create user
            $user = $this->userService->findOrCreateByEmailOrPhone(
                $data['email'],
                $data['phone'],
                $data['name'],
                $data['password'],
                $data['address']
            );

            // Assign user to outlet
            $userOutlet = $this->outletService->assignUser(
                $outlet,
                $user,
                $data['role'],
                $data['permissions'] ?? null
            );

            // TODO: Send WhatsApp/Email invitation

            return $this->ok([
                'user_outlet' => new UserOutletResource($userOutlet),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'is_active' => $user->is_active,
                ],
            ], 'Karyawan berhasil diundang ke outlet');
        } catch (Exception $e) {
            return $this->badRequest('Gagal mengundang user: ' . $e->getMessage());
        }
    }

    /**
     * Update outlet member role and permissions.
     */
    public function updateMember(Request $request, Outlet $outlet, UserOutlet $member): JsonResponse
    {
        try {
            $this->authorize('invite', $outlet);

            // Validate request
            $request->validate([
                'role' => 'sometimes|in:owner,karyawan',
                'permissions' => 'sometimes|array',
                'permissions.*' => 'boolean',
            ]);

            $data = [];

            if ($request->has('role')) {
                $data['role'] = $request->input('role');

                // Update permissions based on new role
                $basePermissions = OutletPermissions::defaultsFor($data['role']);
                $overridePermissions = $request->input('permissions', []);
                $data['permissions_json'] = OutletPermissions::merge($basePermissions, $overridePermissions);
            } elseif ($request->has('permissions')) {
                // Only update permissions
                $basePermissions = OutletPermissions::defaultsFor($member->role);
                $overridePermissions = $request->input('permissions');
                $data['permissions_json'] = OutletPermissions::merge($basePermissions, $overridePermissions);
            }

            if (! empty($data)) {
                $member->update($data);
            }

            return $this->ok(new UserOutletResource($member->fresh()), 'Member berhasil diperbarui');
        } catch (Exception $e) {
            return $this->badRequest('Gagal memperbarui member: ' . $e->getMessage());
        }
    }

    /**
     * Remove member from outlet (soft delete).
     */
    public function removeMember(Outlet $outlet, UserOutlet $member): JsonResponse
    {
        try {
            $this->authorize('invite', $outlet);

            // Prevent owner from removing themselves if they're the only owner
            if ($member->role === UserOutlet::ROLE_OWNER && $member->user_id === Auth::id()) {
                $ownerCount = UserOutlet::where('outlet_id', $outlet->id)
                    ->where('role', UserOutlet::ROLE_OWNER)
                    ->where('is_active', true)
                    ->count();

                if ($ownerCount <= 1) {
                    return $this->forbidden('Tidak dapat menghapus owner terakhir');
                }
            }

            // Soft remove: set is_active to false
            $member->update(['is_active' => false]);

            return $this->ok(null, 'Member dinonaktifkan');
        } catch (Exception $e) {
            return $this->badRequest('Gagal menonaktifkan member: ' . $e->getMessage());
        }
    }
}
