<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'email'     => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'setor'     => ['required', 'string', 'max:100'],
            'telefone'  => ['required', 'string', 'max:20'],
            'matricula' => ['required', 'string', 'max:30'],
            'password'  => ['required', 'confirmed', 'min:8'],
        ], [
            'required'  => 'O campo :attribute é obrigatório.',
            'max'       => 'O campo :attribute deve ter no máximo :max caracteres.',
            'min'       => 'O campo :attribute deve ter no mínimo :min caracteres.',
            'email'     => 'Informe um e-mail válido.',
            'unique'    => 'Já existe uma conta com este :attribute.',
            'confirmed' => 'A confirmação da senha não confere.',
        ], [
            'name'      => 'nome',
            'email'     => 'e-mail',
            'setor'     => 'secretaria/setor',
            'telefone'  => 'telefone/ramal',
            'matricula' => 'matrícula',
            'password'  => 'senha',
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => strtolower($request->email),
            'password'  => Hash::make($request->password),
            'perfil'    => 'servidor',
            'setor'     => $request->setor,
            'telefone'  => $request->telefone,
            'matricula' => $request->matricula,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}