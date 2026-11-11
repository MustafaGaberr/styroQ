<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Shop\Order;

class OrderSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order,$type;
    

    public function __construct(Order $order,$type)
    {
        $this->order = $order;
        $this->type = $type;
    }

    public function build()
    {
        if($this->type == 'admin'){
            return $this->subject('Your Order was Successful')
                    ->markdown('emails.orders.success')
                    ->with('order', $this->order);
        }
        
        return $this->subject('Your Order was Successful')
                    ->markdown('emails.orders.new')
                    ->with('order', $this->order);
    }
}
