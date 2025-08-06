<?php

namespace App\Http\Controllers\API\Auth;

use ALifAhmmed\HelperPackage\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileUpdateController extends Controller
{
    use ApiResponse;

    public function profileUpdate(Request $request)
    {
        $validator = $request->validate([
            'name' => 'nullable|string|max:255',
            'gender' => 'nullable|string|in:Male,Female,Others',
            'dob' => 'nullable|string', //2025-06-10
            'address' => 'nullable|string|max:255',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if (!$validator) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $image = $request->avatar;
            $user = auth()->user();

            $user->name = $request->name ?? $user->name;
            $user->gender = $request->gender ?? $user->gender;
            $user->dob = $request->dob ?? $user->dob;
            $user->address = $request->address ?? $user->address;

            if ($request->hasFile('avatar')) {

                $path = \Str::after($user->avatar, '/storage/');
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }

                // Store new avatar
                $imagePath = $request->file('avatar')->store('uploads/avatar', 'public');
                $user->avatar = $imagePath;
            }

            $user->save();

            return $this->ok('Profile info updated successfully', $user);

        }catch (\Exception $exception){
            return $this->error($exception->getMessage(),404);
        }
    }

    public function pushNotification()
    {
        $user = auth()->user();

        if($user->push_notification == 1)
        {
            $user->push_notification = 0;
        } else {
            $user->push_notification = 1;
        }

        $user->save();

        return $this->ok('Push notification updated successfully', $user);

    }

}
