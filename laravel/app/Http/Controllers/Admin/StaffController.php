<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index() { return view('admin.misc.staff', ['staff' => Admin::with('role')->get(), 'roles' => Role::with('permissions')->get(), 'edit' => null]); }
    public function create() { return view('admin.misc.staff', ['staff' => Admin::with('role')->get(), 'roles' => Role::with('permissions')->get(), 'edit' => new Admin(['is_active' => true])]); }
    public function edit(Admin $staff) { return view('admin.misc.staff', ['staff' => Admin::with('role')->get(), 'roles' => Role::with('permissions')->get(), 'edit' => $staff]); }

    private function save(Request $r, Admin $a)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:admins,email'.($a->exists ? ','.$a->id : ''), 'phone' => 'nullable|string|max:20',
            'role_id' => 'required|exists:roles,id', 'password' => ($a->exists ? 'nullable' : 'required').'|string|min:8']);
        if ($a->id === auth('admin')->id() && (int) $d['role_id'] !== $a->role_id) return back()->with('err', 'You cannot change your own role.');
        $a->fill(collect($d)->except('password')->all() + ['is_active' => $a->id === auth('admin')->id() ? true : $r->boolean('is_active')]);
        if (! empty($d['password'])) $a->password = $d['password'];
        $a->save();
        return redirect()->route('admin.staff.index')->with('ok', 'Staff saved.');
    }

    public function store(Request $r) { return $this->save($r, new Admin()); }
    public function update(Request $r, Admin $staff) { return $this->save($r, $staff); }
    public function destroy(Admin $staff)
    {
        if ($staff->id === auth('admin')->id()) return back()->with('err', 'You cannot delete yourself.');
        $staff->delete();
        return back()->with('ok', 'Staff removed.');
    }
}
