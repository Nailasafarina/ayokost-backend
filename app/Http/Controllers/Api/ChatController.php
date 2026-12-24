<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function uploadVoice(Request $request): JsonResponse
    {
        $request->validate([
            'audio' => [
                'required',
                'file',
                'max:5120',
                'extensions:m4a,aac,mp3,wav,ogg,3gp,mp4',
                'mimetypes:audio/mp4,audio/x-m4a,audio/m4a,audio/aac,audio/x-aac,audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/wave,audio/ogg,audio/3gpp,video/3gpp,video/mp4,application/octet-stream',
            ],
        ]);

        $file = $request->file('audio');
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = Str::uuid()->toString() . '.' . $extension;

        $file->storeAs('chat_voices', $filename, 'public');

        $relativePath = 'storage/chat_voices/' . $filename;

        return response()->json([
            'success' => true,
            'path' => $relativePath,
            'url' => $request->getSchemeAndHttpHost() . '/' . $relativePath,
        ]);
    }
}
