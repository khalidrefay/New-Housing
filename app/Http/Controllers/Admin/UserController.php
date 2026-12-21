<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['roles', 'branch'])->latest();

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(fn($q2) => $q2->where('name','like',"%{$q}%")->orWhere('email','like',"%{$q}%"));
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn($q) => $q->where('name', $request->role));
        }

        $users = $query->paginate(20)->withQueryString();

        $branches = Branch::orderBy('id')->get();

        return view('admin.users.index', compact('users', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        return view('admin.users.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                  => 'required|string|max:150',
            'email'                 => 'required|email|unique:users,email',
            'phone'                 => 'nullable|string|max:20',
            'gender'                => 'nullable|in:male,female',
            'role'                  => 'required|in:super_admin,housing_admin,supervisor,finance',
            'branch_id'             => 'required_unless:role,super_admin|nullable|exists:branches,id',
            'password'              => 'required|min:8|confirmed',
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'gender'    => $data['gender'] ?? null,
            'branch_id' => $data['role'] === 'super_admin' ? null : $data['branch_id'],
            'password'  => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $user->assignRole($data['role']);

        return redirect()->route('admin.users.index')
            ->with('success', "تم إنشاء حساب {$user->name} بنجاح");
    }

    public function edit(User $user)
    {
        $branches = Branch::where('is_active', true)->orderBy('id')->get();
        return view('admin.users.edit', compact('user', 'branches'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'email'     => "required|email|unique:users,email,{$user->id}",
            'phone'     => 'nullable|string|max:20',
            'role'      => 'required|in:super_admin,housing_admin,supervisor,finance',
            'branch_id' => 'required_unless:role,super_admin|nullable|exists:branches,id',
            'is_active' => 'nullable|boolean',
            'password'  => 'nullable|min:8|confirmed',
        ]);

        $user->update([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'branch_id' => $data['role'] === 'super_admin' ? null : $data['branch_id'],
            'is_active' => $request->boolean('is_active'),
            'password'  => $data['password'] ? Hash::make($data['password']) : $user->password,
        ]);

        $user->syncRoles([$data['role']]);

        return redirect()->route('admin.users.index')
            ->with('success', 'تم تحديث بيانات المستخدم');
    }

    public function toggleActive(User $user)
    {
        // لا يمكن تعطيل نفسك
        if ($user->id === auth()->id()) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك الخاص');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'تفعيل' : 'تعطيل';

        return back()->with('success', "تم {$status} حساب {$user->name}");
    }
}
