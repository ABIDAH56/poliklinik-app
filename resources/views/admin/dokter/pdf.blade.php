<x-layouts.pdf title="Data Dokter" :dicetak="$dicetak" :jumlah="$dokters->count()">
    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%">No</th>
                <th style="width: 18%">Nama Dokter</th>
                <th style="width: 18%">Email</th>
                <th style="width: 13%">No. KTP</th>
                <th style="width: 11%">No. HP</th>
                <th style="width: 22%">Alamat</th>
                <th style="width: 14%">Poli</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dokters as $dokter)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $dokter->nama }}</td>
                <td>{{ $dokter->email }}</td>
                <td>{{ $dokter->no_ktp ?? '-' }}</td>
                <td>{{ $dokter->no_hp ?? '-' }}</td>
                <td>{{ $dokter->alamat ?? '-' }}</td>
                <td>{{ $dokter->poli->nama_poli ?? 'Belum Dipilih' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="kosong">Belum ada data dokter</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.pdf>
