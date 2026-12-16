<?php

namespace App\Http\Controllers;

use App\Models\LmsKonten;
use App\Models\LmsTopik;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * LMS terbuka: materi per mata kuliah yang bisa dibuka semua pengguna yang login,
 * tidak terikat kelas/KRS.
 *
 * Mengisi: superadmin/admin/BAAK (semua MK), kaprodi & dosen (MK di prodinya).
 * Mengubah/menghapus: dosen hanya isi buatannya sendiri; kaprodi semua isi di prodinya.
 */
class ElearningController extends Controller
{
    private const ROLES_ADMIN = ['superadmin', 'admin', 'baak'];

    private const MAX_FILE_KB = 51200; // batas aplikasi 50 MB; batas efektif = min(ini, upload/post PHP server)

    private const FILE_MIMES = 'pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,jpg,jpeg,png,mp4';

    public function index(Request $request): View
    {
        $this->ensureCanView($request->user());

        $query = MataKuliah::query()
            ->with('prodi')
            ->withCount(['lmsTopik', 'lmsKonten'])
            ->orderBy('semester')
            ->orderBy('nama_mk');

        if ($request->filled('prodi_id')) {
            $query->where('prodi_id', $request->integer('prodi_id'));
        }
        if ($request->filled('semester')) {
            $query->where('semester', $request->integer('semester'));
        }
        if ($request->filled('q')) {
            $q = $request->string('q')->trim()->toString();
            $query->where(fn ($w) => $w->where('nama_mk', 'like', "%{$q}%")->orWhere('kode_mk', 'like', "%{$q}%"));
        }
        if ($request->boolean('ada_materi')) {
            $query->has('lmsKonten');
        }

        $mataKuliah = $query->paginate(24)->withQueryString();
        $prodiList = Prodi::orderBy('nama')->get();
        $semesterList = MataKuliah::query()->distinct()->orderBy('semester')->pluck('semester');

        return view('elearning.index', compact('mataKuliah', 'prodiList', 'semesterList'));
    }

    public function show(Request $request, MataKuliah $mataKuliah): View
    {
        $user = $request->user();
        $this->ensureCanView($user);

        $mataKuliah->load('prodi');
        $topik = LmsTopik::where('mata_kuliah_id', $mataKuliah->id)
            ->with(['konten.pembuat', 'pembuat'])
            ->orderByRaw('pertemuan_ke IS NULL')
            ->orderBy('pertemuan_ke')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
        $materiLengkap = LmsKonten::where('mata_kuliah_id', $mataKuliah->id)
            ->whereNull('topik_id')
            ->with('pembuat')
            ->orderBy('urutan')->orderBy('id')
            ->get();

        $bisaMengisi = $this->canContribute($user, $mataKuliah);
        $maxUploadMb = (int) floor(self::maxUploadKb() / 1024);
        $nextPertemuan = (int) $topik->max('pertemuan_ke') + 1;
        // Satu pertemuan bisa berisi beberapa topik; topik tanpa nomor = "Topik Umum".
        $pertemuan = $topik->groupBy(fn ($t) => $t->pertemuan_ke ?? 0);
        $pertemuan = $pertemuan->sortKeysUsing(fn ($a, $b) => ($a === 0) <=> ($b === 0) ?: $a <=> $b);

        return view('elearning.show', [
            'mataKuliah' => $mataKuliah,
            'topik' => $topik,
            'pertemuan' => $pertemuan,
            'materiLengkap' => $materiLengkap,
            'bisaMengisi' => $bisaMengisi,
            'nextPertemuan' => $nextPertemuan,
            'canEdit' => fn ($item) => $this->canModify($user, $mataKuliah, $item),
            'maxUploadMb' => $maxUploadMb,
        ]);
    }

    private function adaMateriLengkap(MataKuliah $mataKuliah): bool
    {
        return LmsKonten::where('mata_kuliah_id', $mataKuliah->id)->whereNull('topik_id')->exists();
    }

    /** Pertemuan yang dibuka lagi setelah simpan (null = materi lengkap, semua tertutup). */
    private function bukaUntuk(LmsKonten $konten): ?int
    {
        return $konten->topik_id ? (int) (LmsTopik::whereKey($konten->topik_id)->value('pertemuan_ke') ?? 0) : null;
    }

    // ---------- Topik / pertemuan ----------

