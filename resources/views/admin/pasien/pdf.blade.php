<x-layouts.pdf title="Data Pasien" :dicetak="$dicetak" :jumlah="$pasiens->count()">
    <table class="data">
        <thead>
            <tr>
                <th style="width: 4%">No</th>
                <th style="width: 11%">No. RM</th>
                <th style="width: 18%">Nama Pasien</th>
                <th style="width: 18%">Email</th>
                <th style="width: 13%">No. KTP</th>
                <th style="width: 11%">No. HP</th>
                <th style="width: 25%">Alamat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pasiens as $pasien)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $pasien->no_rm ?? '-' }}</td>
                <td>{{ $pasien->nama }}</td>
                <td>{{ $pasien->email }}</td>
                <td>{{ $pasien->no_ktp ?? '-' }}</td>
                <td>{{ $pasien->no_hp ?? '-' }}</td>
                <td>{{ $pasien->alamat ?? '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="kosong">Belum ada data pasien</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</x-layouts.pdf>
