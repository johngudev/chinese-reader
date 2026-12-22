<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class MailTestController extends Controller
{
    /**
     * Admin-only gate (matches the app's existing convention).
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()?->isAdmin(), 403);
            return $next($request);
        });
    }

    /**
     * ADMIN: test-email form, with the mail settings the app is really using
     * (so a stale config cache is visible). The password is never shown.
     */
    public function create(): View
    {
        $mailer = config('mail.default');
        $smtp   = config("mail.mailers.{$mailer}", []);

        return view('admin.mail-test', [
            'settings' => [
                'Mailer'     => $mailer,
                'Host'       => $smtp['host'] ?? null,
                'Port'       => $smtp['port'] ?? null,
                'Encryption' => $smtp['encryption'] ?? null,
                'Username'   => $smtp['username'] ?? null,
                'Password'   => empty($smtp['password']) ? null : 'set (hidden)',
                'From'       => config('mail.from.name') . ' <' . config('mail.from.address') . '>',
            ],
        ]);
    }

    /**
     * ADMIN: send one plain-text email and report the outcome on the page.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'email', 'max:255'],
        ]);

        // Fail quickly on a wrong host or blocked port instead of hanging.
        config(['mail.mailers.smtp.timeout' => 15]);

        try {
            Mail::raw(
                "This is a test email from Let's Read Chinese.\n\nSent " . now()->toDateTimeString() . ' (' . config('app.timezone') . ') from ' . $request->getHost() . '.',
                fn ($message) => $message->to($data['to'])->subject("Test email from Let's Read Chinese")
            );
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('mail_error', $e->getMessage());
        }

        return back()->withInput()->with('mail_sent', $data['to']);
    }
}
