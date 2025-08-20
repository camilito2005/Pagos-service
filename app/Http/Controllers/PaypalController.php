<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Orders\OrdersCaptureRequest;
use Illuminate\Support\Facades\Http; // importo Http para hacer solicitudes HTTP
use App\Models\PagosModel; // importo el modelo PagosModel para guardar los pagos en la base de datos
use Illuminate\Support\Str; // importo Str para generar UUIDs
// importo las clase para capturar la sesion del usuario
use Illuminate\Support\Facades\Auth;


class PayPalController extends Controller
{
    protected $client;

    public function __construct()
    {
        $clientId = config('paypal.client_id');
        $clientSecret = config('paypal.secret');
        $environment = new SandboxEnvironment($clientId, $clientSecret);
        $this->client = new PayPalHttpClient($environment);
    }

    public function createOrder(Request $request) // este método crea una orden de pago
    {
        $amount = $request->input('amount', 10.000); // valor por defecto de 10.000 COP
        if (!is_numeric($amount) || $amount <= 0) { // valida que el monto sea un número positivo
            return response()->json(['error' => 'Invalid amount'], 400); // devuelve un error si el monto es inválido
        }

        $orderRequest = new OrdersCreateRequest(); // crea una solicitud de orden
        $orderRequest->prefer('return=representation'); // preferencia para que la respuesta incluya la representación completa de la orden
        $orderRequest->body = [ // cuerpo de la solicitud
            'intent' => 'CAPTURE', // intención de capturar el pago
            'purchase_units' => [[ // unidad de compra
                'amount' => [ // monto de la compra
                    'currency_code' => 'USD', // código de la moneda
                    'value' => number_format($amount, 2, '.', '') // valor del monto formateado a dos decimales
                ]
            ]]
        ];

        $response = $this->client->execute($orderRequest); // ejecuta la solicitud de orden

        return response()->json($response->result); // devuelve la respuesta de la orden en formato JSON

        // Extraer approval URL
        $approvalUrl = null;
        foreach ($response->result->links as $link) { // recorre los enlaces de la respuesta
            if ($link->rel === 'approve') { // busca el enlace de aprobación
                $approvalUrl = $link->href; // obtiene la URL de aprobación
                break; // sale del bucle si encuentra el enlace de aprobación
            }
        }

        return response()->json([
            'success' => true,
            'orderID' => $response->result->id,
            'approval_url' => $approvalUrl
        ]);
    }

    public function captureOrder($orderId) // este método captura una orden de pago
    {
        $captureRequest = new OrdersCaptureRequest($orderId); // crea una solicitud de captura de orden
        $captureRequest->prefer('return=representation'); // preferencia para que la respuesta incluya la representación completa de la captura
        $response = $this->client->execute($captureRequest); // ejecuta la solicitud de captura

        //obtiene el id del usuario autenticado
        $userId = request()->input('usuario_id', null);
        if (!$userId) {
            $userId = Auth::id(); // obtiene el ID del usuario autenticado si no se proporciona
        }
        $pedidoId = request()->input('pedido_id', null);
        // Guardar el pago en la base de datos de pagos
        // Ejemplo:
        PagosModel::create([
            'pedido_id' => $orderId, // ID del pedido
            'usuario_id' => $userId, // ID del usuario que realiza el pago
            'gateway' => 'paypal', // gateway de pago
            'order_id' => $response->result->id, // ID de la orden
            'capture_id' => $response->result->purchase_units[0]->payments->captures[0]->id ?? null, // ID de la captura
            'amount' => $response->result->purchase_units[0]->amount->value, // monto capturado
            'currency' => $response->result->purchase_units[0]->amount->currency_code, // código de la moneda
            'status' => $response->result->status, // estado de la captura
            'attempts' => 1, // intentos de captura
            'request_id' => (string) Str::uuid(), // ID único de solicitud
            'response' => json_encode($response->result), // respuesta completa en formato JSON
        ]);

        // Ejemplo en tu PayPalController del microservicio:
        Http::post('http://overmode.test/api/pedido/pagado', [
            'pedido_id' => $pedidoId,
            'estado' => 'pagado'
        ]);

        return response()->json($response->result);
    }
    public function cancel()
    {
        return response('Pago cancelado.', 200);
    }
}
