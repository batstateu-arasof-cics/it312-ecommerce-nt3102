<h2>Reset Password</h2>
@if ($errors->any()) <p>{{ $errors->first() }}</p> @endif

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label>Email</label>
    <input type="email" name="email" value="{{ old('email', $email) }}" required>
    <label>New password</label>
    <input type="password" name="password" required>
    <label>Confirm password</label>
    <input type="password" name="password_confirmation" required>
    <button type="submit">Reset password</button>
</form>
