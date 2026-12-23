<?php
namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Services\PaymobGateway;
use Illuminate\Http\Request;

class PaymobWebhookController extends Controller
{
    public function __invoke(Request $request, PaymobGateway $gateway, PaymentService $payments)
    {
        $tx = (array) $request->input('obj', []);
        abort_unless($gateway->validSignature($tx, $request->query('hmac')), 403);

        if ($request->input('type') === 'TRANSACTION') {
            $payments->handleGatewayResult($tx);
        }
        return response()->json(['ok' => true]);
    }
}
