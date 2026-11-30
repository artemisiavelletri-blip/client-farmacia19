<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\Track123Service;
use Illuminate\Support\Facades\Log;

use App\Mail\OrderDeliveredMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

use App\Services\Google\GmailService;

class UpdateTracking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-tracking';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Aggiorna lo stato delle spedizioni con Track123';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Avvio aggiornamento tracking...');

        $orders = Order::whereNotNull('tracking_number')
            ->where('status', '!=', 'delivered') // evita già consegnati
            ->where('status', '!=', 'cancelled') // evita annullati
            ->get();

        $service = new Track123Service();

        foreach ($orders as $order) {

            try {

                $this->info("📦 Controllo ordine #{$order->id}");

                $status = $service->getTrackingStatus(
                    $order->tracking_number,
                    'poste-italiane' // rendilo dinamico se vuoi
                );

                if (!$status) {
                    $this->warn("⚠️ Nessun dato per tracking {$order->tracking_number}");
                    continue;
                }

                $newStatus = $this->mapStatus($status);

                // aggiorna solo se cambia
                if ($order->status !== $newStatus || $order->shipping_status !== $status) {

                    $order->update([
                        'status' => $newStatus,
                        'shipping_status' => $status
                    ]);

                    $this->info("✅ Ordine #{$order->id} → {$newStatus}");

                    Log::info("Tracking aggiornato", [
                        'order_id' => $order->id,
                        'tracking_number' => $order->tracking_number,
                        'track123_status' => $status,
                        'mapped_status' => $newStatus
                    ]);

                    // Invia email Trustpilot quando la spedizione è consegnata
                    if ($newStatus === 'delivered') {

                        // Recupera email dalla relazione user
                        $email = $order->user?->email;

                        if($order->payment_method == 'cash_on_delivery'){
                            $order->update([
                                'payment_status' => 'paid'
                            ]);
                        }

                        // Recupera indirizzo CCN Trustpilot
                        $trustpilotBcc = 'farmacia19.it+076ecae5d4@invite.trustpilot.com';

                        $gmail = app(GmailService::class);

                        $gmail->sendEmail(
                            $email,
                            'Ordine #' . $order->order_number . ' consegnato - Farmacia19.it',
                            'emails.orderComplete', // 👈 blade
                            [
                                'order' => $order
                            ],
                            $trustpilotBcc
                        );

                        Log::info('Email consegna inviata con Trustpilot', [
                            'order_id' => $order->id,
                            'user_id' => $order->user_id
                        ]);

                    }

                } else {
                    $this->line("⏭ Nessuna modifica ordine #{$order->id}");
                }

                // evita spam API
                sleep(1);

            } catch (\Exception $e) {

                $this->error("❌ Errore ordine #{$order->id}: " . $e->getMessage());

                Log::error("Errore tracking", [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info('🎉 Aggiornamento completato!');
    }

    /**
     * Mappa stato Track123 → stato ordine
     */
    private function mapStatus(?string $status): string
    {
        return match ($status) {
            'INIT', 'NO_RECORD' => 'shipped',
            'INFO_RECEIVED' => 'shipped',
            'IN_TRANSIT', 'WAITING_DELIVERY' => 'shipped',
            'DELIVERED' => 'delivered',
            default => 'pending',
        };
    }
}
