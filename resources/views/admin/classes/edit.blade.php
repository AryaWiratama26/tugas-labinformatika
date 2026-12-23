@extends('layouts.admin')

@section('title', 'Ubah Kelas Lab')

@section('content')
<div class="max-w-2xl bg-white rounded-3xl border border-black/5 shadow-sm p-5 lg:p-8">
    <form action="{{ route('admin.classes.update', $labClass) }}" method="POST" class="space-y-6">
        @csrf @method('PUT')
        
        <div>
            <label for="f-name" class="block text-sm font-semibold text-black/80 ml-1 mb-2">Nama Kelas</label>
            <input id="f-name" type="text" name="name" value="{{ old('name', $labClass->name) }}" required class="w-full px-4 py-3 rounded-2xl bg-white border border-black/10 focus:border-[#193CB8] focus:outline-none focus:ring-4 focus:ring-[#193CB8]/10 transition-all">
            @error('name') <p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center space-x-3 pt-4">
            <button type="submit" class="px-6 py-3 rounded-2xl bg-[#193CB8] text-[#FFFFFF] font-semibold hover:bg-[#FFDF20] hover:text-black transition-all">
                Simpan perubahan
            </button>
            <a href="{{ route('admin.classes.index') }}" class="px-6 py-3 rounded-2xl bg-gray-100 text-black/60 font-semibold hover:bg-gray-200 transition-all">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
