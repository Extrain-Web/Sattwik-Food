<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where(function ($q) {
            $q->where('is_admin', true)
              ->orWhereIn('role', ['staff', 'admin', 'super_admin']);
        });

        if (is_string($request->query('search')) && trim($request->query('search')) !== '') {
            $s = trim($request->query('search'));
            $query->where(function ($sub) use ($s) {
                $sub->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        if (in_array($request->query('role'), ['staff', 'admin', 'super_admin'], true)) {
            $query->where('role', $request->input('role'));
        }

        $staff = $query->latest()->paginate(20)->withQueryString();

        return view('admin.staff.index', compact('staff'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:staff,admin,super_admin'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'is_admin' => true,
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);

        return redirect()->route('admin.staff.index')->with('status', "Staff member {$user->name} created successfully.");
    }

    /**
     * Remove a staff member's admin access (super admins only, see routes/admin.php).
     * The account is deleted; orders/leads linked to it keep their details (user_id → null).
     */
    public function destroy(Request $request, User $staff)
    {
        abort_unless($staff->isStaff(), 404);

        if ($staff->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($staff->isSuperAdmin() && User::where('id', '!=', $staff->id)->get()->filter->isSuperAdmin()->isEmpty()) {
            return back()->with('error', 'You cannot delete the last super admin.');
        }

        $name = $staff->name;
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('status', "Staff member {$name} deleted.");
    }
}
