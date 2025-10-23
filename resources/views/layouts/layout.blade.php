<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Universal File Converter')</title>

    {{-- Bootstrap 5 --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Google Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #4f46e5;
            --secondary: #06b6d4;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--gradient);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #111827;
            overflow-x: hidden;
        }

        .converter-wrapper {
            width: 100%;
            max-width: 550px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(25px);
            border-radius: 20px;
            padding: 40px 35px;
            box-shadow: 0 8px 35px rgba(0, 0, 0, 0.25);
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .converter-wrapper h2 {
            font-weight: 700;
            text-align: center;
            color: #fff;
            letter-spacing: 0.5px;
            margin-bottom: 25px;
        }

        .form-label {
            font-weight: 600;
            color: #fff;
        }

        .form-control, .form-select {
            height: 50px;
            border-radius: 12px;
            border: none;
            background: rgba(255, 255, 255, 0.85);
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.15);
        }

        .form-control:focus, .form-select:focus {
            border: 2px solid var(--secondary);
            box-shadow: 0 0 0 0.25rem rgba(79, 70, 229, 0.25);
        }

        .btn-primary {
            height: 50px;
            border-radius: 12px;
            border: none;
            background: var(--gradient);
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: 0.3s ease-in-out;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.3);
        }

        .footer-text {
            text-align: center;
            color: #e0e7ff;
            font-size: 14px;
            margin-top: 25px;
            opacity: 0.8;
        }

        .logo {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo span {
            display: inline-block;
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(135deg, #fff, #c7d2fe);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        @media (max-width: 600px) {
            .converter-wrapper {
                padding: 30px 25px;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <div class="converter-wrapper">
        <div class="logo">
            <span>Hassan's Tools</span>
        </div>
        @yield('content')
    </div>

    <div class="footer-text">
        ⚡ Built with Laravel 11 by <strong>M Hassan Khan</strong>
    </div>

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
