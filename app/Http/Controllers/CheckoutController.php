<?php

namespace App\Http\Controllers;

use App\Services\CheckoutService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(
        Request $request,
        string $ref,
        CheckoutService $checkout
    ) {
        return response()->json(
            $checkout->create(
                $request->user(),
                $ref
            )
        );
    }
}