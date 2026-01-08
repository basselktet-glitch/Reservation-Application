<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
     public function add($apartmentId)
    {
        $user = auth()->user();

        $favorite = Favorite::where('user_id', $user->id)
        ->where('apartment_id', $apartmentId)->first();

        if ($favorite) {
            $favorite->delete();
            return response()->json(['message' => 'Removed from favorites']);
        }

        Favorite::create([
            'user_id' => $user->id,
            'apartment_id' => $apartmentId
        ]);

        return response()->json(['message' => 'Added to favorites']);
    }

    public function index()
    {
        return Favorite::where('user_id', auth()->id())
            ->with('apartment')
            ->get()
            ->pluck('apartment');
    }
}
