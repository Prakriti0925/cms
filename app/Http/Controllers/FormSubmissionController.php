<?php

namespace App\Http\Controllers;

use App\Content\Models\FormSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FormSubmissionController extends Controller
{
    public function submit(Request $request, string $formKey): JsonResponse|RedirectResponse
    {
        // Honeypot check: bots filling the hidden field are rejected.
        if (filled($request->input('_hp_website'))) {
            return $request->expectsJson()
                ? response()->json(['error' => 'Spam detected.'], 422)
                : back()->withErrors(['form' => 'Unable to process submission.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'page_id' => ['nullable', 'integer', 'exists:pages,id'],
        ]);

        $submission = FormSubmission::query()->create([
            'form_key' => $formKey,
            'page_id' => $validated['page_id'] ?? null,
            'payload' => [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'message' => $validated['message'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'submitted',
                'submission_id' => $submission->id,
            ], 201);
        }

        return back()->with('status', 'Thank you! Your message has been received.');
    }
}
