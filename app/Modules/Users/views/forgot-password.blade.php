<h2>Forgot Password</h2>
@if (session('success')) <p>{{ session('success') }}</p> @endif
@if ($errors->any()) <p>{{ $errors->first() }}</p> @endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <label>Email</label>
    <input type="email" name="email" value="{{ old('email') }}" required>
    <button type="submit">Send reset link</button>
</form>
<a href="{{ route('login') }}">Back to login</a>
