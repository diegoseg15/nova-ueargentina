<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | NOVA</title>

    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            display: grid;
            place-items: center;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 18px;
            padding: 32px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.12);
        }

        .brand {
            margin-bottom: 28px;
            text-align: center;
        }

        .brand h1 {
            margin: 0;
            color: #111827;
            font-size: 32px;
            letter-spacing: -0.04em;
        }

        .brand p {
            margin: 8px 0 0;
            color: #6b7280;
            font-size: 14px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 15px;
            outline: none;
        }

        input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .field {
            margin-bottom: 18px;
        }

        .remember {
            display: flex;
            gap: 8px;
            align-items: center;
            color: #4b5563;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        button {
            width: 100%;
            border: none;
            border-radius: 12px;
            background: #111827;
            color: white;
            padding: 13px 16px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: #1f2937;
        }
    </style>
</head>

<body>
    <main class="login-card">
        <section class="brand">
            <h1>NOVA</h1>
            <p>ERP Educativo</p>
        </section>

        @if ($errors->any())
        <div class="error">
            {{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="field">
                <label for="email">Correo institucional</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    autofocus>
            </div>

            <div class="field">
                <label for="password">Contraseña</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required>
            </div>

            <label class="remember">
                <input type="checkbox" name="remember" value="1">
                Mantener sesión iniciada
            </label>

            <button type="submit">
                Iniciar sesión
            </button>
        </form>
    </main>
</body>

</html>