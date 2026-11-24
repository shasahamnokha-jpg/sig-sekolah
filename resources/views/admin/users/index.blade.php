@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">Pengguna</h1>
    <a href="{{ route('admin.users.create') }}"
        class="px-4 py-2 bg-blue-700 text-white rounded">+ Tambah Pengguna</a>
</div>

<form method="GET" class="mb-4 flex gap-2">
    <select name="role" class="border rounded px-3 py-2">
        <option value="">Semua role</option>
        @foreach (\App\Enums\Role::cases() as $r)
            <option value="{{ $r->value }}" @selected(request('role') === $r->value)>
                {{ $r->label() }}
            </option>
        @endforeach
    </select>
    <button class="px-4 py-2 bg-gray-700 text-white rounded">Filter</button>
</form>

<div class="bg-white rounded shadow overflow-x-auto">
<table class="w-full text-sm">
    <thead class="bg-gray-200 text-left">
        <tr>
            <th class="p-3">Nama</th>
            <th class="p-3">Email</th>
            <th class="p-3">Role</th>
            <th class="p-3">Sekolah</th>
            <th class="p-3">Status</th>
            <th class="p-3">Aksi</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($users as $u)
        <tr class="border-t">
            <td class="p-3">{{ $u->name }}</td>
            <td class="p-3">{{ $u->email }}</td>
            <td class="p-3">{{ $u->roleLabel() }}</td>
            <td class="p-3">{{ $u->sekolah?->nama ?? '-' }}</td>
            <td class="p-3">
                            {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
            </td>
            <td class="p-3 flex gap-3">
                <a href="{{ route('admin.users.edit', $u) }}"
                    class="text-blue-700">Ubah</a>
                @if (! $u->is(auth()->user()))
                    
                @endif
            </td>
        </tr>   
    @empty
        <tr><td colspan="6" class="p-4 text-center">Belum ada pengguna.</td></tr>
    @endforelse
    </tbody>
</table>
</div>

<div class="mt-4">{{ $users->links() }}</div>
@endsection