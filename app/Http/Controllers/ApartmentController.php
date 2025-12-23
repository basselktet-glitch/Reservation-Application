<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ApartmentController extends Controller
{
    /**
     * تصفح جميع الشقق (مع pagination)
     */
    public function index()
    {
        $apartments = Apartment::where('available', true)->get();

        return response()->json($apartments);
    }

    /**
     * عرض تفاصيل شقة واحدة
     */
    public function show($id)
    {
        $apartment = Apartment::findOrFail($id);

        return response()->json($apartment);
    }

    public function store(Request $request)
    {
        // Validation للمدخلات
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'governorate' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'rooms' => 'required|integer|min:1',
            'area' => 'required|integer|min:1',
            'features' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // حفظ الصور إذا وجدت
        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('apartment_images', 'public');
                $imagePaths[] = $path;
            }
        }

        // إنشاء الشقة
        $apartment = Apartment::create([
            'owner_id' => $request->user()->id, // صاحب الشقة هو المستخدم الحالي
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'governorate' => $request->governorate,
            'city' => $request->city,
            'rooms' => $request->rooms,
            'area' => $request->area,
            'features' => $request->features,
            'images' => $imagePaths,
            'available' => true, // افتراضي متاح
        ]);

        return response()->json([
            'message' => 'Apartment added successfully.',
            'apartment' => $apartment
        ], 201);
    }

    /**
     * تعديل شقة موجودة (لأصحاب الشقق فقط، إذا كانت ملكهم)
     */
    public function update(Request $request, $id)
    {
        $apartment = Apartment::findOrFail($id);

        // التحقق من أن المستخدم هو صاحب الشقة
        if ($apartment->owner_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized: You do not own this apartment.'], 403);
        }

        // Validation (نفس الإضافة، لكن optional إذا لم يتغير)
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'price' => 'sometimes|required|numeric|min:0',
            'governorate' => 'sometimes|required|string|max:100',
            'city' => 'sometimes|required|string|max:100',
            'rooms' => 'sometimes|required|integer|min:1',
            'area' => 'sometimes|required|integer|min:1',
            'features' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            'available' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // تحديث الصور (إضافة جديدة، وحذف قديمة إذا لزم)
        $imagePaths = $apartment->images ?? [];
        if ($request->hasFile('images')) {
            // حذف الصور القديمة إذا أردت، لكن هنا نضيف فقط
            foreach ($request->file('images') as $image) {
                $path = $image->store('apartment_images', 'public');
                $imagePaths[] = $path;
            }
        }

        // تحديث البيانات
        $apartment->update($request->only([
            'title',
            'description',
            'price',
            'governorate',
            'city',
            'rooms',
            'area',
            'features',
            'available'
        ]));

        $apartment->update(['images' => $imagePaths]);

        return response()->json([
            'message' => 'Apartment updated successfully.',
            'apartment' => $apartment
        ]);
    }

    /**
     * حذف شقة (لأصحاب الشقق فقط، إذا كانت ملكهم)
     */
    public function destroy($id)
    {
        $apartment = Apartment::findOrFail($id);

        // التحقق من أن المستخدم هو صاحب الشقة
        if ($apartment->owner_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized: You do not own this apartment.'], 403);
        }

        // حذف الصور إذا وجدت
        foreach ($apartment->images ?? [] as $image) {
            Storage::disk('public')->delete($image);
        }

        $apartment->delete();

        return response()->json(['message' => 'Apartment deleted successfully.']);
    }
}