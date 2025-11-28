<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Cinema;
use App\Models\Movie;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ScheduleExport;
use Yajra\DataTables\Facades\DataTables;

class ScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $cinemas = Cinema::all();
        $movies = Movie::all();

        // with() : memanggil detail relasi, tidak hanya angka id nya
        // isi with() dari function relasi di model
        $schedules = Schedule::with(['cinema', 'movie'])->get();

        return view('staff.schedule.index', compact('cinemas','movies','schedules'));
    }

    public function datatables()
    {
        $schedules = Schedule::with(['cinema', 'movie']);
        // DataTable::of($schedules) -> mengambil data dari query model schedule, keseluruhan field
        // addColumn -> menambahkan column yg bukan bagian dari field schedules, biasanya digunakan untuk button atau field yg nilainya akan diolah/manipulasi
        // addIndexColumn -> mengambil index data, mulai dari 1
        return DataTables::of ($schedules)
        ->addIndexColumn()
        ->addColumn('price', function($schedule){
            return 'Rp.'.number_format($schedule['price'], 0, ',','.');
        })
        ->addColumn('hours', function($schedule){
            $content = '<ul>';
            foreach ($schedule->hours as $hours) {
                $content .= '<li>'.$hours.'</li>';
            }
            $content .= "</ul>";
            return $content;
        })
        ->addColumn('action', function($schedule){
            $btnEdit = ' <a href="'. route('staff.schedules.edit', $schedule->id).'" class="btn btn-primary me-2">Edit</a>';
            $btnDelete = ' <form action="'.route('staff.schedules.delete',$schedule->id).'" method="POST">
                        '. @csrf_field() . method_field('DELETE').'
                        <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';

            return '<div class="d-flex justify-content-center align-items-center gap-2">' . $btnEdit . $btnDelete .'</div>';
        })
        ->rawColumns(['cinema_id', 'movie_id','price','hours','action'])
        ->make(true);
        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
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
            'cinema_id'=>'required',
            'movie_id'=>'required',
            'price' => 'required|numeric',
            // karna hours array, yg divalidasi isi itemnya menggunakan (.*)
            // date_format : bentuk item arraynya berupa format waktu H:i
            'hours.*' =>'required|date_format:H:i',
        ],[
            'cinema_id.required' => 'Bioskop harus dipilih',
            'movie_id.required' => 'Film harus dipilih',
            'price.required' => 'Harga harus diisi',
            'price.numeric' => 'Harga harus diisi dengan angka',
            'hours.*.required' => 'Jam tayang diisi minimal 1 data',
            'hours.*.date_format' => '  Jam tayang harus diisi dengan jam:menit',
        ]);

        // create apakah data bioskop dan film yg dipilih sudah ada, klo ada ambil jamnya
        $hours = Schedule::where('cinema_id', $request->cinema_id)->where('movie_id', $request->movie_id)->value('hours');
        // value('hours') : dr schedule cmn ambil bagian hours
        // jika blm ada data bioskop dan film, hours akan NULL ubah menjadi []
        $hoursBefore = $hours ?? [];
        // gabungkan hours sebelumnya dengan hours yg baru akan ditambahkan
        $mergeHours = array_merge($hoursBefore, $request->hours);
        // jika ada jam duplikat, ambil salah satu
        $newHours = array_unique($mergeHours);

        // updateOrCreate([1],[2]) : mengecek berdasarkan array 1, jika da maka update array 2, jika tidak ada tambahkan data dari array 1 dan 2
        $createData = Schedule::updateOrCreate([
            'cinema_id' =>$request->cinema_id,
            'movie_id' =>$request->movie_id,
        ],[
            'price' => $request->price,
            // jam penggabungan sblm dan baru dari proses diatas
            'hours' => $newHours
        ]);
        if ($createData) {
            return redirect()->route('staff.schedules.index')->with('success', 'Berhasil menambahkan data!');
        }else{
            return redirect()->back()->with('error', 'Gagal coba lagi!');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Schedule $schedule)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Schedule $schedule, $id)
    {
        $schedule = Schedule::where('id', $id)->with(['cinema', 'movie'])->first();
        return view('staff.schedule.edit',compact('schedule'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Schedule $schedule, $id)
    {
        $request->validate([
            'price' => 'required|numeric',
            'hours.*' => 'required|date_format:H:i'
        ],[
            'price.required' => 'Harga harus diisi',
            'price.numeric' => 'Harga harus diisi dengan angka',
            'hours.*.required' => 'jam tayang harus diisi',
            'hours.*.date_format' => 'jam tayang harus dengan format jam:menit',
        ]);
        $updateData = Schedule::where('id',$id)->update([
            'price' => $request->price,
            'hours' => $request->hours
        ]);

        if($updateData) {
            return redirect()->route('staff.schedules.index')->with('success','Berhasil mengubah data!');
        } else {
            return redirect()->back()->with('error','Gagal! coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Schedule $schedule,$id)
    {
        Schedule::where('id', $id)->delete();
        return redirect()->route('staff.schedules.index')->with('success','Berhasil menghapus data');
    }

    public function trash()
    {
        // onlyTrashed()-> filter data yg sudah dihapus, delete_at Bukan NULL
        $scheduleTrash = Schedule::with(['cinema', 'movie']) ->onlyTrashed()->get();
        return view('staff.schedule.trash', compact('scheduleTrash'));
    }

    public function restore($id){
        $schedule = Schedule::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yg sudah dihapus (menghapus nilai tunggal paa delete_at)
        $schedule->restore();
        return redirect()->route('staff.schedules.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id){
        $schedule = Schedule::onlyTrashed()->find($id);
        // forceDelete() -> mengahpus data secara permanen, data hilang bahkan dari databasenya
        $schedule->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus data seutuhnya!');
    }

    public function export()
    {
        $fileName = 'data-schedule.xlsx';
        return Excel::download(new ScheduleExport, $fileName);
    }

    public function showSeats($scheduleId, $hourId)
    {
        $schedule = Schedule::where('id', $scheduleId)->with('cinema')->first();
        $hour = $schedule['hours'][$hourId];
        return view('schedule.show-seats', compact('schedule', 'hour'));
    }
}
   