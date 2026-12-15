@php
    $isEdit = $mode === 'edit';
    $prefix = $isEdit ? 'edit' : 'create';
@endphp

<div id="{{ $prefix }}Modal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto animate-fade-in">
        <div class="px-6 py-4 border-b border-siakad-light dark:border-gray-700">
            <h3 class="text-lg font-semibold text-siakad-dark dark:text-white">{{ $isEdit ? 'Edit' : 'Tambah' }} Kurikulum</h3>
        </div>
        <form id="{{ $isEdit ? 'editForm' : '' }}" action="{{ $isEdit ? '#' : route('admin.kurikulum.store') }}" method="POST">
            @csrf
            @if($isEdit)
            @method('PUT')
            @endif

            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Program Studi</label>
                    <select name="prodi_id" id="{{ $prefix }}ProdiSelect" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                        <option value="">Pilih Program Studi</option>
                        @foreach($prodiList as $prodi)
                        <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Kode Kurikulum</label>
                        <input type="text" name="kode" id="{{ $isEdit ? 'editKode' : '' }}" class="input-saas w-full px-4 py-2.5 text-sm font-mono dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Contoh: TI-2026" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Nama Kurikulum</label>
                        <input type="text" name="nama" id="{{ $isEdit ? 'editNama' : '' }}" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Contoh: Kurikulum OBE 2026" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Tahun Mulai</label>
                        <input type="number" name="tahun_mulai" id="{{ $isEdit ? 'editTahunMulai' : '' }}" min="1900" max="2100" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="2026">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Tahun Selesai</label>
                        <input type="number" name="tahun_selesai" id="{{ $isEdit ? 'editTahunSelesai' : '' }}" min="1900" max="2100" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Kosongkan jika aktif">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Status</label>
                        <select name="status" id="{{ $isEdit ? 'editStatus' : '' }}" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-siakad-dark dark:text-gray-300 mb-2">Keterangan</label>
                    <textarea name="keterangan" id="{{ $isEdit ? 'editKeterangan' : '' }}" rows="3" class="input-saas w-full px-4 py-2.5 text-sm dark:bg-gray-900 dark:border-gray-700 dark:text-white" placeholder="Catatan singkat kurikulum"></textarea>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-siakad-light dark:border-gray-700 flex items-center justify-end gap-3">
                <button type="button" onclick="document.getElementById('{{ $prefix }}Modal').classList.add('hidden')" class="btn-ghost-saas px-4 py-2 rounded-lg text-sm font-medium dark:text-white">Batal</button>
                <button type="submit" class="btn-primary-saas px-4 py-2 rounded-lg text-sm font-medium">Simpan</button>
            </div>
        </form>
    </div>
</div>
