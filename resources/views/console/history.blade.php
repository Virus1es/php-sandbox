@extends('layout')
@section('title', 'История')

@section('content')
    <div class="page-heading"><div><h1>История запусков</h1><p class="muted">Откройте запись, чтобы посмотреть исходный код и результат.</p></div><a class="button secondary" href="{{ route('console') }}">К консоли</a></div>
    <section class="panel">
        @if ($runs->isEmpty())
            <p class="notice muted">Здесь появятся ваши запуски после выполнения кода.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">Дата и время</th><th scope="col">Код PHP</th><th scope="col">Статус</th><th scope="col">Время</th></tr></thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <td><a href="{{ route('history.show', $run) }}"><time datetime="{{ $run->created_at->toIso8601String() }}">{{ $run->created_at->format('d.m.Y H:i:s') }}</time></a></td>
                                <td><code>{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', trim($run->code)), 48) }}</code></td>
                                <td><span @class(['status', 'good' => !$run->timed_out && $run->exit_code === 0, 'bad' => $run->timed_out || $run->exit_code !== 0])>{{ $run->status() }}</span></td>
                                <td>{{ $run->duration_ms }} мс</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($runs->hasPages())
                <nav class="panel-footer pager" aria-label="Страницы истории">
                    @if ($runs->previousPageUrl()) <a class="button secondary" href="{{ $runs->previousPageUrl() }}">Назад</a> @endif
                    <span class="muted">Страница {{ $runs->currentPage() }} из {{ $runs->lastPage() }}</span>
                    @if ($runs->nextPageUrl()) <a class="button secondary" href="{{ $runs->nextPageUrl() }}">Далее</a> @endif
                </nav>
            @endif
        @endif
    </section>
@endsection