    public function storeTopik(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $this->ensureCanContribute($request->user(), $mataKuliah);
        $data = $this->validateTopik($request);

        LmsTopik::create($data + [
            'mata_kuliah_id' => $mataKuliah->id,
            'urutan' => (int) LmsTopik::where('mata_kuliah_id', $mataKuliah->id)->max('urutan') + 1,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pertemuan/topik berhasil ditambahkan.')->with('buka', $data['pertemuan_ke'] ?? 0);
    }

    public function updateTopik(Request $request, MataKuliah $mataKuliah, LmsTopik $topik): RedirectResponse
    {
        $this->ensureBelongs($topik->mata_kuliah_id, $mataKuliah);
        $this->ensureCanModify($request->user(), $mataKuliah, $topik);

        $topik->update($this->validateTopik($request));

        return back()->with('success', 'Pertemuan/topik berhasil diperbarui.')->with('buka', $topik->pertemuan_ke ?? 0);
    }

    public function destroyTopik(Request $request, MataKuliah $mataKuliah, LmsTopik $topik): RedirectResponse
    {
        $this->ensureBelongs($topik->mata_kuliah_id, $mataKuliah);
        $this->ensureCanModify($request->user(), $mataKuliah, $topik);

        DB::transaction(function () use ($topik) {
            // Hapus satu per satu agar file ikut terhapus dari storage.
            $topik->konten()->get()->each->delete();
            $topik->delete();
        });

        return back()->with('success', 'Pertemuan/topik beserta isinya berhasil dihapus.');
    }

    // ---------- Konten ----------

    public function storeKonten(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanContribute($user, $mataKuliah);
        if (!$request->filled('topik_id') && $this->adaMateriLengkap($mataKuliah)) {
            return back()->withInput()->withErrors(['topik_id' => 'Materi Lengkap hanya boleh satu. Ubah materi yang ada, atau letakkan materi baru di sebuah topik.']);
        }

        $data = $request->validate([
            'topik_id' => ['nullable', Rule::exists('lms_topik', 'id')->where('mata_kuliah_id', $mataKuliah->id)],
            'tipe' => ['required', Rule::in(['pdf', 'file', 'link', 'teks'])],
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['nullable', 'string', 'max:500000', 'required_if:tipe,teks'],
            'url' => ['nullable', 'url', 'max:1000', 'required_if:tipe,link'],
            'berkas' => [
                'nullable', 'file', 'max:'.self::maxUploadKb(), 'required_if:tipe,pdf', 'required_if:tipe,file',
                $request->input('tipe') === 'pdf' ? 'mimes:pdf' : 'mimes:'.self::FILE_MIMES,
            ],
        ], [
            'berkas.required_if' => 'File wajib diunggah.',
            'berkas.mimes' => 'Jenis file tidak didukung.',
            'berkas.max' => 'Ukuran file maksimal '.floor(self::maxUploadKb() / 1024).' MB.',
            'berkas.uploaded' => 'File gagal diunggah, kemungkinan melebihi batas '.floor(self::maxUploadKb() / 1024).' MB.',
            'url.required_if' => 'Link wajib diisi.',
            'url.url' => 'Link tidak valid (awali dengan https://).',
            'isi.required_if' => 'Isi teks wajib diisi.',
        ]);
        $data['isi'] = RichText::clean($data['isi'] ?? null);
        if ($data['tipe'] === 'teks' && $data['isi'] === null) {
            return back()->withInput()->withErrors(['isi' => 'Isi teks wajib diisi.']);
        }

        $konten = new LmsKonten([
            'mata_kuliah_id' => $mataKuliah->id,
            'topik_id' => $data['topik_id'] ?? null,
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'isi' => $data['isi'] ?? null,
            'url' => $data['tipe'] === 'link' ? $data['url'] : null,
            'urutan' => (int) LmsKonten::where('mata_kuliah_id', $mataKuliah->id)
                ->where('topik_id', $data['topik_id'] ?? null)->max('urutan') + 1,
            'created_by' => $user->id,
        ]);

        if (in_array($data['tipe'], ['pdf', 'file'], true) && $request->hasFile('berkas')) {
            $file = $request->file('berkas');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $konten->file_path = $file->storeAs(
                'lms/'.$mataKuliah->id,
                now()->format('YmdHis').'-'.Str::random(16).'.'.$ext,
                LmsKonten::DISK
            );
            $konten->file_name = Str::limit($file->getClientOriginalName(), 250, '');
            $konten->file_size = $file->getSize();
            $konten->mime = $file->getMimeType();
        }

        $konten->save();

        return back()->with('success', 'Materi berhasil ditambahkan.')->with('buka', $this->bukaUntuk($konten));
    }

    public function updateKonten(Request $request, MataKuliah $mataKuliah, LmsKonten $konten): RedirectResponse
    {
        $this->ensureBelongs($konten->mata_kuliah_id, $mataKuliah);
        $this->ensureCanModify($request->user(), $mataKuliah, $konten);

        $data = $request->validate([
            'topik_id' => ['nullable', Rule::exists('lms_topik', 'id')->where('mata_kuliah_id', $mataKuliah->id)],
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['nullable', 'string', 'max:500000'],
            'url' => [$konten->tipe === 'link' ? 'required' : 'nullable', 'url', 'max:1000'],
        ]);
        $data['isi'] = RichText::clean($data['isi'] ?? null);
        if ($konten->tipe === 'teks' && $data['isi'] === null) {
            return back()->withErrors(['isi' => 'Isi teks wajib diisi.']);
        }
        if (empty($data['topik_id']) && $konten->topik_id && $this->adaMateriLengkap($mataKuliah)) {
            return back()->withErrors(['topik_id' => 'Materi Lengkap hanya boleh satu.']);
        }

        $konten->update([
            'topik_id' => $data['topik_id'] ?? null,
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'url' => $konten->tipe === 'link' ? $data['url'] : $konten->url,
        ]);

        return back()->with('success', 'Materi berhasil diperbarui.')->with('buka', $this->bukaUntuk($konten->fresh()));
    }

    public function destroyKonten(Request $request, MataKuliah $mataKuliah, LmsKonten $konten): RedirectResponse
    {
        $this->ensureBelongs($konten->mata_kuliah_id, $mataKuliah);
        $this->ensureCanModify($request->user(), $mataKuliah, $konten);

        $konten->delete();

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    /** Buka (PDF tampil di browser) atau unduh file materi. */
    public function file(Request $request, MataKuliah $mataKuliah, LmsKonten $konten): StreamedResponse
    {
        $this->ensureCanView($request->user());
        $this->ensureBelongs($konten->mata_kuliah_id, $mataKuliah);
        abort_unless($konten->file_path && Storage::disk(LmsKonten::DISK)->exists($konten->file_path), 404);

        $headers = ['Content-Type' => $konten->mime ?: 'application/octet-stream'];
        $disposition = ($konten->isPdf() && ! $request->boolean('unduh')) ? 'inline' : 'attachment';

        return Storage::disk(LmsKonten::DISK)->response($konten->file_path, $konten->file_name, $headers, $disposition);
    }

    /** Batas upload efektif (KB): terkecil dari batas aplikasi dan batas PHP server. */
    public static function maxUploadKb(): int
    {
        $toKb = function (string $v): int {
            $v = trim($v);
            $n = (float) $v;

            return (int) match (strtolower(substr($v, -1))) {
                'g' => $n * 1048576,
                'm' => $n * 1024,
                'k' => $n,
                default => $n / 1024,
            };
        };
        $limits = array_filter([
            self::MAX_FILE_KB,
            $toKb((string) ini_get('upload_max_filesize')),
            $toKb((string) ini_get('post_max_size')),
        ], fn ($v) => $v > 0);

        return (int) min($limits);
    }

    // ---------- Aturan akses ----------

    private function ensureCanView(User $user): void
    {
        abort_if($user->effectiveRole() === 'pmb', 403, 'Halaman ini untuk sivitas akademika.');
    }

    private function canContribute(User $user, MataKuliah $mataKuliah): bool
    {
        $role = $user->effectiveRole();
        if (in_array($role, self::ROLES_ADMIN, true)) {
            return true;
        }
        if (in_array($role, ['kaprodi', 'dosen'], true)) {
            $prodiId = $user->dosen?->prodi_id;

            return $prodiId && (int) $prodiId === (int) $mataKuliah->prodi_id;
        }

        return false;
    }

    private function canModify(User $user, MataKuliah $mataKuliah, LmsTopik|LmsKonten $item): bool
    {
        if (! $this->canContribute($user, $mataKuliah)) {
            return false;
        }

        // Dosen hanya boleh mengubah isi buatannya sendiri.
        return $user->effectiveRole() !== 'dosen' || (int) $item->created_by === (int) $user->id;
    }

    private function ensureCanContribute(User $user, MataKuliah $mataKuliah): void
    {
        abort_unless($this->canContribute($user, $mataKuliah), 403, 'Anda tidak dapat mengisi materi mata kuliah ini.');
    }

    private function ensureCanModify(User $user, MataKuliah $mataKuliah, LmsTopik|LmsKonten $item): void
    {
        abort_unless($this->canModify($user, $mataKuliah, $item), 403, 'Anda tidak dapat mengubah materi ini.');
    }

    private function ensureBelongs(int $mataKuliahId, MataKuliah $mataKuliah): void
    {
        abort_unless($mataKuliahId === (int) $mataKuliah->id, 404);
    }

    private function validateTopik(Request $request): array
    {
        $data = $request->validate([
            'pertemuan_ke' => ['nullable', 'integer', 'min:1', 'max:32'],
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['nullable', 'string', 'max:500000'],
        ], [
            'judul.required' => 'Judul topik wajib diisi.',
            'isi.max' => 'Isi topik terlalu panjang.',
        ]);
        $data['isi'] = RichText::clean($data['isi'] ?? null);

        return $data;
    }
}
