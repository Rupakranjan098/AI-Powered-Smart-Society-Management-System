<?php
namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class FileUploadController extends Controller
{
    use ApiResponse;

    public function uploadAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|image|max:5120']);
        
        $path = $request->file('avatar')->store('avatars', 'public');
        $url = asset('storage/' . $path);
        
        $request->user()->update(['avatar_url' => $url]);
        
        return $this->success(['url' => $url], 'Avatar uploaded successfully');
    }
}