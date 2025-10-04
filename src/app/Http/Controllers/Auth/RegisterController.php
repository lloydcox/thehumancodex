<?php

namespace App\Http\Controllers\Auth;

use App\Connection;
use App\Http\Controllers\Controller;
use App\Jobs\SendVerificationEmail;
use App\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Handles the registration of new users.
 *
 * This controller manages the validation and creation of new user accounts,
 * including multi-step validation, unique username generation, email verification,
 * and handling of referral connections.
 */
class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/register/terms';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param array $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data): ValidatorContract
    {
        return Validator::make($data, [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'gender' => 'required|string|max:255',
            'age' => 'required|date',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'connect_with' => 'nullable|integer|exists:users,id'
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * Also handles connecting the new user with an existing user if a
     * 'connect_with' ID is provided.
     *
     * @param array $data
     * @return \App\User
     */
    protected function create(array $data): User
    {
        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'location' => $data['location'],
            'gender' => $data['gender'],
            'age' => $data['age'],
            'email' => $data['email'],
            'email_token' => base64_encode($data['email']),
            'password' => Hash::make($data['password']),
            'username' => $this->makeUsername($data['first_name'], $data['last_name']),
            'validated' => 0,
            'reported' => 0,
            'active' => 0,
            'type' => config('constance.user_types.NORMAL')
        ]);

        if (!empty($data['connect_with'])) {
            $friend = User::find($data['connect_with']);
            if ($friend) {
                Connection::addConnectionBetween($user, $friend, ['accepted' => true]);
            }
        }

        return $user;
    }

    /**
     * Generate a unique username from the user's first and last names.
     *
     * Appends a counter if the initial username already exists.
     *
     * @param string $firstName
     * @param string $lastName
     * @return string
     */
    private function makeUsername(string $firstName, string $lastName): string
    {
        $baseUsername = Str::slug($firstName . ' ' . $lastName, '.');
        $username = $baseUsername;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . '.' . $counter;
            $counter++;
        }

        return $username;
    }

    /**
     * Handle a registration request for the application.
     *
     * Overrides the default RegistersUsers trait method to dispatch a
     * verification email job and handle AJAX requests.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function register(Request $request): RedirectResponse|JsonResponse
    {
        $this->validator($request->all())->validate();

        $user = $this->create($request->all());
        event(new Registered($user));

        SendVerificationEmail::dispatch($user)->onConnection('database');

        $this->guard()->login($user);

        if ($request->ajax()) {
            return response()->json([
                'redirect' => $this->redirectTo . '/' . $user->email_token
            ], 200);
        }

        return redirect($this->redirectPath());
    }

    /**
     * Verify a user's email address using the provided token.
     *
     * @param string $token The email verification token.
     * @return \Illuminate\Contracts\View\View
     */
    public function verify(string $token): View
    {
        $user = User::where('email_token', $token)->firstOrFail();
        $user->validated = 1;
        $user->save();

        return view('emailconfirmed', ['user' => $user]);
    }
}
