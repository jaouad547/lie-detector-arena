<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vote;
use App\Models\Statement;

class VoteController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'voter_id' => 'required|exists:players,id',
            'statement_id' => 'required|exists:statements,id',
        ]);

        $statement = Statement::findOrFail($data['statement_id']);

        // Prevent double voting on same player's round
        $alreadyVoted = Vote::where('voter_id', $data['voter_id'])
            ->whereIn(
                'statement_id',
                Statement::where('player_id', $statement->player_id)->pluck('id')
            )->exists();

        if ($alreadyVoted) {
            return back()->with('error', 'You already voted this round!');
        }

        Vote::create($data);

        // If this was the last player voting (everyone except the author), trigger scoring
        $game = $statement->player->game;
        $playersCount = $game->players->count();
        $votesCount = Vote::whereIn('statement_id', Statement::where('player_id', $statement->player_id)->pluck('id'))->count();

        if ($votesCount === ($playersCount - 1)) {
            app(GameController::class)->calculateRoundScores($statement->player);
        }

        return redirect()->route('games.results', $game)
            ->with('success', 'Vote submitted!');
    }

}
