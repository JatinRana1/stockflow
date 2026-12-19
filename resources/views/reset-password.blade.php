<x-auth title="Reset password" :action="route('password.update')" submit="Reset password">
    <input type="hidden" name="token" value="{{ request()->route('token') }}">
    <x-field label="Email address" name="email" type="email" :value="request()->string('email')" autocomplete="username" />
    <x-new-password />
</x-auth>
