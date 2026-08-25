<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueueTicket\StoreQueueTicketRequest;
use App\Models\QueueTicket;
use App\Services\QueueTicketService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QueueTicketController extends Controller
{
    public function __construct(private readonly QueueTicketService $queue)
    {
    }

    /**
     * Today's coupons for the logged-in barber — read only.
     *
     * No card actions here (بدأ الحلاقة / نادي اللي بعده / لغي / فاتورة): that is the live
     * Livewire hall screen in Phase 6.
     */
    public function index(Request $request): View
    {
        return view('queue-tickets.index', [
            'tickets' => $this->queue->ticketsForDate($request->user()),
            'queueDate' => $this->queue->today(),
        ]);
    }

    /**
     * Show the "take a coupon" form.
     */
    public function create(Request $request): View
    {
        return view('queue-tickets.create', [
            'suggestedNumber' => $this->queue->suggestNextNumber($request->user()),
        ]);
    }

    /**
     * Hand out a new coupon. The number check and the optional customer lookup both live
     * in QueueTicketService.
     */
    public function store(StoreQueueTicketRequest $request): RedirectResponse
    {
        $ticket = $this->queue->createTicket($request->user(), $request->ticketData());

        return redirect()
            ->route('queue-tickets.index')
            // Flashed as primitives: session payloads are JSON-serialized
            // (config/session.php), so a model here would come back as a bare array.
            ->with('printable_ticket', ['id' => $ticket->id, 'number' => $ticket->number])
            ->with('status', "تم إنشاء الكوبون رقم {$ticket->number}");
    }

    /**
     * The printable coupon: a PDF carrying the queue number (REQUIREMENTS §4).
     *
     * Digits only, no Arabic text — dompdf's bundled fonts have no Arabic glyphs, so any
     * Arabic on the slip would need a font shipped and registered first. The requirement
     * is the number anyway.
     *
     * @return \Illuminate\Http\Response
     */
    public function print(QueueTicket $queueTicket)
    {
        $this->authorize('view', $queueTicket);

        return Pdf::loadView('queue-tickets.print', ['ticket' => $queueTicket])
            // 80mm-wide receipt-ish slip, in points (1mm ≈ 2.8346pt).
            ->setPaper([0, 0, 226.77, 283.46])
            ->stream("queue-ticket-{$queueTicket->number}.pdf");
    }
}
