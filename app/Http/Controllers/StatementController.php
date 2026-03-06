<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Player;
use App\Models\Statement;
use App\Services\LieDetectorService;


class StatementController extends Controller
{
    public function store(Request $request, LieDetectorService $detector)
    {
        $data = $request->validate([
            'player_id' => 'required|exists:players,id',
            'statements' => 'required|array|size:3',
            'statements.*.content' => 'required|string|max:200',
            'lie_index' => 'required|integer|between:0,2',
        ]);

        $player = Player::findOrFail($data['player_id']);

        // Save all 3 statements to the database
        foreach ($data['statements'] as $i => $stmt) {
            Statement::create([
                'player_id' => $player->id,
                'content' => $stmt['content'],
                'is_lie' => ($i === (int) $data['lie_index']),
            ]);
        }

        // Call Claude AI and store verdict
        try {
            $verdict = $detector->analyze($data['statements']);
            $player->statements()->get()->each(function ($s, $i) use ($verdict) {
                $s->update([
                    'ai_verdict' => [
                        'score' => $verdict['scores'][$i],
                        'ai_guess' => ($i + 1) === $verdict['lie_index'],
                        'reasoning' => $verdict['reasoning'],
                    ]
                ]);
            });
        } catch (\Throwable $e) {
            // Graceful fallback — game continues without AI verdict
            logger()->error('AI Analysis failed: ' . $e->getMessage(), [
                'exception' => $e,
                'player_id' => $player->id
            ]);
        }

        return redirect()->route('games.show', $player->game_id)
            ->with('success', 'Statements submitted!');
    }

}
