@extends('layout')
@section('title', 'Консоль')
@push('scripts')
    <script src="{{ asset('sandbox.js') }}" defer></script>
@endpush

@section('content')
    <div class="page-heading">
        <div><h1>Консоль PHP</h1><p class="muted">Напишите код и запустите его в изолированном контейнере.</p></div>
        <span class="runtime">{{ config('executor.image') }}</span>
    </div>

    <form id="console" class="workspace" method="post" action="{{ route('execute') }}">
        @csrf
        <section class="panel">
            <div class="panel-header"><label for="code">Код PHP</label><span class="filename">main.php</span></div>
            <textarea id="code" name="code" spellcheck="false" autocapitalize="off" required>&lt;?php

echo "Привет, мир!\n";
</textarea>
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
