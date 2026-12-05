<?php

namespace App\Http\Controllers;

use App\Services\Discord\InteractionSignature;
use App\Services\Discord\SlashCommands;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The "Interactions Endpoint URL" of the Discord bot: Discord posts every slash
 * command here and expects the answer within 3 seconds, so commands only read
 * the database.
 */
class DiscordInteractionController extends Controller
{
    private const PING = 1;

    private const COMMAND = 2;

    private const AUTOCOMPLETE = 4;

    public function __invoke(Request $request, InteractionSignature $signature, SlashCommands $commands): JsonResponse
    {
        $valid = $signature->isValid(
            (string) $request->header('X-Signature-Ed25519'),
            (string) $request->header('X-Signature-Timestamp'),
            $request->getContent(),
        );

        abort_unless($valid, 401, 'Invalid request signature');

        $interaction = (array) json_decode($request->getContent(), true);
        $type = $interaction['type'] ?? null;

        if ($type === self::PING) {
            return response()->json(['type' => 1]);
        }

        abort_unless(in_array($type, [self::COMMAND, self::AUTOCOMPLETE], true), 400, 'Unsupported interaction');

        try {
            return response()->json($type === self::AUTOCOMPLETE
                ? $commands->autocomplete($interaction)
                : $commands->respond($interaction));
        } catch (Throwable $e) {
            Log::error('Discord slash command failed', [
                'command' => $interaction['data']['name'] ?? null,
                'exception' => $e::class,
            ]);

            return response()->json($commands->failure());
        }
    }
}
