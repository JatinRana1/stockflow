<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\NewAccessToken;

class TokenController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->page($request);
    }

    public function store(Request $request): Response
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'password' => 'required|string|current_password:web',
            'abilities' => 'required|array|list|min:1',
            'abilities.*' => ['string', 'distinct', Rule::in($request->user()->readAbilities())],
        ]);
        $token = DB::transaction(function () use ($request, $data): NewAccessToken {
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($actor->is_active && $actor->password === $request->user()->password
                && ! array_diff($data['abilities'], $actor->readAbilities()), 403);

            return $actor->createToken($data['name'], $data['abilities'], now()->addDays(30));
        });

        return $this->page($request, $token->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return to_route('tokens.index')->with('status', 'Token revoked.');
    }

    private function page(Request $request, ?string $secret = null): Response
    {
        return response()->view('tokens.index', [
            'secret' => $secret,
            'tokens' => $request->user()->tokens()->latest('id')->paginate(15),
            'abilities' => $request->user()->readAbilities(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
