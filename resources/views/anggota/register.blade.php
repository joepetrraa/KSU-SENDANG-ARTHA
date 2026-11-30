
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Anggota</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f5f9;
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 32px;
            border-radius: 14px;
            box-shadow: 0 8px 25px rgba(0,0,0,.08);
        }

        h2 {
            margin: 0 0 8px;
            color: #243b64;
        }

        p {
            color: #687386;
            font-size: 14px;
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-size: 14px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d6dce5;
            border-radius: 7px;
            font-size: 14px;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #243b64;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #182b4b;
        }

        .error {
            color: #d93025;
            font-size: 13px;
            margin-top: 5px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        a {
            color: #243b64;
            font-weight: bold;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Daftar Anggota</h2>
    <p>Silakan masukkan kode anggota untuk membuat akun.</p>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('anggota.register.store') }}">
        @csrf

        <label for="kode_anggota">Kode Anggota</label>
        <input
            type="text"
            id="kode_anggota"
            name="kode_anggota"
            value="{{ old('kode_anggota') }}"
            placeholder="Contoh: ANG-001"
            required
        >

        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="{{ old('email') }}"
            placeholder="Masukkan email"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Minimal 8 karakter"
            required
        >

        <label for="password_confirmation">Konfirmasi Password</label>
        <input
            type="password"
            id="password_confirmation"
            name="password_confirmation"
            placeholder="Ulangi password"
            required
        >

        <button type="submit">Buat Akun Anggota</button>
    </form>

    <div class="login-link">
        Sudah punya akun?
        <a href="{{ route('login') }}">Kembali ke Login</a>
    </div>
</div>

</body>
</html>
