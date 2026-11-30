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

{{-- Step 2 of Forgot Password: the 6-digit code from the email. Same
     two-panel layout as Sign In. --}}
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
            <h1 class="auth-title">Enter Reset Code</h1>
            <p class="auth-subtitle">Sent to <strong style="color:var(--dark);">{{ $email }}</strong>. It expires in 15 minutes.</p>

            @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            {{-- First form on the page, so auth-form.js posts it with fetch()
                 and shows its errors. The six boxes only feed the hidden
                 "code" input; errors attach to that input's group. --}}
            <form method="POST" action="{{ route('password.code.verify') }}" class="auth-submit-errors-only" style="margin-top:22px;">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="code-1" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);">Reset code</label>
                    <input type="hidden" name="code" id="code" class="{{ $errors->has('code') ? 'is-invalid' : '' }}">
                    <div class="code-boxes" role="group" aria-label="6-digit reset code">
                        @for ($i = 1; $i <= 6; $i++)
                        <input id="code-{{ $i }}" class="code-box" type="text" inputmode="numeric" pattern="[0-9]*"
                               maxlength="1" aria-label="Digit {{ $i }}"
                               {{ $i === 1 ? 'autocomplete=one-time-code autofocus' : 'autocomplete=off' }}>
                        @endfor
                    </div>
                    @error('code')<div class="error">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" data-busy-label="Checking code…">
                    Verify Code
                </button>
            </form>

            {{-- A plain post (not fetch): its answer is the status message or
                 the "wait a minute" error, shown when this page reloads. --}}
            <form method="POST" action="{{ route('password.code.resend') }}" class="auth-footer-text">
                @csrf
                Didn't get it?
                <button type="submit" class="auth-link-btn">Resend code</button>
            </form>

            <div class="auth-footer-text" style="margin-top:8px;">
                <a href="{{ route('password.request') }}">Use a different email</a>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/auth-form.js') }}?v={{ filemtime(public_path('js/auth-form.js')) }}"></script>
<script>
// Six one-digit boxes feeding the hidden "code" input: typing moves to the
// next box, Backspace on an empty box goes back, and pasting (or the phone's
// one-time-code autofill) spreads the digits across all six.
(function () {
    var boxes  = Array.prototype.slice.call(document.querySelectorAll('.code-box'));
    var hidden = document.getElementById('code');

    function sync() {
        hidden.value = boxes.map(function (b) { return b.value; }).join('');
        hidden.classList.remove('is-invalid');
    }

    function fill(from, digits) {
        digits.split('').forEach(function (d, k) {
            if (boxes[from + k]) boxes[from + k].value = d;
        });
        var next = Math.min(from + digits.length, boxes.length - 1);
        boxes[next].focus();
        sync();
    }

    boxes.forEach(function (box, i) {
        box.addEventListener('input', function () {
            var digits = box.value.replace(/\D/g, '');
            box.value = '';
            if (digits) fill(i, digits.slice(0, boxes.length - i));
            else sync();
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && i > 0) {
                boxes[i - 1].value = '';
                boxes[i - 1].focus();
                sync();
                e.preventDefault();
            }
            if (e.key === 'ArrowLeft' && i > 0) boxes[i - 1].focus();
            if (e.key === 'ArrowRight' && i < boxes.length - 1) boxes[i + 1].focus();
        });
        box.addEventListener('paste', function (e) {
            var text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
            if (!text) return;
            e.preventDefault();
            fill(0, text.slice(0, boxes.length));
        });
    });
})();
</script>
</body>
</html>
