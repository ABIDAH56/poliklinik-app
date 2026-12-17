<x-layouts.app title="Riwayat Pendaftaran">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-slate-800">
            Riwayat Pendaftaran
        </h2>
    </div>

    {{-- Card --}}
    <div class="card bg-base-100 shadow-md rounded-2 border">
        <div class="card-body p-0">

            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">

                    {{-- Head --}}
                    <thead class="bg-slate-100 text-slate-500 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">Poli</th>
                            <th class="px-6 py-4">Dokter</th>
                            <th class="px-6 py-4">Jadwal</th>
                            <th class="px-6 py-4">Tanggal Daftar</th>
                            <th class="px-6 py-4">No Antrian</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    {{-- Body --}}
                    <tbody>
                        @forelse ($riwayat as $item)
                        <tr class="hover:bg-slate-50 transition">

                            <td class="px-6 py-4 text-slate-500">
                                {{ $loop->iteration }}
                            </td>

                            <td class="px-6 py-4">
                                {{ optional($item->jadwalPeriksa->dokter->poli)->nama_poli ?? '-' }}
                            </td>

                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $item->jadwalPeriksa->dokter->nama ?? '-' }}
                            </td>

                            <td class="px-6 py-4 text-slate-500">
                                {{ $item->jadwalPeriksa->hari }},
                                {{ substr($item->jadwalPeriksa->jam_mulai, 0, 5) }} - {{ substr($item->jadwalPeriksa->jam_selesai, 0, 5) }}
                            </td>

                            <td class="px-6 py-4 text-slate-500">
                                {{ $item->tgl_daftar_lokal->format('d/m/Y') }}
                            </td>

                            <td class="px-6 py-4 text-slate-500">
                                {{ $item->no_antrian }}
                            </td>

                            <td class="px-6 py-4">
                                @if ($item->periksas->isNotEmpty())
                                <span class="badge bg-green-100 text-green-700 border border-green-200 rounded-lg px-3 py-1 text-xs font-semibold">Sudah Diperiksa</span>
                                @else
                                <span class="badge bg-amber-100 text-amber-700 border border-amber-200 rounded-lg px-3 py-1 text-xs font-semibold">Menunggu</span>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-right">
                                @if ($item->periksas->isNotEmpty())
                                <a href="{{ route('pasien.riwayat.show', $item->id) }}"
                                    class="btn btn-sm bg-blue-500 hover:bg-blue-600 text-white border-none rounded-lg px-4">
                                    <i class="fas fa-eye"></i>
                                    Detail
                                </a>
                                @else
                                {{-- Detail baru tersedia setelah dokter menyimpan pemeriksaan --}}
                                <button type="button" disabled title="Detail tersedia setelah pemeriksaan selesai"
                                    class="btn btn-sm rounded-lg px-4">
                                    <i class="fas fa-eye"></i>
                                    Detail
                                </button>
                                @endif
                            </td>

                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-14 text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i class="fas fa-inbox text-3xl"></i>
                                    <span>Belum ada pendaftaran</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</x-layouts.app>
