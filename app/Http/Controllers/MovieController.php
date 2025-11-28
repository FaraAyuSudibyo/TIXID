<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\str;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MovieExport;
use Yajra\DataTables\Facades\DataTables;

class MovieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $movies = Movie::all();
        return view('admin.movie.index', compact('movies'));
    }

   public function dataChart()
    {
        $movieActive = Movie::where('actived', 1)->count();
        $movieNonActive = Movie::where('actived', 0)->count();

        $labels = ['Film Aktif', 'Film Non-Aktif'];
        $data = [$movieActive, $movieNonActive];

        return response()->json([
            'labels' => $labels,
            'data' => $data
        ]);
    }
    public function datatables()
    {
        $movies = Movie::query();
        // DataTable::of($movies) -> mengambil data dari query model movie, keseluruhan field
        // addColumn -> menambahkan column yg bukan bagian dari field movies, biasanya digunakan untuk button atau field yg nilainya akan diolah/manipulasi
        // addIndexColumn -> mengambil index data, mulai dari 1
        return DataTables::of ($movies)
        ->addIndexColumn()
        ->addColumn('poster_img', function($movie) {
            $url = asset('storage/'. $movie->poster);
            return '<img src="'. $url . '" width="70">';
        })
        ->addColumn('actived_badge', function($movie){
            if ($movie->actived) {
                return '<span class="badge badge-success">Aktif</span>';
            } else {
                return '<span class="badge badge-danger">Non-Aktif</span>';
            }
        })
        ->addColumn('action', function($movie){
            $btnDetail = '<button class="btn btn-secondary me-2"
                        onclick="showModal( '.$movie.' )">Detail</button>';
            $btnEdit = ' <a href="'. route('admin.movies.edit', $movie->id).'" class="btn btn-primary me-2">Edit</a>';
            $btnDelete = ' <form action="'.route('admin.movies.delete',$movie->id).'" method="POST">
                        '. @csrf_field() . method_field('DELETE').'
                        <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';
            $btnNonAktif = '';
            if($movie->actived) {
                $btnNonAktif = '<form action="'.route('admin.movies.nonaktif',$movie->id).'" method = "POST" class="me-2">
                '.@csrf_field().method_field('PATCH').'
                <button type="sumbit" class="btn btn-warning">Non-Aktifkan Film</a>
                </form>';
            }

            return '<div class="d-flex justify-content-center align-items-center gap-2">' . $btnDetail . $btnEdit . $btnDelete . $btnNonAktif . '</div>';
        })
        ->rawColumns(['poster_img', 'actived_badge', 'action'])
        ->make(true);
        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
    }

    public function home()
    {
        // where('field','operator','value'): mencari data
        // operator:=/</<=/>/>=/<>/!=
        // orderBy('field','ASC/DESC'): mengurutkan data
        // ASC : a-z, 0-9, terlama-terbaru, DESC : 9-0,z-a,terbaru-terlama
        // limit(angka): mengambil hanya beberapa data
        // get() : ambil hasil proses filter
        $movies = Movie::where('actived', 1)->orderBy('created_at', 'DESC')->limit(3)
        ->get();
        return view('home', compact('movies'));
    }

    public function homeMovie(Request $request)
    {
        // ambil $request dari input search
        $nameMovie = $request->search_movie;
        // cek jika input name="search_movie" tidak kosong
        if ($nameMovie != "") {
            // LIKE : mencri data yang mengandung teks tertentu
            // % didepan : mencari kata belakang, % dibelakang : mencari data didepan, % depan belakang: mencari di depan tengah belakang
            $movies = Movie::where('title', 'LIKE', '%'.$nameMovie.'%')->where('actived', 1)->orderBy('created_at', 'DESC')->get();
        } else {
            $movies = Movie::where('actived', 1)->orderBy('created_at', 'DESC')->get();
        }

        return view('movies', compact('movies'));
    }

    public function movieSchedule($movie_id, Request $request){
        // ambil data movie bersama schedule dan cinema
        // karna cinema adanya relasi dengan schedule bukan movie, js gunakan schedules.cinema
        // schedules : mengambil relasi schedules
        // schedules.cinema : ambil relasi cinema dari schedules
        // first() : karna mau ambil 1 film
        $sortPrice = $request->sort_price;

        if ($sortPrice){
            $movie = Movie::where('id', $movie_id)->with(['schedules' => function($q)
            use($sortPrice) {
                // karna mau mengurutkan price, price di schedule. schedule itu ada di relasi jd gunakan fungsi anonim
                // $q : query eloquent, mewakili model relasi (model Schedule)
                $q->orderBy('price', $sortPrice);
            }, 'schedules.cinema'])->first();
        } else {
            $movie = Movie::where('id', $movie_id)->with(['schedules', 'schedules.cinema'])->first();
        }

        $sortAlfabet = $request->sort_alfabet;
        if($sortAlfabet == 'ASC') {
            // sort_alfabet akan mengurutkan dari name yang ada di cinema. pada movie cinema ada di relasi schedules.cinema posisi cinema sebagai relasi kedua. gunakan collection $movei unttuk melakukan filter di relasi kedua
            $movie->schedules = $movie->schedules->sortBy(function($schedule){
                return $schedule->cinema->name;
            })->values();
         } elseif ($sortAlfabet == 'DESC') {
            $movie->schedules = $movie->schedules->sortByDesc(function($schedule){
                return $schedule->cinema->name;
            })->values();
         }


        return view('schedule.detail', compact('movie'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
       return view('admin.movie.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request->all());
        $request->validate([
            'title' => 'required',
            'duration'  => 'required',
            'genre'  => 'required',
            'director' => 'required',
            'age_rating'  => 'required',
            // mimes: memastikan ekstensi (jenis file) yg diupload
            'poster' => 'required|mimes:jpg,jpeg,png,svg,webp',
            'description'  => 'required|min:10',
        ],[
            'title.required' => 'Judul film harus diisi',
            'duration.required' => 'Durasi film harus diisi',
            'genre.required' => 'Genre film harus diisi',
            'director.required' => 'Sutradara harus diisi',
            'age_rating.required' => 'Usia minimal harus diisi',
            'poster.required' => 'Poster film harus diisi',
            'poster.mimes' => 'Poster harus berupa jpg,jpeg,png,svg,webp',
            'description.required' => 'Sinopsis harus diisi',
            'description.min' => 'Sinopsis harus diisi minimal 10 karakter',


        ]);
        // ambil file dari input : $request->file('name_input')
        $poster = $request->file('poster');
        // buat nama baru untuk file nya
        //format file baru yg diharapkan : <AcaK>-poster.jpg
        // getClientOriginalExtension(): mengambil ekstensi file yg diupload
        $namaFile = Str::random(10
        ). "-poster." . $poster->getClientOriginalExtension();
        // simpan file ke folder sstorage : storeAs ("namasubfolder", namafile, "visibility")
        $path = $poster->storeAs ("poster", $namaFile, "public");
        $createData = Movie::create([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // poster diisi dengan hasil stroeAs(), hasil penyimpanan file dari stroge sebelumnya
            'poster' => $path,
            'description' => $request->description,
            'actived' => 1

        ]);
        if($createData){
            return redirect()->route('admin.movies.index')->with('success', 'Berhasil menambahkan data!');
        }else{
            return redirect()->back()->with('error', 'Gagal! silahkan coba lagi');
        }
    }
    // mengecek data pake dd
    /**
     * Display the specified resource.
     */
    public function show(Movie $movie)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Movie $movie, $id)
    {
        $movie = Movie::find($id);
        return view('admin.movie.edit', compact('movie'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Movie $movie, $id)
    {
        $request->validate([
            'title' => 'required',
            'duration'  => 'required',
            'genre'  => 'required',
            'director' => 'required',
            'age_rating'  => 'required',
            // mimes: memastikan ekstensi (jenis file) yg diupload
            'poster' => 'mimes:jpg,jpeg,png,svg,webp',
            'description'  => 'required|min:10',
        ],[
            'title.required' => 'Judul film harus diisi',
            'duration.required' => 'Durasi film harus diisi',
            'genre.required' => 'Genre film harus diisi',
            'director.required' => 'Sutradara harus diisi',
            'age_rating.required' => 'Usia minimal harus diisi',
            'poster.required' => 'Poster film harus diisi',
            'poster.mimes' => 'Poster harus berupa jpg,jpeg,png,svg,webp',
            'description.required' => 'Sinopsis harus diisi',
            'description.min' => 'Sinopsis harus diisi minimal 10 karakter',
            'poster.mimes' => 'Poster harus berupa JPG/JPEG/PNG/SVG'
        ]);
        // ambil data sebelumnya
        $movie = Movie::find($id);

        // jika input file poster diisi
        if ($request->hasFile('poster')) {
            $filePath = storage_path('app/public/' . $movie->poster);
            // jika file ada di storage path tersebut
            if (file_exists($filePath)){
                // hapus file la,a
                unlink($filePath);
            }
            $file = $request->file('poaster');
            // buat nama abru untuk file
            $fileName = 'poster-' . Str::random(10) . '.'.
            $file->getClientOriginalExtension();
            $path = $file->storeAs('poster', $fileName, 'public');
        }

        $updateData = $movie->update([
            'title' => $request->title,
            'duration' => $request->duration,
            'genre' => $request->genre,
            'director' => $request->director,
            'age_rating' => $request->age_rating,
            // poster diisi dengan hasil stroeAs(), hasil penyimpanan file dari stroge sebelumnya
            'poster' => $request->hasFile('poster') ? $path : $movie->poster,
            'description' => $request->description,
            'actived' => 1
        ]);

        if($updateData) {
            return redirect()->route('admin.movies.index')->with ('success', 'Berhasil memperbarui data!');
        } else {
            return redirect()->back()-with('error', 'Gagal! silahkan coba lagi.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
         $schedules = Schedule::where('movie_id', $id)->count();
        if($schedules) {
            return redirect()->route('admin.movies.index')->with('error', 'Tidak dapat menghapus data bioskop!
            Data tertaut dengan jadwal tayang');
        }

       $movie = Movie::findOrFail($id);

    //    delete poster dari storage
        $filePath = storage_path('app/public/'. $movie->poster);
        if(file_exists($filePath)) {
            unlink($filePath);
        }

        Movie::where('id', $id)->delete();
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengahpus data!');
    }
    public function nonAktif($id)
    {
        $movie = Movie::findOrFail($id);
        $movie->actived = 0; //ubah status jadi non-aktif
        $movie->save();

        return redirect()->route('admin.movies.index')->with('success', 'Film berhasil di nonaktifkan');
    }

    public function export()
    {
        // nama file yg akan di download
        // ekstensi antara xlxs/scv
        $fileName = "data-film.xlsx";
        // proses download
        return Excel::download(new MovieExport, $fileName);
    }

      public function trash()
    {
        // onlyTrashed()-> filter data yg sudah dihapus, delete_at Bukan NULL
        $movieTrash = Movie::onlyTrashed()->get();
        return view('admin.movie.trash', compact('movieTrash'));
    }

    public function restore($id){
        $movie = Movie::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yg sudah dihapus (menghapus nilai tunggal paa delete_at)
        $movie->restore();
        return redirect()->route('admin.movies.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id){
        $movie = Movie::onlyTrashed()->find($id);
        // forceDelete() -> mengahpus data secara permanen, data hilang bahkan dari databasenya
        $movie->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus data seutuhnya!');
    }
}
