<x-auth title="Sign in to your workspace" :action="route('login.store')" submit="Sign in">
    <x-field label="Email address" name="email" type="email" autocomplete="username" />
    <x-field label="Password" name="password" type="password" autocomplete="current-password" />
    <a class="block text-right font-medium text-brand" href="{{ route('password.request') }}">Forgot password?</a>
</x-auth>
