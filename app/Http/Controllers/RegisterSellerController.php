<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Sellers\RegisterSellerAction;
use App\Http\Requests\RegisterSellerRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class RegisterSellerController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterSellerRequest $request, RegisterSellerAction $action): RedirectResponse
    {
        $seller = $action->execute($request->validated());

        return redirect('/seller/'.$seller->public_id);
    }
}
