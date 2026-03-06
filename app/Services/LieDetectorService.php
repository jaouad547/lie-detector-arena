<?php

namespace App\Services;
use Illuminate\Support\Facades\Http;

class LieDetectorService
{
    public function analyze(array $statements): array
    {
        $numbered = collect($statements)
            ->map(fn($s, $i) => ($i + 1) . '. ' . $s['content'])
            ->implode("\n");

        $response = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', [
                    'model' => 'claude-3-5-haiku-20241022',
                    'max_tokens' => 600,
                    'system' => $this->systemPrompt(),
                    'messages' => [['role' => 'user', 'content' => "Analyze these 3 statements:\n\n" . $numbered]],
                ]);

        if (!$response->successful()) {
            throw new \Exception('Anthropic API failed: ' . $response->body());
        }

        $text = $response->json('content.0.text');

        if (!$text) {
            throw new \Exception('Empty response from AI');
        }

        $data = json_decode($text, true);

        if (!is_array($data) || !isset($data['scores'], $data['lie_index'], $data['reasoning'])) {
            throw new \Exception('Malformed AI response: ' . $text);
        }

        return $data;
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
You are a lie detection expert. Analyze 3 statements from a player and identify the lie.
Provide a suspicion score (0-100) for each statement.

Return ONLY a JSON object with this exact structure:
{
  "scores": [number, number, number],
  "lie_index": number,
  "reasoning": "A concise explanation of your choice"
}

Rules:
- scores: 3 numbers representing % suspicion for statements 1, 2, and 3.
- lie_index: The number of the statement you think is the lie (1, 2, or 3).
- reasoning: Max 2 sentences.
PROMPT;
    }
}

