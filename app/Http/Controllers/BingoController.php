<?php

namespace App\Http\Controllers;

use App\Services\Bingo\Bingo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The shared bingo board of the week. Anyone can look; the squares are taken by the games of linked members. */
class BingoController extends Controller
{
    public function __invoke(Request $request, Bingo $bingo): View
    {
        return view('fun.bingo', ['panel' => $bingo->panel($request->user('member'))]);
    }
}
