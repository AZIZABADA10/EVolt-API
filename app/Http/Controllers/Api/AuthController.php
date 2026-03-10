<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
 use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\HttpCache\ResponseCacheStrategy;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $role = (User::count() === 0) ? 'admin' : 'user';
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role'=>$role,
            'password' => Hash::make($request->password)
        ]);
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message'=> 'user a été créer avec succes !',
            'user' => $user,
            'token' => $token
        ],201);
    }

    public function getAllUsers()
    {
        $users = User::all();
        return response()->json([
            $users
        ],200); 
    }


    public function login(LoginRequest $request){
        if(!Auth::attempt($request->only('email','password'))){
            return response()->json([
                'message' => 'les donné sont incorret !'
            ],401);
        }
        $user = Auth::user();
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'connexion réussit !',
            'user'=>$user,
            'token' => $token
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message'=>'déconnexion fait avec succes ! '
        ]);
    }
}
