<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budgetra</title>
    <link rel="icon" type="image/png" href="{{ asset('systemicons/budgetraicon.png') }}?v={{ filemtime(public_path('systemicons/budgetraicon.png')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body style="margin:0;padding:0;">

{{-- Same two-panel layout as Sign In (auth/login.blade.php). --}}
<div class="auth-wrapper">
    <div class="auth-panel-left" style="position:relative;overflow:hidden;order:2;">
        <div style="position:absolute;inset:0;background-image:url('{{ asset('stockimages/loginsidebar.jpg') }}');background-size:cover;background-position:center;filter:blur(3px);transform:scale(1.05);"></div>
        <div style="position:absolute;inset:0;background:rgba(0,0,0,.25);"></div>
        <div style="position:relative;height:100%;display:flex;align-items:center;justify-content:center;">
            <img src="{{ asset('systemicons/budgetra.png') }}?v={{ filemtime(public_path('systemicons/budgetra.png')) }}"
                 alt="Budgetra" class="brand-mark-opaque" style="max-width:200px;width:60%;">
        </div>
    </div>

    <div class="auth-panel-right" style="order:1;">
        <div class="auth-form-wrap">
            <h1 class="auth-title">Forgot Password</h1>

            @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="auth-labels-inside auth-submit-errors-only">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <div class="input-wrapper">
                        <span class="input-icon"><i class="fa-regular fa-envelope"></i></span>
                        <input id="email" type="email" name="email"
                               value="{{ old('email') }}"
                               class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                               placeholder="Email Address" required autofocus>
                    </div>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" data-busy-label="Sending code…">
                    Send Code
                </button>
            </form>

            <div class="auth-footer-text">
                Remembered it? <a href="{{ route('login') }}">Back to Sign In</a>
            </div>

            <div style="text-align:center;margin-top:32px;font-size:12px;color:var(--muted);">
                © {{ date('Y') }} Budgetra. Smart travel, smarter spending.
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/auth-form.js') }}?v={{ filemtime(public_path('js/auth-form.js')) }}"></script>
</body>
</html>
