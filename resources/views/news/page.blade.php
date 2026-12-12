@extends('layouts.app')

@section('title', 'Новости — Мой день')

@section('content')
    <p class="mb-4"><a href="{{ route('dashboard') }}" class="text-sm text-stone-600 underline">← В кабинет</a></p>
    <section class="rounded-lg border-t-4 border-stone-900 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <h1 class="font-serif text-2xl font-bold">Новости для вас</h1>
            <form method="POST" action="{{ route('news.refresh') }}">
                @csrf
                <button type="submit" class="rounded-md border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50">Обновить</button>
            </form>
        </div>
        <div class="mt-3">@include('news.feed')</div>
    </section>
@endsection
