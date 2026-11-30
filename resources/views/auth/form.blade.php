@extends('layout')
@section('title', $registering ? 'Регистрация' : 'Вход')

@section('content')
    <div class="auth-panel panel">
        <h1>{{ $registering ? 'Создать аккаунт' : 'Войти в консоль' }}</h1>
        <p class="muted">Запускайте PHP-код и возвращайтесь к своим результатам.</p>
        <form method="post" action="{{ route($registering ? 'register.store' : 'login.store') }}">
            @csrf
            @if ($registering)
                <label>Имя<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus></label>
                @error('name') <p class="error">{{ $message }}</p> @enderror
            @endif
            <label>Почта<input name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required @if (!$registering) autofocus @endif></label>
            @error('email') <p class="error">{{ $message }}</p> @enderror
            <label>Пароль<input name="password" type="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" @if ($registering) minlength="8" maxlength="72" @endif required></label>
            @error('password') <p class="error">{{ $message }}</p> @enderror
            @if ($registering)
                <label>Повторите пароль<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
            @endif
            <button class="button primary" type="submit">{{ $registering ? 'Зарегистрироваться' : 'Войти' }}</button>
        </form>
        <p class="auth-switch">{{ $registering ? 'Уже есть аккаунт?' : 'Впервые здесь?' }}
            <a href="{{ route($registering ? 'login' : 'register') }}">{{ $registering ? 'Войти' : 'Зарегистрироваться' }}</a>
        </p>
    </div>
@endsection
