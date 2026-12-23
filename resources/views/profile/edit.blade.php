<x-layouts.app title="Profile">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <h2 class="text-2xl font-bold text-slate-800">
            Profile
        </h2>
    </div>

    {{-- Informasi Akun --}}
    <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200 mb-6">
        <div class="card-body p-8">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Informasi Akun</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-sm font-semibold text-slate-700 mb-1">Nama</p>
                    <p class="text-slate-600">{{ $user->nama }}</p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-slate-700 mb-1">Email</p>
                    <p class="text-slate-600">{{ $user->email }}</p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-slate-700 mb-1">Role</p>
                    <p class="text-slate-600">{{ ucfirst($user->role) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Ganti Password --}}
    <div class="card bg-base-100 shadow-md rounded-2xl border border-slate-200">
        <div class="card-body p-8">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Ganti Password</h3>

            @if($errors->any())
            <div class="alert alert-error mb-6">
                Password gagal diubah. Periksa isian di bawah.
            </div>
            @endif

            <form action="{{ route('profile.password.update') }}" method="POST">
                @csrf
                @method('PUT')

                {{-- Password Lama --}}
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Password Lama <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="current_password" autocomplete="current-password"
                        placeholder="Masukkan password lama..."
                        class="w-full border-2 rounded-lg p-2
                                  focus:border-primary focus:outline-none
                                  @error('current_password') border-red-500 @enderror" required>
                    @error('current_password')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password Baru --}}
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Password Baru <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password" autocomplete="new-password"
                        placeholder="Minimal 8 karakter..."
                        class="w-full border-2 rounded-lg p-2
                                  focus:border-primary focus:outline-none
                                  @error('password') border-red-500 @enderror" required>
                    <p class="text-xs text-slate-500 mt-1">Minimal 8 karakter</p>
                    @error('password')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Konfirmasi Password Baru --}}
                <div class="mb-8">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Konfirmasi Password Baru <span class="text-red-500">*</span>
                    </label>
                    <input type="password" name="password_confirmation" autocomplete="new-password"
                        placeholder="Ulangi password baru..."
                        class="w-full border-2 rounded-lg p-2
                                  focus:border-primary focus:outline-none" required>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary
                               hover:bg-primary/90 text-white
                               font-semibold text-sm transition">
                        <i class="fas fa-save mr-1"></i>
                        Simpan Password
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-layouts.app>
