@extends('layouts.landing')

@section('title', 'Регистрация — myPolka')
@section('description', 'Создайте кабинет селлера в «Полке»: 14 дней бесплатно, Ozon и WB в одном окне.')

@section('content')
    <div class="landing-wrap">
        <div class="auth-shell">
            <div class="auth-card">
                <div class="eyebrow">14 дней бесплатно</div>
                <h1>Создайте кабинет</h1>
                <p>Один ИНН — один кабинет. Внутри можно подключить несколько магазинов Ozon и WB. ИНН не отображается в URL и списках.</p>

                <form method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="name">Название кабинета</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="ИП Смирнов" required>
                            @error('name') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field">
                            <label for="legal_form">Форма</label>
                            <select id="legal_form" name="legal_form">
                                <option value="ip" @selected(old('legal_form') === 'ip')>ИП</option>
                                <option value="ooo" @selected(old('legal_form') === 'ooo')>ООО</option>
                                <option value="self_employed" @selected(old('legal_form') === 'self_employed')>Самозанятый</option>
                                <option value="other" @selected(old('legal_form') === 'other')>Другое</option>
                            </select>
                            @error('legal_form') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field">
                            <label for="inn">ИНН</label>
                            <input id="inn" name="inn" type="text" inputmode="numeric" value="{{ old('inn') }}" placeholder="10 или 12 цифр" required>
                            @error('inn') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field full">
                            <label for="legal_name">Юридическое название (необязательно)</label>
                            <input id="legal_name" name="legal_name" type="text" value="{{ old('legal_name') }}" placeholder="ИП Смирнов Алексей Сергеевич">
                            @error('legal_name') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field full">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" required>
                            @error('email') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field">
                            <label for="password">Пароль</label>
                            <input id="password" name="password" type="password" required>
                            @error('password') <span class="form-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field">
                            <label for="password_confirmation">Повторите пароль</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required>
                        </div>
                    </div>

                    <button class="btn btn-primary" type="submit" style="width:100%;margin-top:20px">Создать кабинет
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </form>

                <div class="auth-alt">Уже есть кабинет? <a href="{{ url('/seller/login') }}">Войти</a></div>
            </div>
        </div>
    </div>
@endsection
