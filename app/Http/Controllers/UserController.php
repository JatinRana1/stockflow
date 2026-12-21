<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function changeStatus(Request $request, User $user): RedirectResponse
    {
        $request->validate(['is_active' => 'required|boolean']);
        DB::transaction(function () use ($request, $user): void {
            $actor = $request->user();
            $accounts = User::whereKey([$actor->id, $user->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($accounts->get($actor->id)?->isAdmin(), 403);
            $target = $accounts->get($user->id);
            $target->is_active = $request->boolean('is_active');
            $target->save();
            if (! $target->is_active) {
                $target->tokens()->delete();
            }
        }, 3);

        return back()->with('status', 'Account access updated.');
    }

    public function index(Request $request): View
    {
        $request->validate(['search' => 'nullable|string|max:255']);
        $search = $request->string('search')->trim()->toString();
        $users = User::query()->whereAny(['name', 'email'], 'like', "%{$search}%")
            ->orderBy('id')->paginate(25)->withQueryString();

        return view('users', compact('users', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => 'required|string|in:staff,admin',
            'password' => 'required|string|confirmed|min:12|max:72',
        ]);

        $user = new User;
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->role = $data['role'];
        $user->is_active = true;
        $user->save();

        return to_route('users.index')->with('status', 'Account created.');
    }
}
