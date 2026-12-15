<?php

namespace App\Notifications;

use App\Models\JokiOrder;
use Illuminate\Notifications\Notification;

/** Pesanan joki baru dari pembeli (menunggu pembayaran). */
class NewJokiOrderNotification extends Notification
{
    public function __construct(
        public JokiOrder $order,
        public ?string $url = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $o = $this->order;

        return [
            'kind'    => 'joki',
            'title'   => 'Pesanan joki baru',
            'message' => $o->buyer_name . ' (' . $o->localPhone() . ') memesan ' . $o->serviceName() . ': '
                . $o->itemsSummary() . '. Total ' . $o->totalText() . ' · kode ' . $o->order_code . '.',
            'url'     => $this->url,
        ];
    }
}