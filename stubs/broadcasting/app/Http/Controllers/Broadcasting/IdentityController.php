<?php

namespace App\Http\Controllers\Broadcasting;

use App\Http\Controllers\Controller;
use App\Support\BroadcastIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IdentityController extends Controller
{
    public function __invoke(Request $request, BroadcastIdentity $identity): JsonResponse
    {
        $browserId = $identity->browserIdFromRequest($request);
        $isNewBrowser = $browserId === null;
        $browserId ??= $identity->generateId();

        $tabHeader = $request->header('X-Broadcasting-Tab-Token');
        $tabIdentity = is_string($tabHeader) ? $identity->tabIdentityFromToken($tabHeader) : null;

        if ($tabIdentity !== null && $tabIdentity['browserId'] !== $browserId) {
            $tabIdentity = null;
        }

        $tabId = $tabIdentity['tabId'] ?? $identity->generateId();

        $response = response()->json([
            'browserId' => $browserId,
            'tabId' => $tabId,
            'browserToken' => $identity->browserToken($browserId),
            'tabToken' => $identity->tabToken($browserId, $tabId),
            'channels' => [
                'global' => BroadcastIdentity::globalChannel(),
                'browser' => BroadcastIdentity::browserChannel($browserId),
                'tab' => BroadcastIdentity::tabChannel($tabId),
            ],
        ]);

        if ($isNewBrowser) {
            $response->withCookie($identity->browserCookie($browserId));
        }

        return $response;
    }
}
