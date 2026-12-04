<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 60, 120];

    public function __construct(
        public string $orderRef,
        public string $status,
        public string $total
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->greeting('Hola, ' . $notifiable->name)
            ->line('Folio del pedido: ' . $this->orderRef);

        if ($this->status === Order::PAID) {
            $mail->subject('Sienna - Pago confirmado')
                ->line('Tu pago ha sido confirmado correctamente.')
                ->line('Total: $' . $this->total . ' MXN')
                ->line('Te avisaremos cuando tu pedido esté listo para recoger.');
        }

        if ($this->status === Order::READY_FOR_PICKUP) {
            $mail->subject('Sienna - Pedido listo para recoger')
                ->line('Tu pedido está listo para recolección.')
                ->line('Sucursal: Galerías Laguna.')
                ->line('Presenta el folio de tu pedido al recogerlo.');
        }

        return $mail->salutation('Gracias por comprar en Sienna.');
    }
}