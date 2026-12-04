<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendOtpRequest;
use App\Http\Requests\VerifyOtpRequest;

class OtpController extends Controller
{
    public function send(SendOtpRequest $request)
    {
        return response()->json([
            'message' => 'La recuperacion mediante OTP no esta disponible actualmente.',
        ], 503);
    }

    public function verify(VerifyOtpRequest $request)
    {
        return response()->json([
            'message' => 'La recuperacion mediante OTP no esta disponible actualmente.',
        ], 503);
    }
}