<x-layouts.pdf title="Data Obat" :dicetak="$dicetak" :jumlah="$obats->count()">
    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%">No</th>
                <th style="width: 33%">Nama Obat</th>
                <th style="width: 13%">Kemasan</th>
                <th style="width: 15%" class="kanan">Harga</th>
                <th style="width: 8%" class="kanan">Stok</th>
                <th style="width: 12%">Status Stok</th>
                <th style="width: 14%" class="kanan">Dipakai di Resep</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($obats as $obat)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $obat->nama_obat }}</td>
                <td>{{ $obat->kemasan ?? '-' }}</td>
                <td class="kanan">Rp {{ number_format($obat->harga, 0, ',', '.') }}</td>
                <td class="kanan">{{ $obat->stok }}</td>
                <td>{{ \App\Exports\ObatExport::statusStok($obat) }}</td>
                <td class="kanan">{{ $obat->detail_periksas_count }} kali</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="kosong">Belum ada data obat</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.pdf>
