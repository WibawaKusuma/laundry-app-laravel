@csrf

<div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-lg font-semibold text-slate-950">Detail Akun</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="block sm:col-span-2">
                <span class="text-sm font-medium text-slate-700">Nama karyawan</span>
                <input type="text" name="name" value="{{ old('name', $staff->name) }}" maxlength="120" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                @error('name')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Username</span>
                <input type="text" name="username" value="{{ old('username', $staff->username) }}" maxlength="50" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                @error('username')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Email</span>
                <input type="email" name="email" value="{{ old('email', $staff->email) }}" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                @error('email')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Role</span>
                <select name="role" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $staff->role) === $role->value)>{{ Str::headline($role->value) }}</option>
                    @endforeach
                </select>
                @error('role')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium text-slate-700">Password</span>
                <input type="password" name="password" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-100" @if (! $staff->exists) required @endif>
                <span class="mt-1 block text-xs text-slate-500">{{ $staff->exists ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.' }}</span>
                @error('password')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>
        </div>
    </section>

    <aside class="space-y-4">
        <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold text-slate-950">Status</h2>
            <label class="mt-4 flex items-center gap-3 rounded-lg bg-slate-50 p-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600" @checked(old('is_active', $staff->is_active ?? true))>
                <span class="text-sm font-medium text-slate-700">Akun aktif</span>
            </label>
            @error('is_active')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end lg:flex-col-reverse">
            <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">Simpan</button>
        </div>
    </aside>
</div>
