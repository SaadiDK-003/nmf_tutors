<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\ContactSubmission;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function store(StoreContactRequest $request): RedirectResponse
    {
        ContactSubmission::query()->create([
            ...$request->validated(),
            'status' => 'new',
        ]);

        return redirect()
            ->route('public.contact')
            ->with('success', 'Thanks — your message has been received. We will reply soon.');
    }
}
