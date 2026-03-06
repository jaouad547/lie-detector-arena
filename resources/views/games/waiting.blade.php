<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiting — Lie Detector Arena</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=IBM+Plex+Mono:wght@400;600&family=Lora:ital,wght@0,400;0,600;1,400&display=swap"
        rel="stylesheet">
    <meta http-equiv="refresh" content="5">
    <style>
        :root {
            --red: #C0392B;
            --red-bright: #E74C3C;
            --amber: #D35400;
            --ink: #1A1208;
            --code-fg: #E8DFC8;
            --mono: 'IBM Plex Mono', monospace;
            --serif: 'Lora', Georgia, serif;
            --display: 'Bebas Neue', sans-serif;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--serif);
            background: var(--ink);
            color: var(--code-fg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: #120F0B;
            border-bottom: 1px solid #2A2520;
            padding: 12px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .topbar-logo {
            font-family: var(--display);
            font-size: 22px;
            color: var(--red);
            letter-spacing: 0.06em;
        }

        .player-pill {
            background: #1E1812;
            border: 1px solid #2A2520;
            padding: 6px 14px;
            font-family: var(--mono);
            font-size: 12px;
            color: #887A68;
        }

        .player-pill strong {
            color: var(--code-fg);
        }

        .view-label {
            background: var(--amber);
            color: white;
            font-family: var(--mono);
            font-size: 11px;
            letter-spacing: 0.15em;
            text-transform: uppercase;
            padding: 6px 32px;
            display: flex;
            justify-content: space-between;
        }

        .view-label span {
            opacity: 0.6;
            font-size: 10px;
        }

        .body {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 32px;
            text-align: center;
        }

        .loader {
            width: 40px;
            height: 40px;
            border: 3px solid #2A2520;
            border-top-color: var(--amber);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 24px;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .waiting-title {
            font-family: var(--display);
            font-size: 48px;
            color: var(--code-fg);
            letter-spacing: 0.04em;
            margin-bottom: 8px;
        }

        .waiting-sub {
            font-family: var(--mono);
            font-size: 13px;
            color: #443C30;
            max-width: 400px;
            line-height: 1.8;
        }

        .waiting-sub strong {
            color: var(--amber);
        }

        .hint {
            margin-top: 40px;
            font-family: var(--mono);
            font-size: 11px;
            color: #2A2520;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
    </style>
</head>

<body>
    <div class="topbar">
        <div class="topbar-logo">🕵️ Lie Detector Arena</div>
        <div class="player-pill">Playing as <strong>{{ $currentPlayer->nickname }}</strong></div>
    </div>
    <div class="view-label">
        <span>// WAITING FOR PLAYER</span>
        <span>Auto-refreshes every 5 seconds</span>
    </div>
    <div class="body">
        <div class="loader"></div>
        <div class="waiting-title">Patience, Agent.</div>
        <div class="waiting-sub">
            We are waiting for <strong>{{ $roundPlayer->nickname }}</strong> to submit their truths and lies.
            The round will begin as soon as they are ready.
        </div>
        <div class="hint">// Keep your poker face ready</div>
    </div>
</body>

</html>