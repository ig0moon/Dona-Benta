<?php

namespace App\Commands;

use App\Services\MercadoPagoService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Rodado a cada minuto pelo contêiner (ver CMD no Dockerfile). */
class ExpirarPix extends BaseCommand
{
    protected $group       = 'Pagamentos';
    protected $name        = 'pix:expirar';
    protected $description = 'Cancela pedidos Pix não pagos depois do prazo.';

    public function run(array $params)
    {
        $resumo = (new MercadoPagoService())->expirarPixVencidos();
        CLI::write("Pix vencidos: {$resumo['cancelados']} cancelado(s), {$resumo['confirmados']} confirmado(s).");
    }
}
