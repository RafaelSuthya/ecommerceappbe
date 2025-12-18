public function store(Request $request)
{
    // ... existing code ...
    $admin = Admin::create([
        // ... existing code ...
    ]);

    // Kirim email verifikasi
    $admin->sendEmailVerificationNotification();
    return response()->json([
        'message' => 'Registrasi admin berhasil. Cek email untuk verifikasi.',
    ]);
    // ... existing code ...
}