<x-auth title="Forgot password?" :action="route('password.email')" submit="Send reset link">
    <x-field label="Email address" name="email" type="email" autocomplete="email" />
</x-auth>
