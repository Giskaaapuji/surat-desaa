@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-6">
    <h2 class="text-2xl font-semibold text-gray-800 mb-6 text-center">Riwayat Pengajuan</h2>

    @forelse($suratSelesai as $surat)
    <div class="flex justify-between items-center bg-white p-4 border rounded-xl shadow-sm mb-3">
        <div>
            <p class="font-medium text-gray-800">{{ $surat->jenis_surat }}</p>
            <p class="text-sm text-gray-500">{{ $surat->created_at->format('d M Y, H:i') }}</p>
        </div>

        @if($surat->file_surat)
            <a href="{{ asset('storage/surat/' . $surat->file_surat) }}" 
               target="_blank"
               class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition">
               Unduh PDF
            </a>
        @else
            <button class="px-4 py-2 bg-gray-300 text-gray-600 text-sm rounded-lg cursor-not-allowed">
                Menunggu
            </button>
        @endif
    </div>
    @empty
        <p class="text-gray-500 text-center py-10">Belum ada surat yang selesai.</p>
    @endforelse
</div>
@endsection
