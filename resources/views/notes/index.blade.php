@extends('layouts.app')

@section('title', 'Notes PKL')
@section('page-title', 'Notes PKL Bersama')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h2 class="text-lg font-bold text-nexora-text">Papan Catatan &amp; Info Tim PKL</h2>
            <p class="text-xs text-nexora-muted mt-0.5">Transparan untuk seluruh anggota · Catatan yang disematkan muncul di paling atas</p>
        </div>
        <a href="{{ route('notes.create') }}" class="nx-btn-primary py-2 px-3.5 text-xs">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Tambah Note</span>
        </a>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="nx-card p-4 sm:p-5 mb-6">
        <form method="GET" action="{{ route('notes.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Cari Catatan</label>
                <div class="relative">
                    <x-icon name="search" class="w-3.5 h-3.5 text-nexora-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text" name="search" value="{{ $filter['search'] ?? '' }}" placeholder="Cari judul atau isi catatan..." class="nx-input-sm pl-8.5">
                </div>
            </div>

            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-nexora-muted mb-1">Kategori</label>
                <x-custom-select
                    name="kategori"
                    :options="array_combine($daftarKategori, $daftarKategori)"
                    :selected="$filter['kategori'] ?? ''"
                    placeholder="Semua Kategori"
                    size="sm"
                />
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 nx-btn-primary py-2 text-xs">
                    <x-icon name="filter" class="w-3.5 h-3.5" />
                    <span>Filter</span>
                </button>
                <a href="{{ route('notes.index') }}" title="Reset" class="nx-btn-secondary py-2 px-3 text-xs">
                    <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                </a>
            </div>
        </form>
    </div>

    {{-- Daftar Notes --}}
    @if ($notes->isEmpty())
        <div class="nx-card py-14 px-4 text-center text-nexora-muted">
            <x-icon name="sticky-note" class="w-9 h-9 mx-auto mb-2.5 opacity-50" />
            <div class="text-sm font-semibold text-nexora-text mb-1">Belum ada catatan PKL</div>
            <div class="text-xs">
                {{ request()->query() ? 'Tidak ditemukan catatan yang sesuai dengan filter.' : 'Mulai buat catatan pertama untuk tim PKL.' }}
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach ($notes as $note)
                <article class="nx-card p-5 flex flex-col justify-between gap-4 {{ $note->is_pinned ? 'ring-2 ring-nexora-primary/40 bg-linear-to-b from-nexora-tint/35 to-nexora-surface' : '' }}">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($note->is_pinned)
                                    <span class="badge-status badge-soft-warning">
                                        <x-icon name="pin" class="w-3 h-3" />
                                        <span>Disematkan</span>
                                    </span>
                                @endif
                                @if ($note->kategori)
                                    <span class="badge-status {{ \App\Models\Note::kategoriBadgeClass($note->kategori) }}">
                                        {{ $note->kategori }}
                                    </span>
                                @endif
                            </div>

                            @if (auth()->user()->can('pin', $note) || auth()->user()->can('update', $note) || auth()->user()->can('delete', $note))
                                <div class="inline-flex items-center gap-1 shrink-0">
                                    @can('pin', $note)
                                        <form action="{{ route('notes.pin', $note) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                title="{{ $note->is_pinned ? 'Lepas Semat' : 'Sematkan' }}"
                                                class="rounded-lg border p-1.5 transition-colors cursor-pointer {{ $note->is_pinned ? 'border-nexora-primary/40 bg-nexora-tint text-nexora-primary' : 'border-nexora-border text-nexora-muted hover:text-nexora-primary hover:bg-nexora-tint/60' }}"
                                            >
                                                <x-icon name="pin" class="w-3.5 h-3.5" />
                                            </button>
                                        </form>
                                    @endcan

                                    @can('update', $note)
                                        <a href="{{ route('notes.edit', $note) }}" title="Edit" class="rounded-lg border border-nexora-border p-1.5 text-nexora-muted hover:text-nexora-primary hover:bg-nexora-tint/60 transition-colors">
                                            <x-icon name="pencil" class="w-3.5 h-3.5" />
                                        </a>
                                    @endcan

                                    @can('delete', $note)
                                        <button
                                            type="button"
                                            title="Hapus"
                                            @click="$dispatch('open-modal', {
                                                name: 'modal-confirm-delete',
                                                action: @js(route('notes.destroy', $note)),
                                                message: @js('Yakin ingin menghapus catatan "' . $note->judul . '"?')
                                            })"
                                            class="rounded-lg border border-nexora-border p-1.5 text-nexora-muted hover:text-[#9A3B48] dark:hover:text-[#F09EA9] hover:bg-[#F8E4E6]/60 dark:hover:bg-[#3A2026] transition-colors cursor-pointer"
                                        >
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                        </button>
                                    @endcan
                                </div>
                            @endif
                        </div>

                        <h3 class="text-base font-bold text-nexora-text leading-snug">{{ $note->judul }}</h3>

                        <p class="text-sm text-nexora-muted whitespace-pre-line leading-relaxed">{{ $note->isi }}</p>

                        @if ($note->foto)
                            <button
                                type="button"
                                @click="$dispatch('open-modal', {
                                    name: 'modal-lightbox-note',
                                    url: @js($note->fotoUrl()),
                                    title: @js($note->judul),
                                    subtitle: @js($note->user->name . ' · ' . $note->created_at->translatedFormat('d F Y H:i') . ' WIB')
                                })"
                                class="block w-full overflow-hidden rounded-xl border border-nexora-border group cursor-pointer"
                            >
                                <img
                                    src="{{ $note->fotoUrl() }}"
                                    alt="{{ $note->judul }}"
                                    class="w-full h-44 object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                >
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-2.5 pt-3 border-t border-nexora-border/70">
                        <span class="w-8 h-8 rounded-full bg-nexora-tint text-nexora-primary font-bold text-xs flex items-center justify-center overflow-hidden ring-1 ring-nexora-border shrink-0">
                            @if ($note->user->avatar)
                                <img src="{{ $note->user->avatar }}" alt="{{ $note->user->name }}" referrerpolicy="no-referrer" class="w-full h-full object-cover">
                            @else
                                {{ $note->user->inisial() }}
                            @endif
                        </span>
                        <div class="min-w-0 leading-tight">
                            <div class="text-xs font-semibold text-nexora-text truncate">{{ $note->user->name }}</div>
                            <div class="text-[11px] text-nexora-muted mt-0.5">{{ $note->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($notes->hasPages())
            <div class="mt-6">
                {{ $notes->links() }}
            </div>
        @endif
    @endif

    {{-- Modal Lightbox Foto Note --}}
    <x-modal name="modal-lightbox-note" title="Lampiran Note" maxWidth="2xl">
        <div class="rounded-xl border border-nexora-border bg-nexora-surface-alt p-2 flex items-center justify-center">
            <img :src="payload.url || ''" alt="Foto Note" class="max-h-[70vh] w-auto rounded-lg object-contain">
        </div>
    </x-modal>
@endsection
