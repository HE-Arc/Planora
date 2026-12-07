<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Event;
use App\Models\Role;
use Illuminate\Http\Request;
use PharIo\Manifest\Email;

use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{

    /**
     * Show the form for creating a new resource.
     */   
    public function emailForm()
    {
        return view('users.email');
    }

    public function checkEmail(Request $request)
    {
        $email = strtolower($request->input('email'));

        $error = $this->verifyEmail($email);

        if ($error) {
            return $error;
        }

        $user = User::where('email', $email)->first();

        // user exist
        if ($user !== null)
        {
            return redirect()->route('users.loginForm', ['email' => $email]);
        }

        return redirect()->route('users.registerForm', ['email' => $email]);
    }

    public function loginForm(Request $request)
    {
        $email = $request->query('email');

        $error = $this->verifyEmail($email);

        if ($error) {
            return $error;
        }

        return view('users.login', [
            'email' => $email
        ]);
    }
 
    public function registerForm(Request $request)
    {
        $email = $request->query('email');

        $error = $this->verifyEmail($email);

        if ($error) {
            return $error;
        }

        return view('users.register', [
            'email' => $email
        ]);
    }

    public function account()
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('users.set');
        }

        return view('users.account', [
            'user' => $user,
            'role' => Role::find($user->role_id),
            'events' => Event::getEventRegistrateByUser($user->id)
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = \App\Models\User::where('id', $id)->firstOrFail();
        return view('users.edit', ['user' => $user]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        \App\Models\user::findOrFail($id)->update($request->all());
        return redirect()->route('users.index')
            ->with('success','User updated successfully');
    }

    /**
     * 
     */
    public function login(Request $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');

        $error = $this->verifyEmail($email);

        if ($error) {
            return $error;
        }

        $user = User::where('email', $email)->first();

        if ($user === null)
        {
            return redirect()->route('users.set')
                ->withErrors(['email' => 'erreur : l\'utilisateur n\'exist pas !']);
        }

        if (password_verify($password, $user->password)) {
            Auth::login($user);

            return redirect()->route('events.index')
                ->with('success','utilisateur connecté avec succès.');;
        }

        return redirect()->route('users.loginForm', ['email' => $email])
            ->withErrors(['password' => 'Le mots de passe est incorrecte']);
    }

    public function register(Request $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');
        $password2 = $request->input('password2');

        $error = $this->verifyEmail($email);

        if ($error) {
            return $error;
        }

        $user = User::where('email', $email)->first();

        // user exist
        if ($user !== null)
        {
            return redirect()->route('users.set')
                ->withErrors(['email' => 'erreur : l\'utilisateur exist déjà !']);
        }

        if ($password != $password2)
        {
            return redirect()->route('users.registerForm', ['email' => $email])
                ->withErrors(['password' => 'Les mots de passe ne correspondent pas.']);
        }

        if (strlen($password) < 8)
        {
            return redirect()->route('users.registerForm', ['email' => $email])
                ->withErrors(['password' => 'Le mots de passe doit contenir au moins 8 caractères.']);
        }

        $user = new User([
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => 2,
        ]);

        $user->save();

        Auth::login($user);

        return redirect()->route('events.index')
            ->with('success','utilisateur enregistrer avec succès.');
    }

    /**
     * 
     */
    public function logout()
    {
        Auth::logout();

        return redirect()->route('events.index');
    }

    private function verifyEmail(?string $email) {
        if ($email == null || $email == "") {
            return redirect()->route('users.set')
                ->withErrors([
                    'email' => 'L’adresse email est obligatoire.'
                ]);
        }

        return null;
    }
    
}
