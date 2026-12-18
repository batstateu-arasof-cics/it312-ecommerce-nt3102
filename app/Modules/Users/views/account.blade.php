<h2>My Profile</h2>
@if (session('success')) <p>{{ session('success') }}</p> @endif
@if ($errors->any()) <p>{{ $errors->first() }}</p> @endif

<form method="POST" action="{{ route('account.update') }}">
    @csrf
    @method('PUT')
    <label>Name</label>
    <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
    <label>Email</label>
    <input type="email" name="email" value="{{ old('email', $user->email) }}" required>

    <h3>Change password (optional)</h3>
    <label>Current password</label>
    <input type="password" name="current_password">
    <label>New password</label>
    <input type="password" name="password">
    <label>Confirm new password</label>
    <input type="password" name="password_confirmation">

    <button type="submit">Save changes</button>
</form>
<a href="{{ route('account.addresses.index') }}">Manage addresses</a>
