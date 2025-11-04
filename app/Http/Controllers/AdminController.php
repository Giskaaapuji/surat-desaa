<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Surat;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminController extends Controller
{
    // ==============================
    // 🏠 DASHBOARD
    // ==============================
    public function index()
    {
        $totalSurat = Surat::count();
        $disetujui = Surat::where('status', 'disetujui')->count();
        $diproses = Surat::where('status', 'diproses')->count();
        $menunggu = Surat::where('status', 'menunggu')->count();
        $selesai = Surat::where('status', 'selesai')->count();

        return view('admin.dashboard', compact('totalSurat', 'disetujui', 'diproses', 'menunggu', 'selesai'));
    }
// ==============================
// 📮 PERMOHONAN MASUK
// ==============================
public function permohonan()
{
    $surats = Surat::orderByDesc('created_at')->get();

    $total = $surats->count();
    $menunggu = $surats->where('status', 'Menunggu')->count();
    $proses = $surats->where('status', 'Diproses')->count();
    $selesai = $surats->where('status', 'Selesai')->count();

    return view('admin.permohonan', compact('surats', 'total', 'menunggu', 'proses', 'selesai'));
}

    // ==============================
    // 📋 DATA SURAT
    // ==============================
    public function datasurat()
    {
        $surats = Surat::orderBy('created_at', 'desc')->get();
        return view('admin.data-surat.surat', compact('surats'));
    }

    public function detailSurat($id)
    {
        $surat = Surat::findOrFail($id);
        return view('admin.data-surat.detail', compact('surat'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string'
        ]);

        $surat = Surat::findOrFail($id);
        $surat->status = $request->status;
        $surat->save();

        return redirect()->back()->with('success', 'Status surat berhasil diperbarui!');
    }

    // ==============================
    // ✍️ TANDA TANGAN DIGITAL
    // ==============================
    public function ttddigital()
    {
        $surat = Surat::where('status', 'diproses')->orderBy('created_at', 'desc')->get();
        return view('admin.ttddigital', compact('surat'));
    }

    public function uploadTtdDigital(Request $request)
    {
        $request->validate([
            'surat_id' => 'required|exists:surats,id',
            'ttd_file' => 'required|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        $surat = Surat::findOrFail($request->surat_id);

        // Hapus file lama jika ada
        if ($surat->ttd_path && Storage::disk('public')->exists($surat->ttd_path)) {
            Storage::disk('public')->delete($surat->ttd_path);
        }

        // Simpan file baru
        $path = $request->file('ttd_file')->store('ttd_digital', 'public');

        // Update surat: simpan path dan ubah status
        $surat->update([
            'ttd_path' => $path,
            'status' => 'ttd_digital_uploaded',
        ]);

        // Generate preview HTML surat
        $preview = view('admin.ttd-konfirmasi', compact('surat'))->render();

        return view('admin.ttd-konfirmasi', compact('surat', 'preview'))
            ->with('success', 'TTD berhasil diunggah. Silakan konfirmasi surat.');
    }

   public function simpanTandaTangan(Request $request, $id)
{
    $surat = Surat::findOrFail($id);

    // ubah status jadi selesai agar masuk riwayat warga
    $surat->status = 'selesai';
    $surat->save();

    // generate file PDF surat
    $pdf = Pdf::loadView('pdf.surat-template', compact('surat'));
    $fileName = 'surat_' . $surat->id . '.pdf';
    Storage::disk('public')->put('surat/' . $fileName, $pdf->output());

    // simpan nama file ke database
    $surat->update(['file_surat' => $fileName]);

    return redirect()->route('admin.datasurat')
        ->with('success', 'Surat berhasil ditandatangani dan dipindahkan ke Data Surat!');
}


    // ==============================
    // 👤 PROFIL ADMIN
    // ==============================
    public function profil()
    {
        $admin = auth()->user();
        return view('admin.profil', compact('admin'));
    }
}
