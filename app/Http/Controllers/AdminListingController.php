<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\Request;

class AdminListingController extends Controller
{
    public function review(Request $request, Property $property)
    {
        $data = $request->validate([
            'approval_status' => 'required|in:approved,rejected',
            'approval_note' => 'nullable|string|max:2000',
        ]);
        $property->update($data + ['reviewed_at' => now()]);

        return back()->with(
            'success',
            $data['approval_status'] === 'approved'
                ? 'Listing disetujui untuk publikasi.'
                : 'Listing ditolak. Agent dapat memperbaiki dan mengajukan ulang.',
        );
    }

    public function preview(Property $property)
    {
        $property->load(['images', 'agent']);

        return view('properties.show', ['property' => $property, 'recommendations' => collect()]);
    }

    public function views(Property $property)
    {
        abort(403, 'Riwayat pengunjung hanya tersedia bagi agent pemilik listing.');
    }
}
