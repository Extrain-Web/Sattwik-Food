<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = $this->filtered($request)
            ->paginate(min(100, max(10, (int) $request->query('per_page', 20) ?: 20)))
            ->withQueryString();

        $stats = [
            'total' => User::customers()->count(),
            'with_orders' => Order::whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'guests' => Order::whereNull('user_id')->count(),
        ];

        return view('admin.customers.index', compact('customers', 'stats'));
    }

    public function show(User $customer)
    {
        $orders = $customer->orders()->with('items')->latest()->get();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totalSpent' => (float) $orders->where('payment_status', 'paid')->sum('total'),
            'deliveredCount' => $orders->where('status', 'delivered')->count(),
            'inProgressCount' => $orders->whereIn('status', ['pending', 'processing', 'shipped'])->count(),
        ]);
    }

    public function update(Request $request, User $customer)
    {
        $me = $request->user();

        // Regular staff may edit shoppers' basic info, and their own, but not other staff
        // accounts (that would let them reset a super admin's password).
        if (! $me->isSuperAdmin() && $customer->isStaff() && $customer->id !== $me->id) {
            abort(403, 'Only a super admin can edit staff accounts.');
        }

        // Roles are changed by super admins only, and never on your own account.
        $canChangeRole = $me->isSuperAdmin() && $customer->id !== $me->id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => $canChangeRole ? ['required', 'in:customer,staff,admin,super_admin'] : ['nullable'],
            'password' => ['nullable', 'string', 'min:6'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'email_verified' => ['nullable', 'boolean'],
        ]);

        if (! $canChangeRole && $request->filled('role') && $request->input('role') !== $customer->effective_role) {
            return back()->withErrors([
                'role' => $customer->id === $me->id
                    ? 'You cannot change your own role.'
                    : 'Only a super admin can change user roles.',
            ])->withInput();
        }

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ];

        if ($canChangeRole && $data['role'] !== $customer->effective_role) {
            $updateData['role'] = $data['role'];
            $updateData['is_admin'] = in_array($data['role'], ['staff', 'admin', 'super_admin']);
        }

        if (!empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
        }

        if ($request->hasFile('avatar')) {
            $updateData['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->has('email_verified')) {
            $updateData['email_verified_at'] = $request->boolean('email_verified') 
                ? ($customer->email_verified_at ?: now()) 
                : null;
        }

        $customer->update($updateData);

        return redirect()->route('admin.customers.show', $customer)->with('status', 'User details updated successfully.');
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get()->map(fn (User $u) => [
            $u->id,
            $u->name,
            $u->email,
            $u->phone,
            $u->address,
            $u->city,
            $u->orders_count,
            $u->orders_total,
            $u->created_at?->format('Y-m-d'),
        ]);

        return Csv::download(
            'customers-'.now()->format('Y-m-d'),
            ['ID', 'Name', 'Email', 'Phone', 'Address', 'City', 'Orders', 'Total Spent', 'Joined'],
            $rows,
        );
    }

    /** Customers with their order count and lifetime value attached. */
    private function filtered(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        return User::customers()
            ->withCount('orders')
            ->withSum(['orders as orders_total' => fn ($q) => $q->where('payment_status', 'paid')], 'total')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $s = $search;
                $sub->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            }))
            ->when($request->has_orders === 'yes', fn ($q) => $q->has('orders'))
            ->when($request->has_orders === 'no', fn ($q) => $q->doesntHave('orders'))
            ->when($request->sort === 'spent', fn ($q) => $q->orderByDesc('orders_total'))
            ->when($request->sort === 'orders', fn ($q) => $q->orderByDesc('orders_count'))
            ->when($request->sort === 'name', fn ($q) => $q->orderBy('name'))
            ->when(! in_array($request->sort, ['spent', 'orders', 'name']), fn ($q) => $q->latest());
    }
}
