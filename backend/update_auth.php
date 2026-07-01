<?php

$files = [
    __DIR__ . '/app/Traits/ApiResponse.php' => <<<PHP
<?php

namespace App\Traits;

trait ApiResponse
{
    protected function success(\$data = [], \$message = 'Success', \$code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => \$message,
            'data' => \$data,
        ], \$code);
    }

    protected function error(\$message = 'Error', \$errors = [], \$code = 400)
    {
        return response()->json([
            'success' => false,
            'message' => \$message,
            'errors' => \$errors,
        ], \$code);
    }
}
PHP,

    __DIR__ . '/app/Http/Requests/RegisterRequest.php' => <<<PHP
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'mobile' => 'required|string|max:20|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'society_id' => 'required|exists:societies,id',
            'flat_number' => 'required|string',
        ];
    }
}
PHP,

    __DIR__ . '/app/Http/Requests/LoginRequest.php' => <<<PHP
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ];
    }
}
PHP,

    __DIR__ . '/app/Http/Controllers/AuthController.php' => <<<PHP
<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\Flat;
use App\Enums\RoleEnum;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest \$request)
    {
        \$user = User::create([
            'society_id' => \$request->society_id,
            'name' => \$request->name,
            'email' => \$request->email,
            'mobile' => \$request->mobile,
            'password' => Hash::make(\$request->password),
            'role' => RoleEnum::RESIDENT->value,
            'flat_number' => \$request->flat_number,
            'is_verified' => false, // Requires admin approval
        ]);

        \$user->assignRole(RoleEnum::RESIDENT->value);

        return \$this->success(\$user, 'Registration successful. Waiting for admin approval.', 201);
    }

    public function login(LoginRequest \$request)
    {
        if (!Auth::attempt(\$request->only('email', 'password'))) {
            return \$this->error('Invalid credentials', [], 401);
        }

        \$user = Auth::user();
        
        // Wait till verified if resident
        if (\$user->role === RoleEnum::RESIDENT->value && !\$user->is_verified) {
            return \$this->error('Your account is pending admin approval', [], 403);
        }

        \$token = \$user->createToken('mobile-app')->plainTextToken;

        return \$this->success([
            'user' => \$user,
            'token' => \$token,
        ], 'Login successful');
    }

    public function logout(Request \$request)
    {
        \$request->user()->currentAccessToken()->delete();
        return \$this->success([], 'Logged out successfully');
    }

    public function me(Request \$request)
    {
        return \$this->success(\$request->user(), 'User fetched successfully');
    }

    public function google(Request \$request)
    {
        // TODO: Validate Google ID Token using Google API client
        \$request->validate(['google_id_token' => 'required|string']);

        // Mock verification
        return \$this->error('Google login stub. Replace with actual Google Client verification in Phase 3.', [], 501);
    }
}
PHP,
];

if (!is_dir(__DIR__ . '/app/Traits')) {
    mkdir(__DIR__ . '/app/Traits', 0755, true);
}

foreach ($files as $path => $content) {
    file_put_contents($path, $content);
    echo "Updated " . basename($path) . "\n";
}
