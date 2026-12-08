<?php

namespace App\Http\Controllers;

use App\Models\LabEquipment;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Http\Response;

class MediaController extends Controller
{
    public function userPhoto(User $user): Response
    {
        $decoded = ProfilePhotoService::decodeDataUri($user->profile_photo);
        if (!$decoded) {
            abort(404);
        }

        return response($decoded['binary'], 200, [
            'Content-Type' => $decoded['mime'],
            'Content-Length' => (string) strlen($decoded['binary']),
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function equipmentPhoto(LabEquipment $equipment): Response
    {
        $decoded = ProfilePhotoService::decodeDataUri($equipment->photo);
        if (!$decoded) {
            abort(404);
        }

        return response($decoded['binary'], 200, [
            'Content-Type' => $decoded['mime'],
            'Content-Length' => (string) strlen($decoded['binary']),
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
