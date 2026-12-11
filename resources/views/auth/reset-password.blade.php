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

{{-- Step 3 of Forgot Password, reached only after the right code. Same
     two-panel layout as Sign In. --}}
<div class="auth-wrapper">
    <div class="auth-panel-left" style="position:relative;overflow:hidden;order:1;">
        <div style="position:absolute;inset:0;background-image:url('{{ asset('stockimages/loginsidebar.jpg') }}');background-size:cover;background-position:center;filter:blur(3px);transform:scale(1.05);"></div>
        <div style="position:absolute;inset:0;background:rgba(0,0,0,.25);"></div>
        <div style="position:relative;height:100%;display:flex;align-items:center;justify-content:center;">
            <img src="{{ asset('systemicons/budgetra.png') }}?v={{ filemtime(public_path('systemicons/budgetra.png')) }}"
                 alt="Budgetra" class="brand-mark-opaque" style="max-width:200px;width:60%;">
        </div>
    </div>

    <div class="auth-panel-right" style="order:2;">
        <div class="auth-form-wrap">
            <h1 class="auth-title">Set a New Password</h1>

            <form method="POST" action="{{ route('password.new.save') }}" class="auth-labels-inside auth-submit-errors-only">
                @csrf

                @foreach ([['password', 'New Password', true], ['password_confirmation', 'Confirm New Password', false]] as [$field, $label, $focus])
                <div class="form-group">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <div class="input-wrapper">
                        <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                        <input id="{{ $field }}" type="password" name="{{ $field }}"
                               class="form-control {{ $errors->has($field) ? 'is-invalid' : '' }}"
                               placeholder="{{ $label }}" required minlength="8" {{ $focus ? 'autofocus' : '' }}>
                        <span class="input-suffix pwd-eye" data-for="{{ $field }}" style="cursor:pointer;">
                            <i class="fa-regular fa-eye"></i>
                        </span>
                    </div>
                    @error($field)<div class="error">{{ $message }}</div>@enderror
                </div>
                @endforeach

                <button type="submit" class="btn btn-primary btn-lg btn-block" data-busy-label="Saving new password…">
                    Save New Password
                </button>
            </form>

            <div class="auth-footer-text">
                <a href="{{ route('login') }}">Back to Sign In</a>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/auth-form.js') }}?v={{ filemtime(public_path('js/auth-form.js')) }}"></script>
<script>
// Show/hide each password, like Sign In. The eye only shows while the box has
// something in it (style.css), and emptying the box masks it again.
document.querySelectorAll('.pwd-eye').forEach(function (eye) {
    var input = document.getElementById(eye.dataset.for);
    var icon  = eye.querySelector('i');
    eye.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });
    input.addEventListener('input', function () {
        if (this.value !== '') return;
        this.type = 'password';
        icon.className = 'fa-regular fa-eye';
    });
});
</script>
</body>
</html>
