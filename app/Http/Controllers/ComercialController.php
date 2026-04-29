<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ComercialController extends Controller
{
    public function novoContrato(Request $request): View
    {
        return view('comercial.novo-contrato', [
            'user' => $request->user(),
        ]);
    }
}

