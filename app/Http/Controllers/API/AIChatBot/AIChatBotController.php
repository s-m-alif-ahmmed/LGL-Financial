<?php

namespace App\Http\Controllers\API\AIChatBot;

use App\Http\Controllers\Controller;
use App\Models\ChatHistory;
use App\Services\OpenAIService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AIChatBotController extends Controller
{
    use ApiResponse;

    protected $openAI;

    public function __construct(OpenAIService $openAI)
    {
        $this->openAI = $openAI;
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:500', // message length limit
        ]);

        $user = auth()->user();

        // Save user's message
        ChatHistory::create([
            'user_id' => $user->id,
            'role' => 'user',
            'message' => $request->message,
        ]);

        // Fetch last 4 chats (2 rounds: user + system)
        $recentMessages = ChatHistory::where('user_id', $user->id)
            ->latest()
            ->take(8)
            ->get()
            ->reverse()
            ->map(fn($chat) => [
                'role' => $chat->role,
                'content' => $chat->message,
            ])
            ->values()
            ->toArray();

        try {

            $reply = $this->openAI->sendMessage($request->message, $recentMessages);

            // Save system reply
            ChatHistory::create([
                'user_id' => $user->id,
                'role' => 'system',
                'message' => $reply,
            ]);

            // Return reply and all messages for frontend
            $fullChat = ChatHistory::where('user_id', $user->id)
                ->orderBy('created_at')
                ->get(['role', 'message', 'created_at']);

            $data = [
                'reply' => $reply,
                'chat_history' => $fullChat,
            ];

            return $this->success('Message sent successfully', $data, 200);

        } catch (\Exception $e) {
            \Log::error('ChatGPT Error: ' . $e->getMessage());
            return $this->error('Failed to connect with AI', 500);
        }
    }

    public function messages()
    {
        $user = auth()->user();

        // Return reply and all messages for frontend
        $data = ChatHistory::where('user_id', $user->id)
            ->orderBy('created_at')
            ->get(['role', 'message', 'created_at']);

        return $this->success('Message sent successfully', $data, 200);

    }

}
