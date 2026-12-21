<?php
namespace App\Console\Commands;
use App\Services\F19HomeOffers;
use Illuminate\Console\Command;
class RefreshHomeOffers extends Command
{
    protected $signature='farmacia19:home-offers {--force : Genera una nuova rotazione}';
    protected $description='Aggiorna la selezione delle offerte in homepage';
    public function handle(F19HomeOffers $offers): int
    {
        if (!$offers->ready()) {$this->error('Eseguire la migrazione sul database condiviso.');return self::FAILURE;}
        try {$this->info($offers->refresh((bool)$this->option('force')));return self::SUCCESS;}
        catch(\Throwable $e){report($e);$this->error('Aggiornamento offerte fallito. Controllare il log Laravel.');return self::FAILURE;}
    }
}
