<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Player;
use App\Models\Game;
use App\Models\Vote;

class GameController extends Controller
{
    public function index()
    {
        return view('welcome');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nickname' => 'required|string|max:30',
            'name' => 'required|string|max:60',
        ]);

        $game = Game::create([
            'name' => $data['name'],
            'code' => strtoupper(bin2hex(random_bytes(3))),
            'status' => 'waiting',
        ]);

        $player = Player::create([
            'game_id' => $game->id,
            'nickname' => $data['nickname'],
        ]);

        // Store player ID in session for identification
        session(['player_id' => $player->id]);

        return redirect()->route('games.show', $game);
    }

    public function show(Game $game)
    {
        $currentPlayerId = session('player_id');
        $currentPlayer = $game->players()->find($currentPlayerId);

        if (!$currentPlayer) {
            return redirect()->route('games.index')->with('error', 'You are not in this game.');
        }

        if ($game->status === 'waiting') {
            return view('games.show', compact('game', 'currentPlayer'));
        }

        // If playing, determine which round we are in
        // For simplicity, let's say the round is defined by the current_player_id
        $roundPlayer = $game->players()->find($game->current_player_id);

        if (!$roundPlayer) {
            // Pick the first player to start if none is set
            $roundPlayer = $game->players->first();
            $game->update(['current_player_id' => $roundPlayer->id]);
        }

        // Logic to switch between Statement Submission and Voting
        if ($currentPlayer->id === $roundPlayer->id && $currentPlayer->statements->count() < 3) {
            return view('games.statements', compact('game', 'currentPlayer'));
        }

        $statements = $roundPlayer->statements;
        if ($statements->count() < 3) {
            return view('games.waiting', compact('game', 'currentPlayer', 'roundPlayer'));
        }

        $hasVoted = Vote::where('voter_id', $currentPlayer->id)
            ->whereIn('statement_id', $statements->pluck('id'))
            ->exists();

        $round = $game->players->search(fn($p) => $p->id === $roundPlayer->id) + 1;
        $totalRounds = $game->players->count();

        return view('games.vote', compact('game', 'currentPlayer', 'roundPlayer', 'statements', 'hasVoted', 'round', 'totalRounds'));
    }

    public function joinForm(Request $request)
    {
        $data = $request->validate([
            'nickname' => 'required|string|max:30',
            'code' => 'required|string|size:6',
        ]);

        $game = Game::where('code', $data['code'])->first();

        if (!$game) {
            return back()->with('error', 'Game not found.');
        }

        $player = Player::create([
            'game_id' => $game->id,
            'nickname' => $data['nickname'],
        ]);

        session(['player_id' => $player->id]);

        return redirect()->route('games.show', $game);
    }

    public function start(Game $game)
    {
        $game->update([
            'status' => 'playing',
            'current_player_id' => $game->players->first()->id
        ]);

        return redirect()->route('games.show', $game);
    }

    public function nextRound(Game $game)
    {
        $currentIdx = $game->players->search(fn($p) => $p->id === $game->current_player_id);
        $nextPlayer = $game->players->offsetGet($currentIdx + 1);

        if ($nextPlayer) {
            $game->update(['current_player_id' => $nextPlayer->id]);
            return redirect()->route('games.show', $game);
        }

        $game->update(['status' => 'finished']);
        return redirect()->route('games.results', $game);
    }

    public function calculateRoundScores(Player $currentPlayer): void
    {
        $lieStatement = $currentPlayer->statements
            ->firstWhere('is_lie', true);

        if (!$lieStatement)
            return;

        // Voters who guessed correctly get +150
        foreach ($lieStatement->votes as $vote) {
            $vote->voter->increment('score', 150);
        }

        // Author gets +100 for each wrong vote (successful bluff)
        $wrongVotes = $currentPlayer->statements
            ->where('is_lie', false)
            ->flatMap->votes
            ->count();

        $currentPlayer->increment('score', $wrongVotes * 100);
    }

    public function results(Game $game)
    {
        $currentPlayer = $game->players()->find(session('player_id'));
        $leaderboard = $game->players()->orderByDesc('score')->get();

        $roundPlayer = $game->players()->find($game->current_player_id);
        $statements = $roundPlayer ? $roundPlayer->statements : collect();

        // Construct aggregate AI verdict for the round
        $aiVerdict = null;
        if ($statements->count() > 0 && $statements->first()->ai_verdict) {
            $aiVerdict = [
                'scores' => $statements->pluck('ai_verdict.score')->toArray(),
                'lie_index' => $statements->search(fn($s) => $s->ai_verdict['ai_guess'] ?? false) + 1,
                'reasoning' => $statements->first()->ai_verdict['reasoning'] ?? ''
            ];
        }

        $round = $game->players->search(fn($p) => $p->id === $game->current_player_id) + 1;

        // Calculate deltas for the leaderboard (not stored yet, just for display)
        $scoreDeltas = [];
        if ($roundPlayer) {
            $lieStmt = $statements->firstWhere('is_lie', true);
            foreach ($game->players as $p) {
                if ($p->id === $roundPlayer->id) {
                    $wrongVotes = $statements->where('is_lie', false)->flatMap->votes->count();
                    $scoreDeltas[$p->id] = $wrongVotes * 100;
                } else {
                    $hasFoundLie = $lieStmt && $lieStmt->votes->where('voter_id', $p->id)->count() > 0;
                    $scoreDeltas[$p->id] = $hasFoundLie ? 150 : 0;
                }
            }
        }

        $isLastRound = $round >= $game->players->count();
        $nextPlayer = $isLastRound ? null : $game->players->offsetGet($round);

        return view('games.results', compact('game', 'leaderboard', 'currentPlayer', 'roundPlayer', 'statements', 'aiVerdict', 'round', 'isLastRound', 'nextPlayer', 'scoreDeltas'));
    }
}
