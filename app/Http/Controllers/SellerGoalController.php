<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Seller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SellerGoalController extends Controller
{
    public function __invoke(Request $request, Seller $seller): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->sellers()->whereKey($seller->id)->exists(),
            403,
        );

        $data = $request->validate([
            'goal' => ['required', 'integer', 'min:1000', 'max:1000000000'],
        ]);

        $settings = $seller->settings ?? [];
        $settings['revenue_goal'] = (int) $data['goal'] * 100;

        $seller->update(['settings' => $settings]);

        return back()->with('goal_saved', true);
    }
}
