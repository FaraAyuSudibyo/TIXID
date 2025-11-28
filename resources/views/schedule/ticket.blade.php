@extends('templates.app')
@section('content')
@foreach ($cols as $col)
    {{-- jika angka sudah sampai 7, beri div kosong untuk jarak --}}
    @if ($col == 7)
        <div style="width: 20px;"></div>
    @endif

    {{-- data-seat merupakan atribut tambahan pada HTML. Ini membuat atribut tambahan optional buatan developer yang biasanya diawali dengan kat "data" untuk menyimpan value tertentu yang akan diakses Javascript --}}
    @php
        $seat = $row . "-" . $col;
    @endphp
    {{-- {{ in_array(item, array) : mencari item di array --}}
    @if (in_array($seat, $soldSeatsFormat))
        <div class="d-flex align-items-center justify-content-center mx-1"
             style="background: #eaeaea; color: black; width: 45px; height: 45px; border-radius: 8px; cursor: pointer">
            <span style="font-size: 12px">{{ $row }}-{{ $col }}</span>
        </div>
    @else
        <div class="d-flex align-items-center justify-content-center mx-1"
             style="background: #112646; color: white; width: 45px; height: 45px; border-radius: 8px; cursor: pointer"
             data-seat="{{ $row }}-{{ $col }}" onclick="selectSeat(this)">
            <span style="font-size: 12px">{{ $row }}-{{ $col }}</span>
        </div>
    @endif
@endforeach
@endsection
