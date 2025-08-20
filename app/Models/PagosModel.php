<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Pedidos;
use App\Models\CarritoModel;
use App\Models\UsuariosModel;

class PagosModel extends Model
{
    //
    protected $table = 'pagos';
    
    protected $fillable = [
        'pedido_id', 'usuario_id', 'gateway', 'order_id', 'capture_id',
        'amount', 'currency', 'status', 'attempts', 'request_id', 'response', 'meta'
    ];

    protected $casts = [
        'response' => 'array',
        'meta' => 'array',
    ];
}
