<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class NotaFiscalController extends Controller
{
    /**
     * Lista demonstrativa de notas fiscais (integração com emissor pode vir depois).
     */
    public function index(): View
    {
        $notas = [
            [
                'numero' => '15234',
                'serie' => '1',
                'modelo' => 'NF-e',
                'emitida_em' => '2026-04-08',
                'tomador' => 'Ana Souza ME',
                'valor' => 199.90,
                'situacao' => 'Autorizada',
                'chave' => '35260408451234000123550010001523411234567890',
            ],
            [
                'numero' => '15233',
                'serie' => '1',
                'modelo' => 'NF-e',
                'emitida_em' => '2026-04-07',
                'tomador' => 'Carlos Lima LTDA',
                'valor' => 1280.00,
                'situacao' => 'Autorizada',
                'chave' => '35260408451234000123550010001523319876543210',
            ],
            [
                'numero' => '15232',
                'serie' => '1',
                'modelo' => 'NF-e',
                'emitida_em' => '2026-04-05',
                'tomador' => 'Maria Alves',
                'valor' => 320.00,
                'situacao' => 'Cancelada',
                'chave' => '35260408451234000123550010001523215555555555',
            ],
            [
                'numero' => '15231',
                'serie' => '1',
                'modelo' => 'NF-e',
                'emitida_em' => '2026-04-02',
                'tomador' => 'Tech Solutions SA',
                'valor' => 5420.50,
                'situacao' => 'Autorizada',
                'chave' => '35260408451234000123550010001523114444444444',
            ],
            [
                'numero' => '15230',
                'serie' => '1',
                'modelo' => 'NF-e',
                'emitida_em' => '2026-03-28',
                'tomador' => 'Pedro Santos',
                'valor' => 89.90,
                'situacao' => 'Denegada',
                'chave' => '35260408451234000123550010001523013333333333',
            ],
        ];

        return view('notas-fiscais.index', [
            'notas' => $notas,
        ]);
    }
}
