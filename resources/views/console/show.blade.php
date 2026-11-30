@extends('layout')
@section('title', 'Запуск №'.$run->id)

@section('content')
    <div class="page-heading"><div><h1>Запуск №{{ $run->id }}</h1><p class="muted">{{ $run->created_at->format('d.m.Y H:i:s') }} · {{ $run->php_version }}</p></div><a class="button secondary" href="{{ route('history') }}">К истории</a></div>
    <div class="workspace">
        <section class="panel">
            <div class="panel-header"><h2>Код PHP</h2><span class="filename">main.php</span></div>
            <pre class="saved-code">{{ $run->code }}</pre>
        </section>
        <section class="panel output">
            <div class="panel-header"><h2>Результат</h2><span @class(['status', 'good' => !$run->timed_out && $run->exit_code === 0, 'bad' => $run->timed_out || $run->exit_code !== 0])>{{ $run->status() }}</span></div>
            @include('console.output')
        </section>
    </div>
@endsection
