<?php

namespace App\Exports;

use App\Models\Movie;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
// proses manipulsi tanggal dan waktu
use Carbon\Carbon;

class MovieExport implements FromCollection, withHeadings, withMapping
{
    private $key=0;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        // wh = th
        // wm = td
        // menentukan data yg akan dimunculkan di excel
        return Movie::orderBy('created_at', 'DESC')->get();
    }

    // menentukan th
    public function headings():array
    {
        return['No','Judul', 'Durasi','Genre','Sutradara','Usia minimal','poster','sinopsis','Status Aktif'];
    }

    // menentukan td
    public function map($movie): array
    {
    return[
        ++$this->key,
        $movie->title,
        Carbon::parse($movie->duration)->format("H") . "Jam" . Carbon::parse ($movie->duration)->format("i") . "Menit",
        $movie->genre,
        $movie->director,
        $movie->age_rating . "+",
        // poster berupa url ->asset()
        asset("storage") . "/" . $movie->poster,
        $movie->description,
        // jika actived 1 munculakn aktif tidak muncul non aktif
        $movie->actived ==1 ? 'Aktif' : 'Non-Aktif'
    ];
    }

}
