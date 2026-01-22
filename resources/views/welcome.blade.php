<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alfa Fatura Challenge</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #FFB7B2 0%, #FF9E9E 100%);
            --background-gradient: linear-gradient(120deg, #e0c3fc 0%, #8ec5fc 100%);
            --glass-bg: rgba(255, 255, 255, 0.25);
            --glass-border: 1px solid rgba(255, 255, 255, 0.4);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background-gradient);
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            overflow: hidden;
        }

        .hero-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: var(--glass-border);
            padding: 60px;
            border-radius: 30px;
            text-align: center;
            max-width: 600px;
            width: 90%;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-10px);
            }

            100% {
                transform: translateY(0px);
            }
        }

        h1 {
            font-size: 3rem;
            margin: 0 0 10px 0;
            font-weight: 700;
            text-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        p {
            font-size: 1.2rem;
            opacity: 0.95;
            margin-bottom: 40px;
            font-weight: 300;
        }

        .cta-button {
            display: inline-block;
            background: white;
            color: #FF9E9E;
            padding: 18px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .cta-button:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            background: #fff;
            color: #ff8a8a;
        }

        .features {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 40px;
        }

        .feature {
            font-size: 0.9rem;
            opacity: 0.8;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 15px;
        }

        .platform-grid {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .platform-btn {
            padding: 12px 25px;
            font-size: 1rem;
            min-width: 120px;
        }

        .platform-btn.disabled {
            background: rgba(255, 255, 255, 0.5);
            color: #999;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
    </style>
</head>

<body>
    <div class="hero-card">
        <h1>✨ Alfa Fatura ✨</h1>

        <p>{{ __('messages.subtitle') }}<br>{{ __('messages.description') }}</p>

        <div style="margin-bottom: 20px;">
            <a href="/language/en" style="color: white; margin-right: 10px;">🇬🇧 English</a>
            <a href="/language/tr" style="color: white;">🇹🇷 Türkçe</a>
        </div>

        <div class="platform-selection">
            <p style="margin-bottom: 15px; font-size: 0.9rem; opacity: 0.8;">Select Platform Dashboard:</p>
            <div class="platform-grid">
                <a href="/dashboard?platform=trendyol" class="cta-button platform-btn">Trendyol</a>
                <a href="#" class="cta-button platform-btn disabled">Amazon 🔜</a>
                <a href="#" class="cta-button platform-btn disabled">N11 🔜</a>
            </div>
        </div>

        <div class="features">
            <span class="feature">{{ __('messages.laravel') }}</span>
            <span class="feature">{{ __('messages.cute_ui') }}</span>
            <span class="feature">{{ __('messages.strategy_pattern') }}</span>
        </div>
    </div>
</body>

</html>