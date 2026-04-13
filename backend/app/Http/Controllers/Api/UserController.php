<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    private $roleHierarchy = ['owner' => 0, 'manager' => 1, 'kasir' => 2, 'staff' => 3];

    public function index(Request $request)
    {
        $users = User::where('tenant_id', $request->user()->tenant_id)
            ->select('id', 'name', 'email', 'role', 'tenant_id', 'created_at')
            ->orderBy('name')
            ->get();
        return response()->json($users);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:6',
            'role' => 'required|in:owner,manager,kasir,staff',
        ]);

        $myRole = $request->user()->role ?? 'NULL_ROLE';
        $myLevel = $this->roleHierarchy[strtolower($myRole)] ?? 99;
        $newRole = $data['role'];
        $newLevel = $this->roleHierarchy[strtolower($newRole)] ?? 99;

        if ($newLevel <= $myLevel) {
            return response()->json(['message' => "Tidak bisa membuat user di level yang sama atau lebih tinggi. Debug: myRole=$myRole ($myLevel), newRole=$newRole ($newLevel)"], 403);
        }

        $data['tenant_id'] = $request->user()->tenant_id;
        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'USER_CREATE',
            'details' => "User \"{$user->name}\" ({$user->role}) ditambahkan",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($user->only('id', 'name', 'email', 'role', 'tenant_id'), 201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:owner,manager,kasir,staff',
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'USER_UPDATE',
            'details' => "User \"{$user->name}\" diperbarui",
            'ip_address' => $request->ip(),
        ]);

        return response()->json($user->only('id', 'name', 'email', 'role', 'tenant_id'));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Tidak bisa menghapus diri sendiri'], 403);
        }

        $name = $user->name;
        $user->delete();

        AuditLog::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            'action' => 'USER_DELETE',
            'details' => "User \"{$name}\" dihapus",
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Deleted']);
    }
}
