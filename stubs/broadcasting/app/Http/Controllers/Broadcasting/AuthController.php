<?php

namespace App\Http\Controllers\Broadcasting;

use App\Http\Controllers\Controller;
use App\Support\BroadcastIdentity;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;
use RuntimeException;

class AuthController extends Controller
{
    public function __invoke(Request $request, BroadcastIdentity $identity, BroadcastManager $broadcast): JsonResponse
    {
        $validated = $request->validate([
            'socket_id' => ['required', 'string', 'max:255'],
            'channel_name' => ['required', 'string', 'max:255'],
            'token' => ['required', 'string', 'max:4096'],
        ]);

        $socketId = (string) $validated['socket_id'];
        $channelName = (string) $validated['channel_name'];
        $token = (string) $validated['token'];
        $browserId = $identity->browserIdFromRequest($request);

        if ($browserId === null || ! $this->isAuthorized($channelName, $token, $browserId, $identity)) {
            abort(403, 'This channel is not authorized.');
        }

        $config = config('broadcasting.connections.reverb');

        if (! is_array($config)) {
            throw new RuntimeException('The Reverb broadcasting connection is not configured.');
        }

        $response = $broadcast->pusher($config)->authorizeChannel($channelName, $socketId);

        try {
            $auth = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Unable to decode the broadcasting authorization response.', 0, $exception);
        }

        if (! is_array($auth)) {
            throw new RuntimeException('Invalid broadcasting authorization response.');
        }

        return response()->json($auth);
    }

    private function isAuthorized(string $channelName, string $token, string $browserId, BroadcastIdentity $identity): bool
    {
        $browserPrefix = 'private-' . BroadcastIdentity::browserChannel('');

        if (str_starts_with($channelName, $browserPrefix)) {
            $channelBrowserId = substr($channelName, strlen($browserPrefix));

            return $channelBrowserId === $browserId
                && $identity->browserIdFromToken($token) === $channelBrowserId;
        }

        $tabPrefix = 'private-' . BroadcastIdentity::tabChannel('');

        if (str_starts_with($channelName, $tabPrefix)) {
            $channelTabId = substr($channelName, strlen($tabPrefix));
            $tabIdentity = $identity->tabIdentityFromToken($token);

            return $tabIdentity !== null
                && $tabIdentity['browserId'] === $browserId
                && $tabIdentity['tabId'] === $channelTabId;
        }

        return false;
    }
}
