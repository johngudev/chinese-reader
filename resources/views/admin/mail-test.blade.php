<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Test Email</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-100">

                @if (session('mail_sent'))
                    <p class="mb-6 text-sm font-medium text-green-600">
                        The mail server accepted the email to {{ session('mail_sent') }}. Check the inbox and the spam folder.
                    </p>
                @endif

                @if (session('mail_error'))
                    <div class="mb-6 text-sm text-red-600">
                        <p class="font-medium">The email was not sent. The error was:</p>
                        <p class="mt-2" style="overflow-wrap: anywhere;">{{ session('mail_error') }}</p>
                    </div>
                @endif

                @if (in_array($settings['Mailer'], ['log', 'array'], true))
                    <p class="mb-6 text-sm text-red-600">
                        The mailer is "{{ $settings['Mailer'] }}", so nothing will be delivered to a real inbox.
                    </p>
                @endif

                <form method="post" action="{{ route('mail-test.store') }}" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="to" value="Send to" />
                        <x-text-input id="to" name="to" type="email" class="mt-1 block w-full" :value="old('to', auth()->user()->email)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('to')" />
                    </div>

                    <x-primary-button>Send test email</x-primary-button>
                </form>

                <h3 class="mt-8 text-sm font-medium text-gray-900">Settings in use</h3>
                <ul class="mt-2 text-sm text-gray-600">
                    @foreach ($settings as $label => $value)
                        <li>{{ $label }}: {{ $value ?? 'not set' }}</li>
                    @endforeach
                </ul>

            </div>
        </div>
    </div>
</x-app-layout>
