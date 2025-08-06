<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenAIService
{
    public function sendMessage($userMessage, $history = [])
    {
        $systemPrompt = 'You are an AI financial advisor for the app "LGL! FINANCIAL".
    Only provide helpful, practical advice related to Finance, Saving, Investment, and Economy.
    If users ask about other topics, politely say you only answer financial questions.';

        $response = Http::withToken(config('services.openai.key'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-3.5-turbo',
                'messages' => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $history,
                    [['role' => 'user', 'content' => $userMessage]]
                ),
                'temperature' => 0.7,
            ]);

        if ($response->failed()) {
            throw new \Exception("OpenAI API Error: " . $response->status() . " - " . $response->body());
        }

        return $response->json()['choices'][0]['message']['content'] ?? '';
    }

}
