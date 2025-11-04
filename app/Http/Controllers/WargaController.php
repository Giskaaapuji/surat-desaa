<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Surat;
use Illuminate\Support\Facades\Auth;

class WargaController extends Controller
{
    // ==========================
    // DASHBOARD
    // ==========================
    public function index()
    {
        $suratMasuk = Surat::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        $statistik = [
            'total' => $suratMasuk->count(),
            'menunggu' => $suratMasuk->where('status', 'Menunggu')->count(),
            'diproses' => $suratMasuk->where('status', 'Diproses')->count(),
            'selesai' => $suratMasuk->where('status', 'Selesai')->count(),
        ];

        return view('warga.dashboard', compact('suratMasuk', 'statistik'));
    }

    // ==========================
    // SURAT MASUK
    // ==========================
    public function suratMasuk()
    {
        $suratMasuk = Surat::where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('warga.surat-masuk', compact('suratMasuk'));
    }

    // ==========================
    // PILIH JENIS SURAT
    // ==========================
    public function pilihJenisSurat()
    {
        $jenisSurat = [
            ['nama' => 'Surat Keterangan Domisili', 'icon' => 'fa-home', 'slug' => 'domisili', 'deskripsi' => 'Keterangan tempat tinggal'],
            ['nama' => 'Surat Keterangan Usaha', 'icon' => 'fa-briefcase', 'slug' => 'usaha', 'deskripsi' => 'Keterangan memiliki usaha'],
            ['nama' => 'Surat Pengantar KTP', 'icon' => 'fa-id-card', 'slug' => 'ktp', 'deskripsi' => 'Pengantar pembuatan KTP'],
            ['nama' => 'Surat Keterangan Tidak Mampu', 'icon' => 'fa-hand-holding-heart', 'slug' => 'sktm', 'deskripsi' => 'Keterangan tidak mampu'],
        ];

        return view('warga.pilih-jenis-surat', compact('jenisSurat'));
    }

    // ==========================
    // FORM PENGAJUAN SURAT
    // ==========================
   public function buatSurat($jenis)
{
    $map = [
        'domisili' => 'Surat Keterangan Domisili',
        'usaha' => 'Surat Keterangan Usaha',
        'ktp' => 'Surat Pengantar KTP',
        'sktm' => 'Surat Keterangan Tidak Mampu',
    ];

    if (!isset($map[$jenis])) {
        return redirect()->route('warga.pilih-jenis-surat')->with('error', 'Jenis surat tidak valid!');
    }

    return view('warga.form-pengajuan', [
        'jenis' => $jenis,
        'jenisSurat' => $map[$jenis],
        'user' => Auth::user(),
    ]);
}

    // ==========================
    // SIMPAN PENGAJUAN SURAT
    // ==========================
    public function storeSurat(Request $request)
    {
        $validated = $request->validate([
            'jenis_surat' => 'required|string',
            'nama_pemohon' => 'required|string|max:255',
            'nik_pemohon' => 'required|string|max:20',
            'tempat_lahir' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'pekerjaan' => 'nullable|string|max:255',
            'alamat' => 'nullable|string',
            'keperluan' => 'required|string',
            'file_ktp' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'file_kk' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'file_surat_pernyataan' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'file_foto_rumah' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        foreach (['file_ktp', 'file_kk', 'file_surat_pernyataan', 'file_foto_rumah'] as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('uploads/surat', 'public');
            }
        }

        $validated['user_id'] = Auth::id();
        $validated['status'] = 'diproses';
        $validated['judul'] = $validated['jenis_surat'];
        $validated['tanggal_pengajuan'] = now();

        Surat::create($validated);

        return redirect()->route('warga.dashboard')->with('success', 'Pengajuan surat berhasil dikirim! Menunggu verifikasi admin.');
    }

    // ==========================
    // HALAMAN TAMBAHAN
    // ==========================
    public function status()
    {
        $surat = Surat::where('user_id', Auth::id())->latest()->get();
        return view('warga.status', compact('surat'));
    }

   public function riwayat()
{
    $suratSelesai = Surat::where('user_id', auth()->id())
        ->where('status', 'Selesai') // perhatikan kapitalnya sesuai data DB
        ->get();

    return view('warga.riwayat', compact('suratSelesai'));
}


    public function profil()
    {
        $user = Auth::user();
        return view('warga.profil', compact('user'));
    }

    public function pengaturan()
    {
        return view('warga.pengaturan');
    }
}
