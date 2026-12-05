<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · SPK KSU Sendang Artha</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,420;9..144,520;9..144,600&family=Instrument+Sans:wght@400;500;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <style>
        .halaman-masuk {
            --background: #ffffff;
            --foreground: #0f172a;
            --muted-foreground: #64748b;
            --border: #e2e8f0;
            --primary: #0f172a;
            --primary-foreground: #f8fafc;
            --ring: #94a3b8;
            --destructive: #dc2626;
            --accent: #f1f5f9;

            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            font-family: "Instrument Sans", system-ui, sans-serif;
        }

        .halaman-masuk .kartu-masuk {
            width: 100%;
            max-width: 28rem;
            background: var(--background);
            color: var(--foreground);
            border: 1px solid var(--border);
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / .1), 0 2px 4px -2px rgb(0 0 0 / .1);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .halaman-masuk .kepala {
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .halaman-masuk .judul {
            font-family: "Fraunces", serif;
            font-weight: 520;
            font-size: 1.875rem;
            line-height: 1.15;
            margin: 0;
        }

        .halaman-masuk .catatan {
            font-size: .875rem;
            color: var(--muted-foreground);
            margin: 0;
            line-height: 1.5;
        }

        .halaman-masuk .monogram {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.75rem;
            height: 2.75rem;
            border-radius: .75rem;
            background: var(--primary);
            color: var(--primary-foreground);
            font-family: "Fraunces", serif;
            font-weight: 600;
            font-size: .95rem;
            letter-spacing: .02em;
        }

        .halaman-masuk form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            margin: 0;
        }

        .halaman-masuk .grup {
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .halaman-masuk .grup>label {
            font-size: .875rem;
            font-weight: 500;
            line-height: 1;
        }

        .halaman-masuk .input-wrap {
            display: flex;
            align-items: center;
            gap: .5rem;
            height: 3rem;
            padding: 0 .75rem;
            border: 1px solid var(--border);
            border-radius: .5rem;
            background: var(--background);
            transition: box-shadow .15s, border-color .15s;
        }

        .halaman-masuk .input-wrap:focus-within {
            box-shadow: 0 0 0 2px var(--ring);
            border-color: transparent;
        }

        .halaman-masuk .input-wrap.is-error {
            border-color: var(--destructive);
        }

        .halaman-masuk .input-wrap>svg {
            width: 1.25rem;
            height: 1.25rem;
            flex-shrink: 0;
            color: var(--muted-foreground);
            pointer-events: none;
        }

        /* !important agar tidak tertimpa aturan lama di app.css */
        .halaman-masuk .input-wrap input {
            flex: 1 !important;
            min-width: 0 !important;
            width: auto !important;
            height: 100% !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            font: inherit;
            font-size: .875rem;
            color: var(--foreground) !important;
            pointer-events: auto !important;
            user-select: text !important;
            -webkit-user-select: text !important;
            opacity: 1 !important;
        }

        .halaman-masuk .input-wrap input::placeholder {
            color: var(--muted-foreground);
        }

        .halaman-masuk .galat {
            margin: 0;
            font-size: .8125rem;
            color: var(--destructive);
        }

        .halaman-masuk .baris-opsi {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .halaman-masuk .ingat {
            display: flex;
            align-items: center;
            gap: .5rem;
            font-size: .875rem;
            cursor: pointer;
        }

        .halaman-masuk .ingat input {
            width: 1rem;
            height: 1rem;
            accent-color: var(--primary);
            cursor: pointer;
            margin: 0;
        }

        .halaman-masuk .lupa,
        .halaman-masuk .daftar {
            font-size: .875rem;
            color: var(--primary);
            text-decoration: none;
        }

        .halaman-masuk .lupa:hover,
        .halaman-masuk .daftar:hover {
            text-decoration: underline;
        }

        .halaman-masuk .tombol-masuk {
            width: 100%;
            height: 3rem;
            border: 0;
            border-radius: .5rem;
            background: var(--primary);
            color: var(--primary-foreground);
            font: inherit;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: opacity .15s;
        }

        .halaman-masuk .tombol-masuk:hover {
            opacity: .9;
        }

        .halaman-masuk .tombol-masuk:focus-visible {
            outline: none;
            box-shadow: 0 0 0 2px var(--background), 0 0 0 4px var(--ring);
        }

        /* Tombol sosial */
        .halaman-masuk .sosial {
            display: flex;
            flex-direction: column;
            gap: .75rem;
            margin-top: .5rem;
        }

        .halaman-masuk .tombol-sosial {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .75rem;
            width: 100%;
            height: 3rem;
            border: 1px solid var(--border);
            border-radius: .5rem;
            background: var(--background);
            color: var(--foreground);
            font-size: .875rem;
            font-weight: 500;
            text-decoration: none;
            transition: background .15s;
        }

        .halaman-masuk .tombol-sosial:hover {
            background: var(--accent);
        }

        .halaman-masuk .tombol-sosial img {
            width: 1.25rem;
            height: 1.25rem;
        }

        .halaman-masuk .info-akun {
            margin: 0;
            text-align: center;
            font-size: .875rem;
            color: var(--muted-foreground);
        }

        .halaman-masuk .info-akun--atas {
            margin-top: .5rem;
        }
    </style>
</head>

<body class="halaman-masuk">
    <main class="kartu-masuk">
        <div class="kepala">

            <img src="{{ asset('images/logo-ksu.png') }}"
                 alt="Logo KSU Sendang Artha"
                 style="width: 80px;
                        height: 80px;
                        object-fit: contain;
                        margin-bottom: 8px;">

            <h1 class="judul">Selamat datang<br>kembali.</h1>

            <p class="catatan">
                Masuk untuk membuka ruang kerja prediksi gagal bayar
                dan prioritas penagihan KSU Sendang Artha.
            </p>

        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            {{-- Email --}}
            <div class="grup">
                <label for="email">Email</label>
                <div class="input-wrap @error('email') is-error @enderror">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="20" height="16" x="2" y="4" rx="2" />
                        <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                    </svg>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                        placeholder="Masukkan email Anda" required autofocus autocomplete="email">
                </div>
                @error('email')
                    <p class="galat">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kata sandi --}}
            <div class="grup">
                <label for="password">Kata sandi</label>
                <div class="input-wrap @error('password') is-error @enderror">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    <input id="password" type="password" name="password" placeholder="Masukkan kata sandi Anda"
                        required autocomplete="current-password">
                </div>
                @error('password')
                    <p class="galat">{{ $message }}</p>
                @enderror
            </div>

            {{-- Ingat saya & Lupa kata sandi --}}
            <div class="baris-opsi">
                <label class="ingat" for="remember">
                    <input id="remember" type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    Ingat saya
                </label>
                <a class="lupa" href="{{ Route::has('password.request') ? route('password.request') : '#' }}">Lupa
                    kata
                    sandi?</a>
            </div>

            <button class="tombol-masuk" type="submit">Masuk</button>
        </form>

        {{-- Login sosial --}}
        <div class="sosial">
            <a class="tombol-sosial" href="{{ Route::has('auth.google') ? route('auth.google') : '#' }}">
                <img src="https://cdn.21st.dev/assets/mirror/ba/ba9d249c43ce2f6a5beb69cd4db26ead682241b2b45d1b7d971a4dd70cdf4bc3.svg"
                    alt="Google">
                Sign With Google
            </a>
            <a class="tombol-sosial" href="{{ Route::has('auth.apple') ? route('auth.apple') : '#' }}">
                <img src="https://cdn.21st.dev/assets/mirror/9d/9d00ea77a3240f291356c36261c5f45d7fa456f29c97a2f060caf0ed4b9c3231.svg"
                    alt="Apple">
                Sign With Apple
            </a>
            <a class="tombol-sosial" href="{{ Route::has('auth.github') ? route('auth.github') : '#' }}">
                <img src="https://cdn.21st.dev/assets/mirror/67/6704db389cf51b36c7a6dc3346134703d2d7b6b0237b60369e83d177c286f64f.svg"
                    alt="GitHub">
                Sign With GitHub
            </a>
        </div>

       
{{-- Pilihan Pendaftaran --}}
<div class="info-akun info-akun--atas">
    <p>Belum memiliki akun?</p>

    <p>
        <a class="daftar" href="{{ route('anggota.register') }}">
            Daftar sebagai Anggota
        </a>
    </p>

    <p>
        <a class="daftar" href="{{ route('admin.register') }}">
            Daftar sebagai Admin
        </a>
    </p>
</div>


</html>
