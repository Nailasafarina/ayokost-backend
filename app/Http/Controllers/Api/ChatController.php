<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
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

    public function index(): JsonResponse
    {
        $messages = ChatMessage::orderBy('id')->get();
        $grouped = $messages->groupBy('tenant_name')->map(function ($items, $tenantName) {
            return [
                'tenant_name' => $tenantName,
                'messages' => $items->map(fn (ChatMessage $m) => [
                    'id' => $m->id,
                    'message' => $m->message,
                    'sender_role' => $m->sender_role,
                    'voice_duration' => $m->voice_duration,
                    'time' => $m->created_at?->format('H:i') ?? '',
                ])->values(),
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data' => $grouped,
        ]);
    }

    public function messages(string $tenantName): JsonResponse
    {
        $decoded = urldecode($tenantName);
        $items = ChatMessage::where('tenant_name', $decoded)
            ->orderBy('id')
            ->get()
            ->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'message' => $m->message,
                'sender_role' => $m->sender_role,
                'voice_duration' => $m->voice_duration,
                'time' => $m->created_at?->format('H:i') ?? '',
            ]);

        return response()->json([
            'status' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenant_name' => ['required', 'string', 'max:255'],
            'sender_role' => ['nullable', 'in:owner,tenant'],
            'message' => ['nullable', 'string'],
            'voice_duration' => ['nullable', 'integer', 'min:1'],
        ]);

        if (empty($validated['message']) && empty($validated['voice_duration'])) {
            return response()->json([
                'status' => false,
                'message' => 'Pesan atau voice note tidak boleh kosong',
            ], 422);
        }

        $chat = ChatMessage::create([
            'tenant_name' => $validated['tenant_name'],
            'sender_role' => $validated['sender_role'] ?? 'owner',
            'message' => $validated['message'] ?? null,
            'voice_duration' => $validated['voice_duration'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Pesan terkirim',
            'data' => [
                'id' => $chat->id,
                'tenant_name' => $chat->tenant_name,
                'sender_role' => $chat->sender_role,
                'message' => $chat->message,
                'voice_duration' => $chat->voice_duration,
                'time' => $chat->created_at?->format('H:i') ?? '',
            ],
        ], 201);
    }
}
