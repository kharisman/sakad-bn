<x-guest-layout>
    <div class="mb-8">
        <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Ganti Password</h2>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            Halo, {{ auth()->user()->name }}. Demi keamanan akun, Anda wajib mengganti password awal sebelum melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.force.update') }}" class="space-y-5">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Password baru</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:border-siakad-primary focus:ring-siakad-primary">
            <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter, berisi huruf dan angka.</p>
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:border-siakad-primary focus:ring-siakad-primary">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-siakad-primary px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90">
            Simpan Password
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 hover:underline">Keluar</button>
    </form>
</x-guest-layout>
