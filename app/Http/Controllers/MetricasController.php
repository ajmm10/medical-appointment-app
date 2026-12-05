<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class MetricasController extends Controller
{
    public function indicadores() : JsonResponse
    {
        $datos = [ 'usuarios' => 0,'roles'=> 0 ];

        return response()->json( $datos );
    }
}
