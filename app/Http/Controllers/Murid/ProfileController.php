<?php

namespace App\Http\Controllers\Murid;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('murid.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['class_name' => str((string) $request->input('class_name'))->squish()->upper()->toString()]);

        $request->user()->update($request->validate([
            'year_level' => ['required', 'integer', 'between:1,3'],
            'class_name' => ['required', 'string', 'max:30'],
        ], [
            'year_level.*' => 'Pilih tahun kamu dahulu.',
            'class_name.required' => 'Tulis nama kelas kamu.',
            'class_name.max' => 'Nama kelas terlalu panjang.',
        ]));

        return redirect()->route('murid.home');
    }
}
