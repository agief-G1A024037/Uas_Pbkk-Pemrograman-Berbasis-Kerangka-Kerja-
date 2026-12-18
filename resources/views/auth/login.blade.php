@php
    $email = is_string(old('email')) ? old('email') : '';
    $passwordStep = $email !== '' && ! $errors->has('email') && $errors->has('password');
@endphp

<form id="masuk" action="{{ route('login.store') }}" method="post" aria-label="Masuk ke RuangStok"
    data-focus="{{ request()->routeIs('login') ? 'true' : 'false' }}" autocomplete="on">
    @csrf
    <div class="identity" @if(! $passwordStep) hidden @endif>
        <span>{{ $email }}</span>
        <button type="button" data-edit>Ubah email</button>
    </div>
    <div class="login-row">
        <div class="login-field" data-email @if($passwordStep) hidden @endif>
            <label class="visually-hidden" for="email">Alamat email</label>
            <input id="email" type="email" name="email" autocomplete="username" inputmode="email" required
                value="{{ $email }}" maxlength="254" placeholder="Alamat email" aria-describedby="login-message"
                @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="login-field" data-password @if(! $passwordStep) hidden @endif>
            <label class="visually-hidden" for="password">Kata sandi</label>
            <input id="password" type="password" name="password" placeholder="Kata sandi" maxlength="255"
                autocomplete="current-password" aria-describedby="login-message" @if($passwordStep) required @endif
                @error('password') aria-invalid="true" @enderror>
            <button class="reveal" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false">
                <x-icon name="eye" /><x-icon name="eye-off" hidden />
            </button>
        </div>
        <button type="submit" class="public-btn">
            <span>{{ $passwordStep ? 'Masuk' : 'Lanjutkan' }}</span>
            <x-icon name="chevron-right" size="28" />
        </button>
    </div>
    <div id="login-message" role="alert" @if(! $errors->any()) hidden @endif>
        <x-icon name="circle-alert" />
        <span>{{ $errors->first() }}</span>
    </div>
    <noscript>Aktifkan JavaScript untuk masuk dalam dua langkah atau lanjutkan dengan email untuk membuka kolom kata sandi.</noscript>
</form>
