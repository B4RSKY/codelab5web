<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\MemberResource;

class MemberController extends Controller
{
    /**
     * Menampilkan semua member beserta buku yang sedang dipinjam.
     * Method ini sudah LENGKAP - tidak perlu diubah.
     */
    public function index()
    {
        $members = Member::with('books')->paginate(10);
        return MemberResource::collection($members);
    }

    /**
     * Menampilkan satu member beserta buku yang sedang dipinjam.
     * Method ini sudah LENGKAP - tidak perlu diubah.
     * (Menggunakan Route Model Binding)
     */
    public function show(Member $member)
    {
        return new MemberResource($member->load('books'));
    }

    /**
     * TODO 4: Lengkapi method ini agar member dapat meminjam buku.
     *
     * Langkah yang perlu dilakukan:
     * 1. Ambil data Book berdasarkan book_id yang dikirim di request
     * 2. Pastikan Book tersebut is_available = true (masih bisa dipinjam)
     * 3. Update Book: set member_id sesuai $member->id, dan is_available jadi false
     * 4. Kembalikan response JSON konfirmasi peminjaman
     */
    public function borrowBook(Request $request, Member $member)
    {
        // Validasi input sederhana (sudah disediakan)
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        // Gunakan DB::transaction dan lockForUpdate() untuk mencegah race condition (Subbab 4.4)
        return DB::transaction(function () use ($request, $member) {
            // 1. Cari Book berdasarkan $request->book_id dengan lockForUpdate
            $book = Book::where('id', $request->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Cek apakah buku masih tersedia (is_available)
            if (!$book->is_available) {
                return response()->json([
                    'message' => 'Buku sedang dipinjam'
                ], 409);
            }

            // 3. Update Book -> hubungkan ke member ini dan tandai tidak tersedia
            $book->member_id = $member->id;
            $book->is_available = false;
            $book->save();

            // 4. Kembalikan response JSON
            return response()->json([
                'message' => 'Buku berhasil dipinjam',
                'data' => $book
            ], 200);
        });
    }

    /**
     * TODO 5: Lengkapi method ini agar member dapat mengembalikan buku.
     *
     * Langkah yang perlu dilakukan:
     * 1. Pastikan Book yang dikembalikan memang milik Member ini
     * 2. Update Book: set member_id jadi null, dan is_available jadi true
     * 3. Kembalikan response JSON konfirmasi pengembalian
     */
    public function returnBook(Member $member, Book $book)
    {
        // 1. Cek apakah $book->member_id sama dengan $member->id
        if ($book->member_id !== $member->id) {
            return response()->json([
                'message' => 'Buku ini tidak sedang dipinjam oleh member tersebut'
            ], 409);
        }

        // 2. Update Book -> lepaskan relasi dan tandai tersedia kembali
        $book->member_id = null;
        $book->is_available = true;
        $book->save();

        // 3. Kembalikan response JSON
        return response()->json([
            'message' => 'Buku berhasil dikembalikan',
            'data' => $book
        ], 200);
    }
}
