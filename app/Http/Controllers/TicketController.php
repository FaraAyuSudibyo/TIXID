<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\Promo;
use App\Models\TicketPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $ticketActive = Ticket::where('user_id', Auth::user()->id)->where('actived', 1)->whereHas('ticketPayment', function($q) {
            $q->whereDate('booked_date', now()->format('Y-m-d'));
        })->with(['schedule.movie', 'schedule.cinema', 'ticketPayment'])->get();
        $ticketNonActive = Ticket::where('user_id', Auth::user()->id)->where('actived', 1)->whereHas('ticketPayment', function($q) {
            $q->whereDate('booked_date', '<>', now()->format('Y-m-d'));
        })->with(['schedule.movie', 'schedule.cinema', 'ticketPayment'])->get();
        return view('ticket.index', compact('ticketActive', 'ticketNonActive'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'schedule_id' => 'required',
            'rows_of_seats' => 'required',
            'quantity' => 'required',
            'total_price' => 'required',
            'tax' => 'required',
            'hour' => 'required',
        ]);
        $createData = Ticket::create([
            'user_id' => $request->user_id,
            'schedule_id' => $request->schedule_id,
            'rows_of_seats' => $request->rows_of_seats,
            'quantity' => $request->quantity,
            'total_price' => $request->total_price,
            'tax' => $request->tax,
            'hour' => $request->hour,
            'date' => now(),
            'actived' => 0,
            // sblm dibayar dinonaktifkan dulu
        ]);
        // karna fungsi ini dijalankan lewat js, jadi return untuk format json
        return response()->json([
            'message' => 'Berhasil membuat data tiket',
            'data' => $createData
        ]);
    }

    public function orderPage($ticketId)
    {
        $ticket = Ticket::where('id', $ticketId)->with(['schedule', 'schedule.cinema', 'schedule.movie'])->first();
        $promos = Promo::where('actived', 1)->get();
        return view('schedule.order', compact('ticket','promos'));
    }

    public function createQrcode(Request $request)
    {
        $request->validate([
            'ticket_id' => 'required'
        ]);

        $ticket = Ticket::find($request['ticket_id']);
        $kodeQr = 'TICKET-' . $ticket['id'];

        // format : svg/png/jpg/jpeg (bentuk gambar qrcode)
        // size : ukuran gambar, margin: margin ke kotak luar qrcode
        // generate : isi qrcode yg akan dibuat
        $qrcode = QrCode::format('svg')->size(30)->margin(2)->generate($kodeQr);

        $filename = $kodeQr . '.svg';  //nama qrcode yg akan disimpan
        $folder = 'qrcode/' . $filename; //lokasi gambar
        // simpan gambar ke storage dengan vasibility public. put (llokasi, file)
        Storage::disk('public')->put($folder, $qrcode);

        $createData = TicketPayment::create([
            'ticket_id' => $ticket['id'],
            'qrcode' => $folder, //di db disimpan lokasi gambar qr
            'booked_date' => now(),
            'status' => 'process'
        ]);
        // update promo_id pada tickets jika ada promo yang dipilih (bukan null)
        if($request->promo_id !=NULL) {
            $promo = Promo::find($request->promo_id);
            if($promo['type']=='percent'){
                $discount = $ticket['total_price'] * $promo['discount'] / 100;
            } else {
                $discount = $promo['discount'];
            }
            $totalPriceNew = $ticket['total_price'] - $discount;
            $ticket->update([
                'total_price' => $totalPriceNew,
                'promo_id' => $request->promo_id
            ]);
        }
        return response()->json([
            'message' => 'Berhasil membuat data pembayaran dan update promo tiket!',
            'data' => $ticket
        ]);
    }

    public function paymentPage($ticketId) {
        $ticket = Ticket::where('id', $ticketId)->with(['ticketPayment', 'promo'])->first();
        // dd($ticket);
        return view('schedule.payment', compact('ticket'));
    }

    public function updateStatusPayment(Request $request, $ticketId)
    {
        $updateData = TicketPayment::where('ticket_id', $ticketId)->update([
            'status' => 'paid-off',
            'paid_date' => now()
        ]);
        if ($updateData) {
            Ticket::where('id', $ticketId)->update([
                'actived' => 1
            ]);
        }
        return redirect()->route('tickets.payment.proof', $ticketId);
    }

    public function proofPayment($ticketId){
        $ticket = Ticket::where('id', $ticketId)->with(['schedule', 'schedule.cinema', 'schedule.movie', 'promo', 'ticketPayment'])->first();
        return view('schedule.proof-payment', compact('ticket'));
    }

    public function ticketPage($schedule_id, $hour_index){
        $schedule = Schedule::where('id', $schedule_id)->with('cinema')->first();
        // ambil nilai jam yang dipilih sesuai index jam yang diberikan
        $hour = $schedule['hours']['$hours_index'];
        // cari berdasarkan schedule, cari berdasarkan status active, cari berdasarkan jam yang dipilih, cari berdasarkan booked-date yang ada pada relasi ticketPayment
        // pluck : ambil data hanya dari 1 field/column kemudian disatukan di array
        $soldSeats = Ticket::where('schedule_id', $schedule_id)->where('actived', 1)->whereTime
        ('hours', $hour)->whereHas('ticketPayment', function($q) {
            $q->whereDate('booked_date', now()->format('Y-m-d'));
        })->pluck('rows_of_seats');

        // (...) : spread operator untuk mengeluarkan item array lalu digabungkan ke array baru bernama $soldSeatsFormat
        $soldSeatsFormat = array_merge(...$soldSeats);
        dd($soldSeats);
        // $hour_index dikirim langsung keblade untuk proses penampilan jam yang dipilihlangsung di blade
        return view('schedule.ticket', compact('schedule', 'hour_index', 'soldSeatsFormat'));
    }

    public function dataChart()
    {
        // ambil bulan saat ini
        $month = now()->format('m');

        // hasil collection (get), di kelompok berdasarkan booked_date
        // toArray() : ubah collection menjadi array untuk memudahkan pengambilan data
        $tickets = Ticket::where('actived', 1)->whereHas('ticketPayment', function ($q) use($month) {
            $q->whereMonth('booked_date', $month);
        })->get()->groupBy(function ($ticket) {
            return Carbon::parse($ticket->ticketPayment->booked_date)->format('Y-m-d');
        })->toArray();

        // ambil key dari array assoc (tanggal)
        $labels = array_keys($tickets);
        // siapkan wadah untuk array yg akan berisi angka-angka jumlah data di tgl tersebut
        $data = [];
        foreach ($tickets as $ticketGroup) {
            // hitung jumlah item array di tiap tanggal dan simpan ke array $data
            array_push($data, count($ticketGroup));
        }

        // fungsi akan diproses lewat JS, kembalikan response bentuk json
        return response()->json([
            'labels' => $labels,
            'data' => $data
        ]);
    }

    public function exportPdf($ticketId)
    {
        // data yg dikirim harus berupa array menggunakan toArray()
        $ticket = Ticket::where('id', $ticketId)->with(['schedule','schedule.cinema', 'schedule.movie', 'promo', 'ticketPayment'])->first()->toArray();

        // untuk inisial nama data yang digunakan pada blade pdf
        view()->share('ticket',$ticket);
        // generate file blade yg dicetak pdf
        $pdf = Pdf::loadView('schedule.export-pdf',$ticket);
        // penamaan file
        $fileName = 'TICKET' . $ticket['id'] . '.pdf';
        return $pdf->download($fileName);
    }
    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ticket $ticket)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ticket $ticket)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ticket $ticket)
    {
        //
    }
}
