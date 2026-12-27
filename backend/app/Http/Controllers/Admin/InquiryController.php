<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InquiryController extends Controller
{
    private const UNDER_CONSTRUCTION = true;

    public function index(Request $request): View
    {
        if (self::UNDER_CONSTRUCTION) {
            return view('admin.inquiries.under-construction');
        }

        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $inquiries = Inquiry::query()
            ->with('property')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.trim($search).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('message', 'like', $term)
                        ->orWhereHas('property', fn ($pq) => $pq->where('title', 'like', $term));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'statuses' => Inquiry::STATUSES,
            'filters' => ['status' => $status, 'search' => $search],
        ]);
    }

    public function show(Inquiry $inquiry): View
    {
        if (self::UNDER_CONSTRUCTION) {
            return view('admin.inquiries.under-construction');
        }

        $inquiry->load('property');

        return view('admin.inquiries.show', [
            'inquiry' => $inquiry,
            'statuses' => Inquiry::STATUSES,
        ]);
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Inquiry::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $inquiry->update($validated);

        return back()->with('status', 'Inquiry updated successfully.');
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();

        return redirect()
            ->route('admin.inquiries.index')
            ->with('status', 'Inquiry deleted.');
    }
}
