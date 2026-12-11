<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Logbook;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LogbookController extends Controller
{
    /**
     * Daftar logbook seluruh anggota (transparan) dengan pencarian & filter lengkap.
     */
    public function index(Request $request): View
    {
        $filter = $this->validatedFilter($request);

        $logbooks = $this->filteredQuery($filter)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('logbooks.index', [
            'logbooks' => $logbooks,
            'filter' => $filter,
            'daftarAnggota' => User::aktif()->orderBy('name')->get(['id', 'name']),
            'daftarPeriode' => config('pkl.periode'),
            'bidang' => Bidang::default(),
        ]);
    }

    /**
     * Halaman cetak laporan logbook sesuai filter aktif.
     */
    public function cetak(Request $request): View
    {
        $filter = $this->validatedFilter($request);

        $logbooks = $this->filteredQuery($filter)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $anggota = ! empty($filter['user_id']) ? User::find($filter['user_id']) : null;

        return view('logbooks.cetak', [
            'logbooks' => $logbooks,
            'filter' => $filter,
            'anggota' => $anggota,
            'bidang' => Bidang::default(),
            'tampilkanFoto' => $request->boolean('tampilkan_foto', true),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Logbook::class);

        return view('logbooks.create', [
            'anggota' => $request->user(),
            'bidang' => Bidang::default(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Logbook::class);

        $data = $this->validated($request);

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('logbooks', 'public')
            : null;

        $logbook = new Logbook([
            'tanggal' => $data['tanggal'],
            'bidang_id' => Bidang::default()->id,
            'judul_kegiatan' => $data['judul_kegiatan'],
            'deskripsi_kegiatan' => $data['deskripsi_kegiatan'],
            'foto' => $fotoPath,
            'status' => $data['status'],
        ]);
        $logbook->user_id = $request->user()->id;
        $logbook->save();

        return redirect()->route('logbooks.index')
            ->with('success', 'Kegiatan berhasil ditambahkan ke logbook.');
    }

    public function show(Logbook $logbook): RedirectResponse
    {
        return redirect()->route('logbooks.edit', $logbook);
    }

    public function edit(Logbook $logbook): View
    {
        Gate::authorize('update', $logbook);

        return view('logbooks.edit', [
            'logbook' => $logbook->load('user'),
            'anggota' => $logbook->user,
            'bidang' => Bidang::default(),
        ]);
    }

    public function update(Request $request, Logbook $logbook): RedirectResponse
    {
        Gate::authorize('update', $logbook);

        $data = $this->validated($request, includeRemoveFoto: true);

        $atribut = [
            'tanggal' => $data['tanggal'],
            'bidang_id' => Bidang::default()->id,
            'judul_kegiatan' => $data['judul_kegiatan'],
            'deskripsi_kegiatan' => $data['deskripsi_kegiatan'],
            'status' => $data['status'],
        ];

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('logbooks', 'public');

            if ($logbook->foto) {
                Storage::disk('public')->delete($logbook->foto);
            }

            $atribut['foto'] = $fotoBaru;
        } elseif ($request->boolean('hapus_foto') && $logbook->foto) {
            Storage::disk('public')->delete($logbook->foto);
            $atribut['foto'] = null;
        }

        $logbook->update($atribut);

        return redirect()->route('logbooks.index')
            ->with('success', 'Data kegiatan berhasil diperbarui.');
    }

    public function destroy(Logbook $logbook): RedirectResponse
    {
        Gate::authorize('delete', $logbook);

        $logbook->delete();

        return redirect()->route('logbooks.index')
            ->with('success', 'Data kegiatan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $includeRemoveFoto = false): array
    {
        $rules = [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'judul_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi_kegiatan' => ['required', 'string', 'max:5000'],
            'status' => ['required', 'in:Proses,Selesai'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ];

        if ($includeRemoveFoto) {
            $rules['hapus_foto'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules);
    }

    /**
     * @return array{search?: string|null, user_id?: int|string|null, tanggal?: string|null, periode?: string|null}
     */
    private function validatedFilter(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date'],
            'periode' => ['nullable', Rule::in(array_keys(config('pkl.periode')))],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return Builder<Logbook>
     */
    private function filteredQuery(array $filter): Builder
    {
        return Logbook::with(['bidang', 'user'])
            ->when(! empty($filter['search']), function (Builder $q) use ($filter) {
                $q->where(function (Builder $q) use ($filter) {
                    $q->where('judul_kegiatan', 'like', "%{$filter['search']}%")
                        ->orWhere('deskripsi_kegiatan', 'like', "%{$filter['search']}%");
                });
            })
            ->when(! empty($filter['user_id']), fn (Builder $q) => $q->where('user_id', $filter['user_id']))
            ->when(! empty($filter['tanggal']), fn (Builder $q) => $q->whereDate('tanggal', $filter['tanggal']))
            ->when(! empty($filter['periode']), function (Builder $q) use ($filter) {
                [$tahun, $bulan] = explode('-', $filter['periode']);
                $q->whereYear('tanggal', (int) $tahun)->whereMonth('tanggal', (int) $bulan);
            });
    }
}
