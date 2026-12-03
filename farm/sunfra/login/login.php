<?php
session_start();

$local_api = __DIR__ . '/farm_users_json.php';
$json = false;
if (file_exists($local_api)) {
    ob_start();
    include $local_api;
    $json = ob_get_clean();
    header("Content-Type: text/html; charset=UTF-8");
}
if (!$json) {
    $json = @file_get_contents("http://localhost/farm/sunfra/login/farm_users_json.php");
}
if (!$json) {
    $json = @file_get_contents("http://localhost/farm/sunfra/login/farm_users_json.php");
}
$data = json_decode($json, true);

$error = "";
$usernameValue = "";

if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $usernameValue = $username;

    if ($username === '' || $password === '') {
        $error = "Please fill in both fields.";
    } elseif (!is_array($data) || ($data['status'] ?? '') !== "success") {
        $error = "Unable to fetch user data.";
    } else {
        $matched = false;

        foreach (($data['users'] ?? []) as $user) {
            $userPass = $user['password'] ?? '';
            if (($user['username'] ?? '') === $username && (password_verify($password, $userPass) || $password === $userPass)) {
                $_SESSION['loggedin'] = true;
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['client_id'] = $user['client_id'];
                $_SESSION['client_name'] = $user['client_name'];
                $_SESSION['status'] = $user['status'];

                $matched = true;
                break;
            }
        }

        if ($matched) {
            header("Location: ../index.php");
            exit;
        }

        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Farm App</title>
    <style>
        :root {
            --bg-1: #07111f;
            --bg-2: #0c1d32;
            --card: rgba(11, 23, 40, 0.74);
            --card-border: rgba(255, 255, 255, 0.12);
            --text: #f6f7fb;
            --muted: rgba(246, 247, 251, 0.72);
            --accent: #7cde9c;
            --accent-2: #6dc8ff;
            --danger: #ff7a7a;
            --field: rgba(255, 255, 255, 0.08);
            --field-border: rgba(255, 255, 255, 0.12);
            --shadow: 0 24px 80px rgba(0, 0, 0, 0.35);
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(109, 200, 255, 0.22), transparent 28%),
                radial-gradient(circle at bottom right, rgba(124, 222, 156, 0.18), transparent 24%),
                linear-gradient(135deg, var(--bg-1), var(--bg-2));
            display: grid;
            place-items: center;
            overflow-x: hidden;
            padding: 24px;
        }

        .wrap {
            width: 100%;
            max-width: 1080px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 24px;
            align-items: stretch;
        }

        .hero,
        .card {
            border: 1px solid var(--card-border);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            box-shadow: var(--shadow);
        }

        .hero {
            border-radius: 28px;
            padding: 40px;
            background:
                linear-gradient(160deg, rgba(255,255,255,0.12), rgba(255,255,255,0.05)),
                linear-gradient(180deg, rgba(10, 20, 33, 0.15), rgba(10, 20, 33, 0.05));
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 640px;
            position: relative;
            overflow: hidden;
        }

        .hero::before,
        .hero::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            filter: blur(18px);
            opacity: 0.7;
            pointer-events: none;
        }

        .hero::before {
            width: 240px;
            height: 240px;
            background: rgba(109, 200, 255, 0.16);
            top: -70px;
            right: -30px;
        }

        .hero::after {
            width: 180px;
            height: 180px;
            background: rgba(124, 222, 156, 0.16);
            bottom: -40px;
            left: -30px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            letter-spacing: 0.3px;
            font-size: 1.05rem;
            position: relative;
            z-index: 1;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            color: #07111f;
            font-size: 1.3rem;
            box-shadow: 0 14px 30px rgba(124, 222, 156, 0.24);
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 520px;
            margin-top: 18px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            color: var(--muted);
            font-size: 0.9rem;
            margin-bottom: 18px;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(2.3rem, 5vw, 4.6rem);
            line-height: 0.95;
            letter-spacing: -0.04em;
        }

        .hero h1 span {
            color: var(--accent);
        }

        .hero p {
            margin: 18px 0 0;
            max-width: 34rem;
            color: var(--muted);
            font-size: 1.05rem;
            line-height: 1.7;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 28px;
        }

        .feature {
            padding: 16px;
            border-radius: 18px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.08);
        }

        .feature strong {
            display: block;
            font-size: 1rem;
            margin-bottom: 4px;
        }

        .feature span {
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.5;
        }

        .card {
            border-radius: 28px;
            background: var(--card);
            padding: 34px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .title-block h2 {
            margin: 0;
            font-size: 2rem;
            letter-spacing: -0.03em;
        }

        .title-block p {
            margin: 6px 0 0;
            color: var(--muted);
            line-height: 1.6;
        }

        .chip {
            padding: 10px 14px;
            border-radius: 999px;
            background: rgba(124, 222, 156, 0.1);
            color: #bbf5cd;
            border: 1px solid rgba(124, 222, 156, 0.2);
            font-size: 0.92rem;
            white-space: nowrap;
        }

        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 16px;
            border-radius: 16px;
            background: rgba(255, 122, 122, 0.1);
            border: 1px solid rgba(255, 122, 122, 0.22);
            color: #ffd8d8;
            margin-bottom: 18px;
        }

        form {
            display: grid;
            gap: 16px;
        }

        .field {
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.95rem;
            color: rgba(246, 247, 251, 0.88);
            font-weight: 600;
        }

        .input {
            width: 100%;
            padding: 16px 16px 16px 48px;
            border-radius: 16px;
            border: 1px solid var(--field-border);
            background: var(--field);
            color: var(--text);
            font-size: 1rem;
            outline: none;
            transition: 0.2s ease;
        }

        .input::placeholder {
            color: rgba(246, 247, 251, 0.45);
        }

        .input:focus {
            border-color: rgba(124, 222, 156, 0.7);
            box-shadow: 0 0 0 4px rgba(124, 222, 156, 0.12);
            background: rgba(255,255,255,0.12);
        }

        .icon {
            position: absolute;
            left: 16px;
            top: 44px;
            color: rgba(246, 247, 251, 0.64);
            pointer-events: none;
        }

        .toggle-btn {
            position: absolute;
            right: 12px;
            top: 38px;
            border: 0;
            background: transparent;
            color: rgba(246, 247, 251, 0.72);
            cursor: pointer;
            font: inherit;
            padding: 8px 10px;
            border-radius: 10px;
        }

        .toggle-btn:hover {
            background: rgba(255,255,255,0.06);
        }

        .row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .checkbox {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--muted);
            font-size: 0.95rem;
        }

        .checkbox input {
            width: 18px;
            height: 18px;
            accent-color: var(--accent);
        }

        .forgot {
            color: #d7f1ff;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .forgot:hover {
            text-decoration: underline;
        }

        .btn {
            width: 100%;
            border: 0;
            border-radius: 16px;
            padding: 16px 18px;
            font-size: 1.05rem;
            font-weight: 700;
            color: #07111f;
            cursor: pointer;
            background: linear-gradient(135deg, var(--accent), var(--accent-2));
            box-shadow: 0 16px 30px rgba(109, 200, 255, 0.2);
            transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
            box-shadow: 0 18px 34px rgba(109, 200, 255, 0.26);
        }

        .btn:active {
            transform: translateY(0);
        }

        .footer-note {
            margin-top: 16px;
            text-align: center;
            color: var(--muted);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .footer-note strong {
            color: var(--text);
        }

        @media (max-width: 920px) {
            .wrap {
                grid-template-columns: 1fr;
            }

            .hero {
                min-height: auto;
            }
        }

        @media (max-width: 640px) {
            body {
                padding: 14px;
            }

            .hero,
            .card {
                padding: 24px;
                border-radius: 22px;
            }

            .card-top {
                flex-direction: column;
                align-items: flex-start;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .title-block h2 {
                font-size: 1.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <section class="hero" aria-label="Welcome section">
            <div class="brand">
                <div class="brand-mark">🌾</div>
                <div>Farm</div>
            </div>

            <div class="hero-content">
                <div class="eyebrow">Fast access • Clean workflow • Beautiful experience</div>
                <h1>Welcome back to your <span>farm dashboard</span></h1>
                <p>
                    Sign in to manage your daily farm operations with a smoother, more delightful experience.
                    Built to feel calm, modern, and easy to use on any device.
                </p>

                <div class="feature-grid">
                    <div class="feature">
                        <strong>Simple</strong>
                        <span>Focus the user on only the fields that matter.</span>
                    </div>
                    <div class="feature">
                        <strong>Secure</strong>
                        <span>Uses password verification with session handling.</span>
                    </div>
                    <div class="feature">
                        <strong>Responsive</strong>
                        <span>Looks polished on mobile, tablet, and desktop.</span>
                    </div>
                </div>
            </div>
        </section>

        <main class="card">
            <div class="card-top">
                <div class="title-block">
                    <h2>Sign in</h2>
                    <p>Enter your credentials to continue.</p>
                </div>
                <div class="chip">Trusted login</div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert" role="alert">
                    <span>⚠️</span>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="" method="POST" autocomplete="on">
                <div class="field">
                    <label for="username">Username</label>
                    <span class="icon">👤</span>
                    <input
                        class="input"
                        type="text"
                        name="username"
                        id="username"
                        placeholder="Type your username"
                        value="<?= htmlspecialchars($usernameValue) ?>"
                        required
                        autofocus
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <span class="icon">🔒</span>
                    <input
                        class="input"
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Type your password"
                        required
                    >
                    <button type="button" class="toggle-btn" id="togglePassword">Show</button>
                </div>

                <div class="row">
                    <label class="checkbox">
                        <input type="checkbox" name="remember_me" value="1">
                        <span>Keep me signed in</span>
                    </label>
                    <a class="forgot" href="mailto:support@sunfra.com">Forgot password?</a>
                </div>

                <button class="btn" type="submit">Login to dashboard</button>
            </form>

            <div class="footer-note">
                Tip: keep your username and password ready for a quick, smooth sign-in.
            </div>
        </main>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePassword.textContent = isHidden ? 'Hide' : 'Show';
        });
    </script>
</body>
</html>
