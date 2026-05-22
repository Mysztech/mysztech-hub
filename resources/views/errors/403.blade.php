@extends('errors::minimal')

@section('title', __('Forbidden'))
@section('code', '403')
@section('message', __($exception->getMessage() ?: 'Forbidden'))

@section('actions')
    <a href="/">
        <button
            class="mt-6 border border-2 border-[#024a59] rounded-sm px-6 py-2 font-bold text-[#024a59] text-lg hover:bg-[#024a59] hover:text-white">Home</button>
    </a>
    <form method="POST" action="{{ route('filament.customer.auth.logout') }}" class="inline">
        @csrf
        <button type="submit"
            class="mt-6 ml-2 border border-2 border-red-600 rounded-sm px-6 py-2 font-bold text-red-600 text-lg hover:bg-red-600 hover:text-white">Logout</button>
    </form>
@endsection
