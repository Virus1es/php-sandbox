@extends('layout')
@section('title', isset($room) ? 'Совместная комната' : 'Консоль')
@push('scripts')
    <script src="{{ asset('sandbox.js') }}" defer></script>
    <script type="module" src="{{ asset('build/collaboration.js') }}"></script>
@endpush

@section('content')
    <div class="page-heading">
        <div><h1>{{ isset($room) ? 'Совместная комната' : 'Консоль PHP' }}</h1><p class="muted">{{ isset($room) ? 'Поделитесь ссылкой с коллегами, чтобы редактировать код вместе.' : 'Напишите код и запустите его в изолированном контейнере.' }}</p></div>
        <span class="runtime">{{ config('executor.image') }}</span>
    </div>

    @isset($room)
        <section id="shared-room" class="collaboration-bar" data-sync-url="{{ route('rooms.sync', $room) }}" aria-label="Совместное редактирование">
            <label for="room-link">Ссылка для участников</label>
            <input id="room-link" value="{{ route('rooms.show', $room) }}" readonly>
            <button id="copy-room-link" class="button secondary" type="button" hidden>Скопировать ссылку</button>
            <span id="collaboration-status" class="muted" role="status">Подключение…</span>
        </section>
    @else
        <div class="collaboration-bar">
            <button id="create-room" class="button secondary" type="button" data-url="{{ route('rooms.store') }}" hidden>Редактировать вместе</button>
            <span id="collaboration-status" class="muted" role="status"></span>
        </div>
    @endisset

    <form id="console" class="workspace" method="post" action="{{ route('execute') }}">
        @csrf
        <section class="panel">
            <div class="panel-header"><label for="code">Код PHP</label><span class="filename">main.php</span></div>
            <textarea id="code" name="code" spellcheck="false" autocapitalize="off" required @readonly(isset($room))>@if (!isset($room))&lt;?php

echo "Привет, мир!\n";
@endif</textarea>
            <div class="panel-footer"><span class="muted count" id="count">До 10 000 символов</span><button class="button primary" type="submit"><span aria-hidden="true">▶</span> Выполнить</button></div>
        </section>
        <section class="panel output" aria-labelledby="output-title">
            <div class="panel-header"><h2 id="output-title">Результат</h2><span id="status" class="status" role="status">Ожидает запуска</span></div>
            <div id="notice" class="notice muted">Здесь появятся вывод программы и ошибки.</div>
            <div id="result" hidden>
                @include('console.output')
            </div>
        </section>
    </form>
@endsection
